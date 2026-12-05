<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Character;
use App\Models\KdFarmerStat;
use App\Models\Kingdom;
use App\Models\Salary;
use App\Models\User;
use App\Services\OperatorRecapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KingdomController extends Controller
{
    public function index(Request $request): View
    {
        // 1. OTOMATIS SINKRONISASI: Semua KD dari data Akun & Char langsung masuk ke Dashboard Stok
        $kingdoms = Kingdom::orderBy('kd_number', 'asc')->get();
        $charCountsByKd = Character::selectRaw('kd_number, COUNT(*) as cnt')
            ->groupBy('kd_number')
            ->pluck('cnt', 'kd_number');
        $charKds = $charCountsByKd->keys()->toArray();
        $existingKds = $kingdoms->pluck('kd_number')->toArray();
        $missingKds = array_diff($charKds, $existingKds);
        if (! empty($missingKds)) {
            $now = now();
            $insertRows = [];
            foreach ($missingKds as $mKd) {
                $insertRows[] = [
                    'kd_number' => $mKd,
                    'cooldown_hours' => 4.0,
                    'food' => 0,
                    'wood' => 0,
                    'stone' => 0,
                    'gold' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            Kingdom::insert($insertRows);
            $kingdoms = Kingdom::orderBy('kd_number', 'asc')->get();
        }

        // 2. Daftar operator joki (hanya dari cache request-scoped User yang bukan Admin)
        $adminNames = User::adminNames();
        $operatorUsers = User::operatorNames();

        $allStats = KdFarmerStat::whereNotIn('worker_name', $adminNames)->get();
        $allSalaries = Salary::whereNotIn('worker_name', $adminNames)
            ->orderBy('date', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        // Group sekali saja -> O(n) bukan O(n x jumlah worker)
        $statsByWorker = $allStats->groupBy('worker_name');
        $salariesByWorker = $allSalaries->groupBy('worker_name');

        $allWorkers = collect($operatorUsers)
            ->merge($allStats->pluck('worker_name')->unique())
            ->merge($allSalaries->pluck('worker_name')->unique())
            ->reject(fn ($name) => in_array($name, $adminNames) || empty($name))
            ->unique()
            ->values()
            ->toArray();

        $resumeJoki = [];
        $totalOverallFarm = 0;
        $totalOverallSalary = (float) $allSalaries->sum('amount');

        foreach ($allWorkers as $worker) {
            $workerStats = $statsByWorker->get($worker) ?? collect();
            $workerSalary = (float) ($salariesByWorker->get($worker)?->sum('amount') ?? 0);
            $totalFarm = (int) $workerStats->sum('farm_count');

            $kdBreakdown = $workerStats->where('farm_count', '>', 0)->map(function ($stat) {
                return [
                    'kd_number' => $stat->kd_number,
                    'count' => $stat->farm_count,
                ];
            })->values();

            $resumeJoki[] = [
                'name' => $worker,
                'total_farm' => $totalFarm,
                'total_salary' => $workerSalary,
                'kd_breakdown' => $kdBreakdown,
            ];

            $totalOverallFarm += $totalFarm;
        }

        // Urutkan worker berdasarkan total macul / aktivitas
        usort($resumeJoki, function ($a, $b) {
            return $b['total_farm'] <=> $a['total_farm'];
        });

        // Riwayat transaksi gaji manual (reuse hasil query $allSalaries di atas tanpa query ulang)
        $salaries = $allSalaries;

        $recapStats = app(OperatorRecapService::class)->buildRecapData(null, [
            'kingdoms' => $kingdoms->keyBy('kd_number'),
            'kd_stats' => $allStats,
            'char_kd_counts' => $charCountsByKd->all(),
        ]);

        $orderAgg = DB::table('orders')
            ->selectRaw('status, COUNT(*) as cnt, COALESCE(SUM(total_price), 0) as rev')
            ->groupBy('status')
            ->get()
            ->keyBy('status');
        $totalOrderRevenue = (float) ($orderAgg->get('completed')->rev ?? 0);
        $totalPendingOrders = (int) ($orderAgg->get('pending')->cnt ?? 0);
        $netProfit = $totalOrderRevenue - $totalOverallSalary;

        return view('kingdom', compact(
            'kingdoms',
            'resumeJoki',
            'salaries',
            'allWorkers',
            'totalOverallFarm',
            'totalOverallSalary',
            'recapStats',
            'totalOrderRevenue',
            'totalPendingOrders',
            'netProfit'
        ))->with('isAdmin', auth()->check() ? auth()->user()->isAdmin() : false);
    }

    // Input Gaji Manual (Admin Only)
    public function storeSalary(Request $request): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->isAdmin()) {
            return back()->with('error', '❌ Akses ditolak! Hanya Admin yang bisa mengatur gaji.');
        }

        $request->validate([
            'worker_name' => 'required|string',
            'amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
            'date' => 'nullable|date',
        ]);

        $adminNames = User::adminNames();
        if (in_array($request->worker_name, $adminNames)) {
            return back()->with('error', '❌ Gaji hanya dapat dicatat untuk Operator Joki, bukan Admin!');
        }

        $salary = Salary::create([
            'worker_name' => $request->worker_name,
            'amount' => $request->amount,
            'notes' => $request->notes,
            'date' => $request->date ?: now()->toDateString(),
        ]);

        ActivityLog::record([
            'credited_worker' => $salary->worker_name,
            'category' => 'Gaji',
            'action' => 'tambah_gaji',
            'target' => $salary->worker_name,
            'summary' => 'Input gaji Rp '.number_format((float) $salary->amount, 0, ',', '.')." untuk {$salary->worker_name}",
            'details' => ['amount' => (float) $salary->amount, 'date' => $salary->date, 'notes' => $salary->notes],
        ]);

        return back()->with('success', 'Catatan gaji Rp '.number_format((float) $request->amount, 0, ',', '.').' untuk '.$request->worker_name.' berhasil dicatat!');
    }

    // Edit Gaji Manual (Admin Only)
    public function updateSalary(Request $request, int $id): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->isAdmin()) {
            return back()->with('error', '❌ Akses ditolak! Hanya Admin yang bisa mengatur gaji.');
        }

        $salary = Salary::findOrFail((int) $id);
        $request->validate([
            'worker_name' => 'required|string',
            'amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
            'date' => 'nullable|date',
        ]);

        $adminNames = User::adminNames();
        if (in_array($request->worker_name, $adminNames)) {
            return back()->with('error', '❌ Gaji hanya dapat dicatat untuk Operator Joki, bukan Admin!');
        }

        $oldAmount = (float) $salary->amount;
        $oldWorker = $salary->worker_name;

        $salary->update([
            'worker_name' => $request->worker_name,
            'amount' => $request->amount,
            'notes' => $request->notes,
            'date' => $request->date ?: $salary->date,
        ]);

        ActivityLog::record([
            'credited_worker' => $salary->worker_name,
            'category' => 'Gaji',
            'action' => 'edit_gaji',
            'target' => $salary->worker_name,
            'summary' => "Edit gaji {$oldWorker} Rp ".number_format($oldAmount, 0, ',', '.')." -> {$salary->worker_name} Rp ".number_format((float) $salary->amount, 0, ',', '.'),
            'details' => ['before_amount' => $oldAmount, 'after_amount' => (float) $salary->amount, 'notes' => $salary->notes],
        ]);

        return back()->with('success', 'Data gaji '.$salary->worker_name.' berhasil diperbarui!');
    }

    // Hapus Gaji Manual (Admin Only)
    public function destroySalary(int $id): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->isAdmin()) {
            return back()->with('error', '❌ Akses ditolak! Hanya Admin yang bisa menghapus data gaji.');
        }

        $salary = Salary::findOrFail((int) $id);
        $worker = $salary->worker_name;
        $amount = (float) $salary->amount;
        $salary->delete();

        ActivityLog::record([
            'credited_worker' => $worker,
            'category' => 'Gaji',
            'action' => 'hapus_gaji',
            'target' => $worker,
            'summary' => "Menghapus catatan gaji {$worker} sebesar Rp ".number_format($amount, 0, ',', '.'),
            'details' => ['deleted_amount' => $amount],
        ]);

        return back()->with('success', 'Catatan gaji '.$worker.' berhasil dihapus!');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'kd_number' => 'required|numeric|unique:kingdoms,kd_number',
            'cooldown_hours' => 'nullable|numeric|min:0.1|max:48',
        ]);

        $kd = Kingdom::create([
            'kd_number' => $request->kd_number,
            'cooldown_hours' => $request->cooldown_hours ?? 4.0,
            'food' => $request->food ?? 0,
            'wood' => $request->wood ?? 0,
            'stone' => $request->stone ?? 0,
            'gold' => $request->gold ?? 0,
        ]);

        ActivityLog::record([
            'category' => 'Stok & KD',
            'action' => 'tambah_stok_kd',
            'kd_number' => $kd->kd_number,
            'target' => "KD #{$kd->kd_number}",
            'summary' => "Menambah KD #{$kd->kd_number} (F:{$kd->food}M W:{$kd->wood}M S:{$kd->stone}M G:{$kd->gold}M, Jeda:{$kd->cooldown_hours}j)",
        ]);

        return back()->with('success', 'Kingdom & Stok KD #'.$request->kd_number.' berhasil ditambahkan!');
    }

    public function edit(int $id): View
    {
        $kingdom = Kingdom::findOrFail((int) $id);

        return view('edit_kingdom', compact('kingdom'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $kingdom = Kingdom::findOrFail((int) $id);

        $request->validate([
            'cooldown_hours' => 'nullable|numeric|min:0.1|max:48',
        ]);

        $before = [
            'food' => (float) $kingdom->food,
            'wood' => (float) $kingdom->wood,
            'stone' => (float) $kingdom->stone,
            'gold' => (float) $kingdom->gold,
            'cd' => (float) ($kingdom->cooldown_hours ?? 4),
        ];

        $kingdom->update([
            'cooldown_hours' => $request->cooldown_hours ?? $kingdom->cooldown_hours ?? 4.0,
            'food' => $request->food ?? 0,
            'wood' => $request->wood ?? 0,
            'stone' => $request->stone ?? 0,
            'gold' => $request->gold ?? 0,
        ]);

        ActivityLog::record([
            'category' => 'Stok & KD',
            'action' => 'edit_stok_kd',
            'kd_number' => $kingdom->kd_number,
            'target' => "KD #{$kingdom->kd_number}",
            'summary' => "Update stok KD #{$kingdom->kd_number}: F {$before['food']}->{$kingdom->food}M, W {$before['wood']}->{$kingdom->wood}M, S {$before['stone']}->{$kingdom->stone}M, G {$before['gold']}->{$kingdom->gold}M",
            'details' => [
                'before' => $before,
                'after' => [
                    'food' => (float) $kingdom->food,
                    'wood' => (float) $kingdom->wood,
                    'stone' => (float) $kingdom->stone,
                    'gold' => (float) $kingdom->gold,
                    'cd' => (float) $kingdom->cooldown_hours,
                ],
            ],
        ]);

        return redirect('/stok')->with('success', 'Stok & Pengaturan KD #'.$kingdom->kd_number.' berhasil diupdate!');
    }

    public function destroy(int $id): RedirectResponse
    {
        $kingdom = Kingdom::findOrFail((int) $id);
        $kd_number = $kingdom->kd_number;
        $snapshot = ['food' => $kingdom->food, 'wood' => $kingdom->wood, 'stone' => $kingdom->stone, 'gold' => $kingdom->gold];
        $kingdom->delete();

        ActivityLog::record([
            'category' => 'Stok & KD',
            'action' => 'hapus_stok_kd',
            'kd_number' => $kd_number,
            'target' => "KD #{$kd_number}",
            'summary' => "Menghapus data KD #{$kd_number} & stoknya",
            'details' => $snapshot,
        ]);

        return redirect('/stok')->with('success', 'KD #'.$kd_number.' beserta stoknya berhasil dihapus permanen!');
    }
}
