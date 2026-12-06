<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BotSetting;
use App\Models\Character;
use App\Models\GameAccount;
use App\Models\KdFarmerStat;
use App\Models\Kingdom;
use App\Models\User;
use App\Services\FonnteService;
use App\Services\OperatorRecapService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GameAccountController extends Controller
{
    // Helper untuk ambil username joki yang sedang aktif (Operator dikunci ke akun sendiri; Admin default null / tanpa +1 operator)
    public function getActiveWorker(?Request $request = null): ?string
    {
        // 1. Jika user yang login adalah Operator biasa -> kunci mutlak ke akun dirinya sendiri
        if (auth()->check() && ! auth()->user()->isAdmin()) {
            return auth()->user()->name;
        }

        // Jika form Admin eksplisit mengirim worker_name kosong ("Tanpa +1"), jangan jatuhkan ke operator mana pun
        if ($request && $request->has('worker_name') && trim((string) $request->input('worker_name')) === '') {
            return null;
        }

        // 2. Jika Admin eksplisit memilih operator di session (dan bukan admin)
        if (session()->has('active_worker')) {
            $sw = trim((string) session('active_worker'));
            if ($sw !== '' && ! in_array($sw, User::adminNames(), true)) {
                return $sw;
            }
        }

        // 3. Default Admin: null (tidak otomatis +1 ke operator mana pun; admin +1 manual bila perlu)
        return null;
    }

    // Helper untuk mengambil daftar semua nama operator joki yang terdaftar di database User (tidak termasuk admin)
    /**
     * @return list<string>
     */
    public function getKnownWorkers(): array
    {
        $dbUsers = User::operatorNames();

        return ! empty($dbUsers) ? $dbUsers : ['Therta'];
    }

    /**
     * Muat seluruh akun Gmail & karakter sekali saja lalu hubungkan relasi di RAM (tanpa double-fetch).
     *
     * @return array{accounts: Collection<int, GameAccount>, characters: Collection<int, Character>}
     */
    private function loadAccountsAndCharacters(string $accountOrderCol = 'email', string $direction = 'asc'): array
    {
        $orderDir = strtolower($direction) === 'desc' ? 'desc' : 'asc';
        $accounts = GameAccount::orderBy($accountOrderCol, $orderDir)->get();
        $characters = Character::all();

        $accountsById = $accounts->keyBy('id');
        $charsByAcc = $characters->groupBy('game_account_id');

        foreach ($accounts as $acc) {
            /** @var Collection<int, Character> $accChars */
            $accChars = $charsByAcc->get($acc->id) ?? new Collection;
            $acc->setRelation('characters', $accChars);
        }
        foreach ($characters as $char) {
            $char->setRelation('gameAccount', $accountsById->get($char->game_account_id));
        }

        return ['accounts' => $accounts, 'characters' => $characters];
    }

    /**
     * Reset tracking panggilan WA jika seluruh char di KD ini sudah masuk cooldown.
     */
    private function clearKingdomNotifIfNoneReady(int $kdNumber, int $cooldownMinutes, ?Kingdom $kingdom = null): void
    {
        $hasReady = Character::where('kd_number', $kdNumber)
            ->where(function ($q) use ($cooldownMinutes) {
                $q->whereNull('last_farmed_at')
                    ->orWhere('last_farmed_at', '<=', now()->subMinutes($cooldownMinutes));
            })->exists();

        if ($hasReady) {
            return;
        }

        if ($kingdom) {
            $kingdom->replied_at = null;
            $kingdom->replied_by = null;
            $kingdom->ready_since = null;
            $kingdom->reminder_count = 0;
            $kingdom->save();

            return;
        }

        Kingdom::where('kd_number', $kdNumber)->update([
            'replied_at' => null,
            'replied_by' => null,
            'ready_since' => null,
            'reminder_count' => 0,
        ]);
    }

    // Mengganti operator aktif (KHUSUS ADMIN — operator tidak bisa switch atas nama operator lain)
    public function setActiveWorker(Request $request): RedirectResponse|JsonResponse
    {
        if (auth()->check() && ! auth()->user()->isAdmin()) {
            $msg = '❌ Akun Operator terkunci ke nama Anda sendiri! Hanya Admin yang bisa mengganti operator aktif.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }

            return back()->with('error', $msg);
        }

        $worker = trim((string) $request->input('worker_name', ''));
        if ($worker === '' || strtolower($worker) === '__none__' || strtolower($worker) === 'none') {
            $previousWorker = session('active_worker');
            session()->forget('active_worker');
            $msg = 'Mode Admin aktif: klik Done/Panen tidak otomatis +1 ke operator mana pun (+1 manual).';
            ActivityLog::record([
                'category' => 'Cooldown & Anti-Cheat',
                'action' => 'switch_worker',
                'target' => 'Tanpa Operator (+0)',
                'summary' => 'Mengganti worker aktif: '.($previousWorker ?: '-').' -> Tanpa Operator (Admin)',
                'details' => ['before' => $previousWorker, 'after' => null],
            ]);
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true, 'message' => $msg, 'worker' => null]);
            }

            return back()->with('success', $msg);
        }

        // Admin tidak boleh dijadikan worker macul
        if (in_array($worker, User::adminNames(), true)) {
            $msg = "❌ {$worker} adalah Admin dan tidak ikutan macul!";
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $previousWorker = session('active_worker');
        // Simpan ke session
        session(['active_worker' => $worker]);

        ActivityLog::record([
            'credited_worker' => $worker,
            'category' => 'Cooldown & Anti-Cheat',
            'action' => 'switch_worker',
            'target' => $worker,
            'summary' => 'Mengganti worker aktif: '.($previousWorker ?: '-')." -> {$worker}",
            'details' => ['before' => $previousWorker, 'after' => $worker],
        ]);

        // Simpan ke list worker jika nama baru
        $customWorkers = session('custom_workers', []);
        if (! in_array($worker, $customWorkers)) {
            $customWorkers[] = $worker;
            session(['custom_workers' => $customWorkers]);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Operator Joki aktif diset ke: 👤 {$worker}",
                'worker' => $worker,
            ]);
        }

        return back()->with('success', "Operator Joki aktif diset ke: 👤 {$worker}");
    }

    // Nampilin dashboard Akun & Char (dikelompokkan per KD seperti jadwal macul)
    public function index(): View
    {
        $loaded = $this->loadAccountsAndCharacters('created_at', 'desc');
        $accounts = $loaded['accounts'];
        $characters = $loaded['characters'];
        $groupedByKD = $characters->groupBy('kd_number')->sortKeys();

        // Akun Gmail yang belum memiliki karakter sama sekali
        $unassignedAccounts = $accounts->filter(fn ($acc) => $acc->characters->isEmpty());

        $adminNames = User::adminNames();
        $kdStats = KdFarmerStat::whereNotIn('worker_name', $adminNames)->get()->groupBy('kd_number');
        $knownWorkers = $this->getKnownWorkers();
        $activeWorker = $this->getActiveWorker(request());
        $kingdoms = Kingdom::all()->keyBy('kd_number');
        $isAdmin = auth()->check() ? auth()->user()->isAdmin() : false;

        return view('akun', compact('accounts', 'characters', 'groupedByKD', 'unassignedAccounts', 'kdStats', 'knownWorkers', 'activeWorker', 'kingdoms', 'isAdmin'));
    }

    /**
     * Normalisasi email (trim + lowercase) dan tolak jika sudah terdaftar.
     */
    private function validateAndNormalizeEmail(Request $request, ?int $ignoreAccountId = null): string
    {
        $normalized = strtolower(trim((string) $request->input('email', '')));
        $request->merge(['email' => $normalized]);

        $request->validate([
            'email' => [
                'required',
                'email',
                function ($attribute, $value, $fail) use ($ignoreAccountId) {
                    $query = GameAccount::whereRaw('LOWER(TRIM(email)) = ?', [$value]);
                    if ($ignoreAccountId !== null) {
                        $query->where('id', '!=', $ignoreAccountId);
                    }
                    if ($query->exists()) {
                        $fail("Gmail {$value} sudah ada di daftar akun dan tidak bisa diinput ulang.");
                    }
                },
            ],
        ], [
            'email.required' => 'Alamat Gmail wajib diisi.',
            'email.email' => 'Format alamat Gmail tidak valid.',
        ]);

        return $normalized;
    }

    // Nyimpen Akun Gmail Baru
    public function storeAccount(Request $request): RedirectResponse
    {
        $email = $this->validateAndNormalizeEmail($request);
        $request->validate([
            'status' => 'nullable|in:aman,captcha,banned,maintenance',
            'status_note' => 'nullable|string|max:255',
        ]);

        $account = GameAccount::create([
            'email' => $email,
            'password' => $request->password,
            'notes' => $request->notes,
            'status' => $request->input('status', 'aman'),
            'status_note' => $request->input('status_note'),
        ]);

        ActivityLog::record([
            'category' => 'Akun & Char',
            'action' => 'tambah_akun',
            'target' => $account->email,
            'summary' => "Menambah akun Gmail {$account->email}",
            'details' => ['notes' => $account->notes, 'status' => $account->status],
        ]);

        return back()->with('success', 'Akun Gmail '.$email.' berhasil dicatat!');
    }

    // Update / Edit Akun Gmail
    public function updateAccount(Request $request, int $id): RedirectResponse
    {
        $account = GameAccount::findOrFail((int) $id);
        $oldEmail = $account->email;
        $oldNotes = $account->notes;
        $email = $this->validateAndNormalizeEmail($request, (int) $id);
        $request->validate([
            'status' => 'nullable|in:aman,captcha,banned,maintenance',
            'status_note' => 'nullable|string|max:255',
        ]);

        $account->update([
            'email' => $email,
            'password' => $request->password,
            'notes' => $request->notes,
            'status' => $request->input('status', $account->status ?: 'aman'),
            'status_note' => $request->has('status_note') ? $request->input('status_note') : $account->status_note,
        ]);

        ActivityLog::record([
            'category' => 'Akun & Char',
            'action' => 'edit_akun',
            'target' => $account->email,
            'summary' => "Mengubah akun {$oldEmail} -> {$account->email} (Status: {$account->status})",
            'details' => ['before_email' => $oldEmail, 'after_email' => $account->email, 'before_notes' => $oldNotes, 'after_notes' => $account->notes, 'status' => $account->status],
        ]);

        return back()->with('success', 'Akun Gmail '.$account->email.' berhasil diperbarui!');
    }

    // Tandai cepat status akun (Aman / Verifikasi CAPTCHA / Banned / Bermasalah)
    public function updateAccountStatus(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $request->validate([
            'status' => 'required|in:aman,captcha,banned,maintenance',
            'status_note' => 'nullable|string|max:255',
        ]);

        $account = GameAccount::findOrFail((int) $id);
        $beforeStatus = $account->status ?: 'aman';
        $account->status = $request->input('status');
        $account->status_note = $request->input('status_note');
        $account->save();

        $meta = $account->statusMeta();
        $msg = "Status akun {$account->email} diubah ke [{$meta['label']}]".($account->status_note ? " ({$account->status_note})" : '');

        ActivityLog::record([
            'category' => 'Akun & Char',
            'action' => 'status_akun',
            'target' => $account->email,
            'summary' => $msg,
            'details' => ['before' => $beforeStatus, 'after' => $account->status, 'note' => $account->status_note],
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'status' => $account->status,
                'status_note' => $account->status_note,
                'meta' => $meta,
            ]);
        }

        return back()->with('success', $msg);
    }

    // Hapus Akun Gmail Beserta Semua Karakter di Dalamnya
    public function destroyAccount(int $id): RedirectResponse
    {
        $account = GameAccount::findOrFail((int) $id);
        $email = $account->email;
        $charCount = $account->characters()->count();

        DB::transaction(function () use ($account) {
            $account->characters()->delete();
            $account->delete();
        });

        ActivityLog::record([
            'category' => 'Akun & Char',
            'action' => 'hapus_akun',
            'target' => $email,
            'summary' => "Menghapus permanen akun {$email} beserta {$charCount} karakter",
            'details' => ['deleted_chars' => $charCount],
        ]);

        return back()->with('success', "Akun {$email} beserta {$charCount} karakternya berhasil dihapus permanen!");
    }

    // Nyimpen Char ke dalam Gmail (Bisa banyak sekaligus)
    public function storeCharacter(Request $request): RedirectResponse
    {
        $request->validate([
            'game_account_id' => 'required|exists:game_accounts,id',
            'kd_number' => 'required|numeric',
            'jumlah' => 'required|numeric|min:1',
        ]);

        for ($i = 0; $i < $request->jumlah; $i++) {
            Character::create([
                'game_account_id' => $request->game_account_id,
                'kd_number' => $request->kd_number,
                'ign' => $request->ign ? $request->ign.' '.($i + 1) : 'Farm KD '.$request->kd_number,
                'status' => 'aktif',
                'farmer_stats' => [],
            ]);
        }

        // Otomatis sinkronkan KD ke Dashboard Stok agar tidak perlu input manual
        Kingdom::firstOrCreate(
            ['kd_number' => $request->kd_number],
            ['food' => 0, 'wood' => 0, 'stone' => 0, 'gold' => 0, 'cooldown_hours' => 4.0]
        );

        $accEmail = GameAccount::whereKey($request->game_account_id)->value('email') ?? ('#'.$request->game_account_id);
        ActivityLog::record([
            'category' => 'Akun & Char',
            'action' => 'suntik_char',
            'kd_number' => (int) $request->kd_number,
            'target' => $accEmail,
            'summary' => "Menambahkan {$request->jumlah} char ke akun {$accEmail} di KD #{$request->kd_number}",
            'details' => ['jumlah' => (int) $request->jumlah, 'ign' => $request->ign ?: ('Farm KD '.$request->kd_number)],
        ]);

        return back()->with('success', $request->jumlah.' Karakter berhasil dimasukkan ke KD #'.$request->kd_number.'!');
    }

    // Update / Edit Karakter (Ubah IGN / Pindah KD)
    public function updateCharacter(Request $request, int $id): RedirectResponse
    {
        $char = Character::findOrFail((int) $id);
        $request->validate([
            'ign' => 'required|string|max:100',
            'kd_number' => 'required|numeric',
        ]);

        $before = ['ign' => $char->ign, 'kd_number' => (int) $char->kd_number];

        $char->update([
            'ign' => $request->ign,
            'kd_number' => $request->kd_number,
        ]);

        Kingdom::firstOrCreate(
            ['kd_number' => $request->kd_number],
            ['food' => 0, 'wood' => 0, 'stone' => 0, 'gold' => 0, 'cooldown_hours' => 4.0]
        );

        ActivityLog::record([
            'category' => 'Akun & Char',
            'action' => 'edit_char',
            'kd_number' => (int) $char->kd_number,
            'target' => "{$char->ign} (Char #{$char->id})",
            'summary' => "Edit char #{$char->id}: {$before['ign']} (KD #{$before['kd_number']}) -> {$char->ign} (KD #{$char->kd_number})",
            'details' => ['before' => $before, 'after' => ['ign' => $char->ign, 'kd_number' => (int) $char->kd_number]],
        ]);

        return back()->with('success', "Karakter {$char->ign} di KD #{$char->kd_number} berhasil diperbarui!");
    }

    // Hapus Karakter Permanen (Admin Only)
    public function destroyCharacter(int $id): RedirectResponse|JsonResponse
    {
        // Hanya admin yang boleh hapus karakter
        if (auth()->check() && ! auth()->user()->isAdmin()) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => '❌ Akses ditolak! Hanya Admin yang bisa menghapus karakter.'], 403);
            }

            return back()->with('error', '❌ Akses ditolak! Hanya Admin yang bisa menghapus karakter.');
        }

        $char = Character::findOrFail((int) $id);
        $ign = $char->ign;
        $kdNum = $char->kd_number;
        $farmCount = (int) $char->farm_count;
        $char->delete();

        ActivityLog::record([
            'category' => 'Akun & Char',
            'action' => 'hapus_char',
            'kd_number' => (int) $kdNum,
            'target' => "{$ign} (Char #{$id})",
            'summary' => "Menghapus permanen char {$ign} di KD #{$kdNum} (riwayat macul: {$farmCount}x)",
            'details' => ['farm_count' => $farmCount],
        ]);

        return back()->with('success', "Karakter {$ign} berhasil dihapus permanen!");
    }

    // Menandai satu char selesai difarm dengan pencatatan nama joki
    public function farmDone(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $char = Character::findOrFail((int) $id);
        $worker = $this->getActiveWorker($request);
        $actorName = auth()->user()?->name ?: 'Admin';

        // Ambil cooldown SEKALI di depan (hindari 2x query Kingdom di dalam + luar transaksi)
        $kingdom = Kingdom::where('kd_number', $char->kd_number)->first();
        $cooldownHours = $kingdom ? (float) $kingdom->cooldown_hours : 4.0;
        $cdMins = (int) round($cooldownHours * 60);

        DB::transaction(function () use ($char, $worker, $cdMins) {
            if ($worker !== null) {
                $char->recordFarm($worker);
                KdFarmerStat::incrementCount((int) $char->kd_number, $worker, 1);
            } else {
                $char->recordCooldownOnly();
            }

            $this->clearKingdomNotifIfNoneReady((int) $char->kd_number, $cdMins);
        });

        $msg = $worker !== null
            ? "Char {$char->ign} selesai difarm oleh {$worker}! Jeda {$cooldownHours} jam dimulai."
            : "Char {$char->ign} ditandai selesai oleh Admin ({$actorName})! Jeda {$cooldownHours} jam dimulai (tidak +1 ke operator mana pun).";

        ActivityLog::record([
            'credited_worker' => $worker,
            'category' => 'Panen',
            'action' => 'panen_char',
            'kd_number' => (int) $char->kd_number,
            'target' => "{$char->ign} (Char #{$char->id})",
            'summary' => $worker !== null
                ? "Panen 1 char {$char->ign} di KD #{$char->kd_number} atas nama {$worker}"
                : "Panen 1 char {$char->ign} di KD #{$char->kd_number} oleh {$actorName} (Admin · tanpa +1 operator)",
            'details' => [
                'after_farm_count' => (int) $char->farm_count,
                'cooldown_hours' => $cooldownHours,
                'cooldown_only' => $worker === null,
            ],
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'char_id' => $char->id,
                'ign' => $char->ign,
                'farm_count' => $char->farm_count,
                'cooldown_hours' => $cooldownHours,
            ]);
        }

        return back()->with('success', $msg);
    }

    // Menandai SEMUA char di satu KD dalam satu akun selesai difarm
    public function farmDoneBulk(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'game_account_id' => 'required|exists:game_accounts,id',
            'kd_number' => 'required|numeric',
        ]);

        $worker = $this->getActiveWorker($request);
        $actorName = auth()->user()?->name ?: 'Admin';
        $kd = $request->kd_number;

        $kingdom = Kingdom::where('kd_number', $kd)->first();
        $cooldownHours = $kingdom ? (float) $kingdom->cooldown_hours : 4.0;
        $cooldownMinutes = (int) round($cooldownHours * 60);

        $updatedCount = DB::transaction(function () use ($request, $worker, $cooldownMinutes) {
            // Ambil 1 query saja (dulu: get() semua lalu difilter di PHP + recordFarm per char = N query)
            $chars = Character::where('game_account_id', $request->game_account_id)
                ->where('kd_number', $request->kd_number)
                ->where(function ($query) use ($cooldownMinutes) {
                    $query->whereNull('last_farmed_at')
                        ->orWhere('last_farmed_at', '<=', now()->subMinutes($cooldownMinutes));
                })
                ->get();

            $count = 0;
            foreach ($chars as $char) {
                if ($worker !== null) {
                    $char->recordFarm($worker);
                } else {
                    $char->recordCooldownOnly();
                }
                $count++;
            }

            if ($count > 0 && $worker !== null) {
                KdFarmerStat::incrementCount((int) $request->kd_number, $worker, 1);
            }

            return $count;
        });

        if ($updatedCount > 0) {
            if ($kingdom) {
                $this->clearKingdomNotifIfNoneReady((int) $kd, $cooldownMinutes, $kingdom);
            }

            $msg = $worker !== null
                ? "{$updatedCount} Char di KD #{$request->kd_number} selesai difarm oleh {$worker}! Jeda {$cooldownHours} jam dimulai."
                : "{$updatedCount} Char di KD #{$request->kd_number} ditandai selesai oleh Admin ({$actorName})! Jeda {$cooldownHours} jam dimulai (tidak +1 ke operator mana pun).";

            $accEmail = GameAccount::whereKey($request->game_account_id)->value('email') ?? ('#'.$request->game_account_id);
            ActivityLog::record([
                'credited_worker' => $worker,
                'category' => 'Panen',
                'action' => 'panen_bulk_akun',
                'kd_number' => (int) $request->kd_number,
                'target' => $accEmail,
                'summary' => $worker !== null
                    ? "Panen {$updatedCount} char akun {$accEmail} di KD #{$request->kd_number} atas nama {$worker}"
                    : "Panen {$updatedCount} char akun {$accEmail} di KD #{$request->kd_number} oleh {$actorName} (Admin · tanpa +1 operator)",
                'details' => [
                    'updated_chars' => $updatedCount,
                    'cooldown_hours' => $cooldownHours,
                    'cooldown_only' => $worker === null,
                ],
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true, 'message' => $msg, 'count' => $updatedCount]);
            }

            return back()->with('success', $msg);
        }

        $errMsg = "Semua char di KD ini masih dalam masa jeda ({$cooldownHours} jam).";
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => $errMsg], 400);
        }

        return back()->with('error', $errMsg);
    }

    // Menampilkan Jadwal Farm KD (Minimalist View)
    public function jadwal(): View
    {
        // 1. Warm in-memory cache BotSetting (1 query instan untuk seluruh setting)
        BotSetting::warm();

        // 2. Muat characters & gameAccounts sekali saja lalu tautkan relasi di RAM
        $loaded = $this->loadAccountsAndCharacters('email', 'asc');
        $accounts = $loaded['accounts'];
        $characters = $loaded['characters'];
        $groupedByKD = $characters->groupBy('kd_number')->sortKeys();

        // 3. Query kingdoms sekali saja (di-key by kd_number)
        $kingdoms = Kingdom::all()->keyBy('kd_number');

        // 4. Pastikan semua KD yang ada di karakter terdaftar di tabel kingdoms
        // (Dihitung langsung dari data collection di RAM, 0 query tambahan!)
        $charCountsByKd = $characters->filter(fn ($c) => ! empty($c->kd_number))->countBy('kd_number');
        $charKds = $charCountsByKd->keys()->all();
        $existingKds = $kingdoms->keys()->all();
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
            $kingdoms = Kingdom::all()->keyBy('kd_number');
        }

        // 5. Ambil semua BotSetting KD mute sekali (hindari getBoolean per-KD di blade = N query)
        $kdMuteMap = [];
        foreach ($charKds as $mKd) {
            $kdMuteMap[$mKd] = BotSetting::getBoolean("kd_mute_{$mKd}", false);
        }

        // 6. Worker & statistik: hanya yang NON-admin (gunakan cache User + preloaded RecapService)
        $adminNames = User::adminNames();
        $allKdStats = KdFarmerStat::whereNotIn('worker_name', $adminNames)->get();
        $kdStats = $allKdStats->groupBy('kd_number');
        $knownWorkers = $this->getKnownWorkers();
        $activeWorker = $this->getActiveWorker(request());
        $isAdmin = auth()->check() ? auth()->user()->isAdmin() : false;
        $isAutoNotify = BotSetting::getBoolean('is_auto_notify', true);
        $spamUnrepliedInterval = (int) BotSetting::get('spam_unreplied_interval', 30);
        $maxWorkMinutes = (int) BotSetting::get('max_work_minutes', 30);
        $spamOverdueInterval = (int) BotSetting::get('spam_overdue_interval', 15);
        $quietHoursEnabled = BotSetting::getBoolean('quiet_hours_enabled', true);
        $isQuietHours = BotNotificationController::isQuietHours();
        $botDeviceSnapshot = FonnteService::getCachedDeviceSnapshot();
        $botCronMeta = BotNotificationController::getCronStatusMeta();
        $cronUrl = BotNotificationController::resolveCronUrl();
        $recapStats = app(OperatorRecapService::class)->buildRecapData(null, [
            'kingdoms' => $kingdoms,
            'kd_stats' => $allKdStats,
            'char_kd_counts' => $charCountsByKd->all(),
        ]);

        return view('jadwal', compact(
            'groupedByKD', 'kdStats', 'knownWorkers', 'activeWorker', 'kingdoms', 'isAdmin',
            'isAutoNotify', 'spamUnrepliedInterval', 'maxWorkMinutes', 'spamOverdueInterval',
            'quietHoursEnabled', 'isQuietHours', 'kdMuteMap', 'accounts', 'recapStats', 'botDeviceSnapshot',
            'botCronMeta', 'cronUrl'
        ));
    }

    // Panen Super Bulk satu Kingdom serentak dengan pencatatan nama joki
    public function farmDoneSuperBulk(Request $request, int $kd): RedirectResponse|JsonResponse
    {
        $worker = $this->getActiveWorker($request);
        $actorName = auth()->user()?->name ?: 'Admin';

        // Ambil jeda / cooldown khusus untuk KD ini (default 4 jam)
        $kingdom = Kingdom::where('kd_number', $kd)->first();
        $cooldownHours = $kingdom ? (float) $kingdom->cooldown_hours : 4.0;
        $cooldownMinutes = (int) round($cooldownHours * 60);

        $result = DB::transaction(function () use ($kd, $worker, $cooldownMinutes) {
            $chars = Character::where('kd_number', $kd)
                ->where(function ($query) use ($cooldownMinutes) {
                    $query->whereNull('last_farmed_at')
                        ->orWhere('last_farmed_at', '<=', now()->subMinutes($cooldownMinutes));
                })
                ->get();

            if ($chars->isEmpty()) {
                return null;
            }

            foreach ($chars as $char) {
                if ($worker !== null) {
                    $char->recordFarm($worker);
                } else {
                    $char->recordCooldownOnly();
                }
            }

            // Tambah hitungan di level Kingdom hanya jika ada operator (Admin klik Done tidak +1 ke siapa pun)
            $stat = $worker !== null ? KdFarmerStat::incrementCount((int) $kd, $worker, 1) : null;

            return [
                'count' => $chars->count(),
                'stat' => $stat,
            ];
        });

        if (! $result) {
            $errMsg = "Semua char di KD #{$kd} masih dalam masa jeda ({$cooldownHours} Jam).";
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $errMsg], 400);
            }

            return back()->with('error', $errMsg);
        }

        $waRes = null;

        // Reset tracking spam & pengingat untuk KD ini karena panen sudah selesai (diceklis)
        if ($kingdom) {
            $kingdom->replied_at = null;
            $kingdom->replied_by = null;
            $kingdom->ready_since = null;
            $kingdom->reminder_count = 0;
            $kingdom->last_notified_at = now();
            $kingdom->locked_by = null;
            $kingdom->locked_at = null;
            $kingdom->save();

            // Kirim notifikasi panen selesai ke grup WA jika bot aktif
            $isAuto = BotSetting::getBoolean('is_auto_notify', true);
            $phone = BotSetting::get('target_phone');
            if ($isAuto && ! empty($phone)) {
                $jamSelesai = now()->setTimezone('Asia/Jakarta')->addMinutes($cooldownMinutes)->format('H:i').' WIB';
                $cdStr = ((float) $cooldownHours == (int) $cooldownHours) ? (int) $cooldownHours : $cooldownHours;
                $dashUrl = BotNotificationController::resolveDashboardUrl();

                $operatorLine = $worker !== null
                    ? "👤 *Operator:* {$worker}\n"
                    : "👤 *Dikonfirmasi Oleh:* {$actorName} (Admin)\nℹ️ _Cooldown dimulai tanpa +1 operator (+1 manual di web)._\n";

                $selesaiMsg = "✅ *PANEN SERENTAK KD #{$kd} SELESAI!* 🌾🚜\n";
                $selesaiMsg .= "━━━━━━━━━━━━━━━━━\n";
                $selesaiMsg .= $operatorLine;
                $selesaiMsg .= "👥 *Total Panen:* {$result['count']} Char\n";
                $selesaiMsg .= "⏱️ *Masa Jeda:* {$cdStr} Jam dimulai\n";
                $selesaiMsg .= "🎯 *Estimasi Siap Berikutnya:* pk {$jamSelesai}\n";
                $selesaiMsg .= "━━━━━━━━━━━━━━━━━\n";
                $selesaiMsg .= "🔗 *Buka Dashboard:* {$dashUrl}\n";
                $selesaiMsg .= '_Spam pengingat resmi dinonaktifkan. Terima kasih tim!_ ✨';

                $waRes = FonnteService::sendMessage($phone, $selesaiMsg);
            }
        }

        $statCount = $result['stat']?->farm_count;
        $msg = $worker !== null
            ? "⚡ BOMBASTIS! {$result['count']} Char di KD #{$kd} dipanen serentak oleh {$worker}! Jeda {$cooldownHours} jam dimulai. (Total KD: {$statCount}x)"
            : "⚡ {$result['count']} Char di KD #{$kd} ditandai selesai oleh Admin ({$actorName})! Jeda {$cooldownHours} jam dimulai (tidak +1 ke operator mana pun — silakan +1 manual bila perlu).";

        ActivityLog::record([
            'credited_worker' => $worker,
            'category' => 'Panen',
            'action' => 'panen_serentak_kd',
            'kd_number' => (int) $kd,
            'target' => "KD #{$kd}",
            'summary' => $worker !== null
                ? "Panen serentak {$result['count']} char di KD #{$kd} atas nama {$worker} (Total KD: {$statCount}x)"
                : "Panen serentak {$result['count']} char di KD #{$kd} oleh {$actorName} (Admin · tanpa +1 operator)",
            'details' => [
                'panen_chars' => $result['count'],
                'total_kd_after' => $statCount !== null ? (int) $statCount : null,
                'cooldown_hours' => $cooldownHours,
                'cooldown_only' => $worker === null,
            ],
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'count' => $result['count'],
                'total_kd' => $statCount,
                'worker' => $worker,
                'cooldown_hours' => $cooldownHours,
                'wa_sent' => $waRes ? ($waRes['success'] ?? false) : null,
                'wa_error' => ($waRes && ! ($waRes['success'] ?? false)) ? ($waRes['message'] ?? 'Gagal kirim notif WA') : null,
            ]);
        }

        return back()->with('success', $msg);
    }

    // Fitur Set Waktu Jeda Macul per Kingdom (KD)
    public function setKdCooldown(Request $request, int $kd): RedirectResponse|JsonResponse
    {
        $request->validate([
            'cooldown_hours' => 'required|numeric|min:0.1|max:48',
        ]);

        $cooldownHours = round((float) $request->input('cooldown_hours'), 1);

        $kingdom = Kingdom::firstOrCreate(
            ['kd_number' => $kd],
            ['food' => 0, 'wood' => 0, 'stone' => 0, 'gold' => 0, 'cooldown_hours' => $cooldownHours]
        );

        $kingdom->update(['cooldown_hours' => $cooldownHours]);

        // Pengaturan Mute/Tidur Khusus KD Ini (Admin Only)
        if (auth()->check() && auth()->user()->isAdmin()) {
            $isMuted = $request->boolean('is_kd_muted');
            BotSetting::set("kd_mute_{$kd}", $isMuted ? '1' : '0');
        }

        $msg = "⏱️ Waktu jeda macul KD #{$kd} berhasil diatur menjadi {$cooldownHours} Jam sekali!";

        ActivityLog::record([
            'category' => 'Cooldown & Anti-Cheat',
            'action' => 'set_cooldown_kd',
            'kd_number' => (int) $kd,
            'target' => "KD #{$kd}",
            'summary' => "Mengatur siklus cooldown KD #{$kd} menjadi {$cooldownHours} jam",
            'details' => ['cooldown_hours' => $cooldownHours, 'is_kd_muted' => BotSetting::getBoolean("kd_mute_{$kd}", false)],
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'kd_number' => (int) $kd,
                'cooldown_hours' => $cooldownHours,
            ]);
        }

        return back()->with('success', $msg);
    }

    // Fitur Matikan / Jeda Cooldown KD Tertentu (Mode Tidur KD) - Admin & Operator
    public function togglePauseKdCd(Request $request, int $kd): RedirectResponse|JsonResponse
    {
        if (! auth()->check()) {
            abort(401, 'Silakan login terlebih dahulu.');
        }

        $current = BotSetting::getBoolean("kd_mute_{$kd}", false);
        $newStatus = ! $current;
        BotSetting::set("kd_mute_{$kd}", $newStatus ? '1' : '0');

        $user = auth()->user()->name ?? 'Operator';
        $role = auth()->user()->isAdmin() ? 'Admin' : 'Operator';
        $statusStr = $newStatus ? 'dimatikan (Mode Tidur)' : 'diaktifkan kembali';
        $msg = "😴 Pengingat/CD KD #{$kd} berhasil {$statusStr} oleh {$role} {$user}!";

        ActivityLog::record([
            'category' => 'Cooldown & Anti-Cheat',
            'action' => 'toggle_tidur_kd',
            'kd_number' => (int) $kd,
            'target' => "KD #{$kd}",
            'summary' => $newStatus ? "Mengaktifkan Mode Tidur Bot CD untuk KD #{$kd}" : "Membangunkan Bot CD untuk KD #{$kd}",
            'details' => ['before_muted' => $current, 'after_muted' => $newStatus],
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_muted' => $newStatus,
                'message' => $msg,
                'kd_number' => (int) $kd,
            ]);
        }

        return back()->with('success', $msg);
    }

    // Fitur Direct Pengingat WhatsApp (Server-Side Fallback)
    public function waReminder(Request $request, int|string|null $kd = null): RedirectResponse
    {
        $phone = preg_replace('/[^0-9]/', '', $request->input('phone', ''));
        if (str_starts_with($phone, '08')) {
            $phone = '628'.substr($phone, 2);
        }

        $nowStr = now()->setTimezone('Asia/Jakarta')->format('d M Y, H:i').' WIB';
        $currentUrl = url('/jadwal');

        if ($kd !== null) {
            $kingdom = Kingdom::where('kd_number', $kd)->first();
            $cooldownHours = $kingdom ? (float) $kingdom->cooldown_hours : 4.0;
            $cooldownMinutes = (int) round($cooldownHours * 60);

            $chars = Character::where('kd_number', $kd)->get();
            $readyCount = 0;
            $maxCooldownEnd = null;

            foreach ($chars as $c) {
                if (! $c->last_farmed_at || now()->greaterThanOrEqualTo($c->last_farmed_at->copy()->addMinutes($cooldownMinutes))) {
                    $readyCount++;
                } else {
                    $end = $c->last_farmed_at->copy()->addMinutes($cooldownMinutes);
                    if ($maxCooldownEnd === null || $end->greaterThan($maxCooldownEnd)) {
                        $maxCooldownEnd = $end;
                    }
                }
            }

            $cdStr = ((float) $cooldownHours == (int) $cooldownHours) ? (int) $cooldownHours : $cooldownHours;
            $currentUrl = BotNotificationController::resolveDashboardUrl();

            if ($readyCount > 0 || ! $maxCooldownEnd || now()->greaterThanOrEqualTo($maxCooldownEnd)) {
                $text = "🚨 *PANGGILAN PANEN FARM RoK* 🚨\n";
                $text .= "━━━━━━━━━━━━━━━━━\n";
                $text .= "🏰 *Kingdom:* KD #{$kd}\n";
                $text .= "✅ *Status:* SUDAH SIAP PANEN!\n";
                $text .= '👥 *Total Char:* '.($readyCount ?: $chars->count())." Char Siap\n";
                $text .= "⏱️ *Siklus:* Tiap {$cdStr} Jam\n";
                $text .= "@all\n";
                $text .= "━━━━━━━━━━━━━━━━━\n";
                $text .= "🔗 *Buka Dashboard:* {$currentUrl}\n";
                $text .= '_Pesan otomatis dari Bot RoK Joki. Yuk gas macul sekarang!_ 🌾🚜';
            } else {
                $sisaMenit = abs((int) round(now()->diffInMinutes($maxCooldownEnd)));
                $jam = floor($sisaMenit / 60);
                $menit = $sisaMenit % 60;
                $sisaStr = ($jam > 0 ? "{$jam} Jam " : '')."{$menit} Menit";
                $jamSelesai = $maxCooldownEnd->copy()->setTimezone('Asia/Jakarta')->format('H:i').' WIB';

                $text = "🔔 *PENGINGAT JADWAL FARM RoK* 🔔\n";
                $text .= "━━━━━━━━━━━━━━━━━\n";
                $text .= "🏰 *Kingdom:* KD #{$kd}\n";
                $text .= "⏳ *Status:* Sedang Masa Jeda (Cooldown)\n";
                $text .= "⏱️ *Sisa Waktu:* {$sisaStr} lagi\n";
                $text .= "🎯 *Estimasi Siap:* pk {$jamSelesai}\n";
                $text .= '👥 *Target Char:* '.$chars->count()." Char\n";
                $text .= "⏱️ *Siklus:* Tiap {$cdStr} Jam\n";
                $text .= "@all\n";
                $text .= "━━━━━━━━━━━━━━━━━\n";
                $text .= "🔗 *Buka Dashboard:* {$currentUrl}\n";
                $text .= "_Pesan dari Bot RoK Joki. Set alarm jam {$jamSelesai}!_ ⏰";
            }
        } else {
            // Rekap Semua KD
            $groupedByKD = Character::with('gameAccount')->get()->groupBy('kd_number')->sortKeys();
            $kingdoms = Kingdom::all()->keyBy('kd_number');
            $currentUrl = BotNotificationController::resolveDashboardUrl();

            $readyList = [];
            $cooldownList = [];

            foreach ($groupedByKD as $kNum => $kChars) {
                $kdCdHours = isset($kingdoms[$kNum]) ? (float) $kingdoms[$kNum]->cooldown_hours : 4.0;
                $kdCdMinutes = (int) round($kdCdHours * 60);
                $rCount = 0;
                $maxEnd = null;

                foreach ($kChars as $kc) {
                    if (! $kc->last_farmed_at || now()->greaterThanOrEqualTo($kc->last_farmed_at->copy()->addMinutes($kdCdMinutes))) {
                        $rCount++;
                    } else {
                        $e = $kc->last_farmed_at->copy()->addMinutes($kdCdMinutes);
                        if ($maxEnd === null || $e->greaterThan($maxEnd)) {
                            $maxEnd = $e;
                        }
                    }
                }

                if ($rCount > 0 || ! $maxEnd) {
                    $readyList[] = "• *KD #{$kNum}*: ".($rCount ?: $kChars->count()).' Char Siap Panen!';
                } else {
                    $sisaM = abs((int) round(now()->diffInMinutes($maxEnd)));
                    $j = floor($sisaM / 60);
                    $m = $sisaM % 60;
                    $sStr = ($j > 0 ? "{$j}j " : '')."{$m}m";
                    $cooldownList[] = "• *KD #{$kNum}*: Tunggu {$sStr} (pk ".$maxEnd->copy()->setTimezone('Asia/Jakarta')->format('H:i').' WIB)';
                }
            }

            $text = "📋 *REKAP PENGINGAT JADWAL FARM RoK* 📋\n";
            $text .= "🗓️ *Waktu:* {$nowStr}\n";
            $text .= "━━━━━━━━━━━━━━━━━\n\n";

            if (! empty($readyList)) {
                $text .= '🟢 *SIAP PANEN (READY - '.count($readyList)." KD):*\n";
                $text .= implode("\n", $readyList)."\n\n";
            } else {
                $text .= "🟢 *SIAP PANEN:* (Semua KD sedang masa jeda)\n\n";
            }

            if (! empty($cooldownList)) {
                $text .= '⏳ *SEDANG JEDA (COOLDOWN - '.count($cooldownList)." KD):*\n";
                $text .= implode("\n", $cooldownList)."\n\n";
            }

            $text .= "@all\n";
            $text .= "━━━━━━━━━━━━━━━━━\n";
            $text .= "🔗 *Buka Dashboard:* {$currentUrl}\n";
            $text .= '_Update langsung dari RoK Joki Admin Satset!_ 🌾🚜';
        }

        $waUrl = ! empty($phone)
            ? 'https://api.whatsapp.com/send?phone='.$phone.'&text='.rawurlencode($text)
            : 'https://api.whatsapp.com/send?text='.rawurlencode($text);

        return redirect()->away($waUrl);
    }

    // Fitur Kurangi / Tambah / Reset / Atur Angka Log per KD (Khusus Admin)
    public function adjustKdLog(Request $request, int $kd): RedirectResponse|JsonResponse
    {
        // Hanya Admin yang boleh mengubah atau mereset jumlah hitungan macul
        if (! auth()->check() || ! auth()->user()->isAdmin()) {
            $msg = '❌ Akses ditolak! Hanya Admin yang berhak mengubah atau mereset jumlah macul.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }

            return back()->with('error', $msg);
        }

        $request->validate([
            'worker_name' => 'required|string',
            'action' => 'required|in:decrement,increment,reset,set',
            'custom_count' => 'nullable|numeric|min:0',
        ]);

        $worker = $request->input('worker_name');
        $action = $request->input('action');
        $customCount = (int) $request->input('custom_count', 0);

        // Anti-Double-Submit Debounce Guard (cegah klik ganda / duplicate AJAX dalam 600ms)
        if (in_array($action, ['increment', 'decrement'])) {
            $debounceKey = "debounce_adjust_{$kd}_{$worker}_{$action}";
            if (Cache::has($debounceKey)) {
                $stat = KdFarmerStat::where('kd_number', $kd)->where('worker_name', $worker)->first();
                $curCount = $stat ? $stat->farm_count : 0;
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => true,
                        'message' => "Log farm {$worker} di KD #{$kd}: {$curCount}x.",
                        'worker' => $worker,
                        'farm_count' => $curCount,
                    ]);
                }

                return back();
            }
            Cache::put($debounceKey, true, now()->addMilliseconds(600));
        }

        $beforeKdCount = (int) (KdFarmerStat::where('kd_number', $kd)->where('worker_name', $worker)->value('farm_count') ?? 0);

        $stat = DB::transaction(function () use ($kd, $worker, $action, $customCount, $request) {
            if ($action === 'decrement') {
                $s = KdFarmerStat::decrementCount((int) $kd, $worker, 1);
            } elseif ($action === 'increment') {
                $s = KdFarmerStat::incrementCount((int) $kd, $worker, 1);
            } elseif ($action === 'reset') {
                $s = KdFarmerStat::setCount((int) $kd, $worker, 0);
            } else {
                $s = KdFarmerStat::setCount((int) $kd, $worker, $customCount);
            }

            // Jika dicentang untuk update juga karakter di KD tersebut
            if ($request->boolean('apply_to_chars')) {
                $chars = Character::where('kd_number', $kd)->get();
                foreach ($chars as $char) {
                    $char->adjustFarmLog($worker, $action, $customCount);
                }
            }

            return $s;
        });

        $afterKdCount = $stat ? (int) $stat->farm_count : 0;
        ActivityLog::record([
            'credited_worker' => $worker,
            'category' => 'Adjust Log',
            'action' => 'adjust_kd_log',
            'kd_number' => (int) $kd,
            'target' => "KD #{$kd} ({$worker})",
            'summary' => "Adjust log macul {$worker} di KD #{$kd} ({$action}): {$beforeKdCount}x -> {$afterKdCount}x",
            'details' => [
                'mode' => $action,
                'before' => $beforeKdCount,
                'after' => $afterKdCount,
                'apply_to_chars' => $request->boolean('apply_to_chars'),
            ],
        ]);

        if ($action === 'decrement') {
            $msg = "Log farm {$worker} di KD #{$kd} dikurangi 1. Sekarang: {$stat->farm_count}x.";
        } elseif ($action === 'increment') {
            $msg = "Log farm {$worker} di KD #{$kd} ditambah 1. Sekarang: {$stat->farm_count}x.";
        } elseif ($action === 'reset') {
            $msg = "Log farm {$worker} di KD #{$kd} berhasil di-reset ke 0.";
        } else {
            $msg = "Log farm {$worker} di KD #{$kd} berhasil diatur menjadi {$stat->farm_count}x.";
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'worker' => $worker,
                'farm_count' => $stat->farm_count,
            ]);
        }

        return back()->with('success', $msg);
    }

    // Fitur Kurangi / Reset / Atur Angka Log per Karakter (Log Admin Only, Reset Cooldown Semua User)
    public function adjustCharLog(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $request->validate([
            'worker_name' => 'nullable|string',
            'action' => 'required|in:decrement,reset,set,reset_cooldown',
            'custom_count' => 'nullable|numeric|min:0',
        ]);

        $action = $request->input('action');

        // Jika mengubah hitungan macul (bukan cuma reset jeda), wajib Admin
        if ($action !== 'reset_cooldown' && (! auth()->check() || ! auth()->user()->isAdmin())) {
            $msg = '❌ Akses ditolak! Hanya Admin yang berhak mengubah jumlah hitungan macul karakter.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }

            return back()->with('error', $msg);
        }

        $char = Character::findOrFail((int) $id);
        $worker = trim((string) ($request->input('worker_name') ?: ($this->getActiveWorker() ?? '')));
        $customCount = (int) $request->input('custom_count', 0);

        if ($action !== 'reset_cooldown' && $worker === '') {
            $errMsg = 'Pilih nama Operator terlebih dahulu untuk mengubah log.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $errMsg], 422);
            }

            return back()->with('error', $errMsg);
        }

        if ($action === 'reset_cooldown') {
            $wasCooldown = $char->last_farmed_at !== null;
            $char->last_farmed_at = null;
            $char->save();
            $msg = "Cooldown untuk char {$char->ign} berhasil di-reset (status: Siap Panen)!";

            ActivityLog::record([
                'category' => 'Cooldown & Anti-Cheat',
                'action' => 'reset_cooldown_char',
                'kd_number' => (int) $char->kd_number,
                'target' => "{$char->ign} (Char #{$char->id})",
                'summary' => "Reset cooldown char {$char->ign} di KD #{$char->kd_number} menjadi Siap Panen",
                'details' => ['was_on_cooldown' => $wasCooldown],
            ]);
        } else {
            $beforeWorkerCount = (int) (($char->farmer_stats ?? [])[$worker] ?? 0);
            DB::transaction(function () use ($char, $worker, $action, $customCount) {
                $char->adjustFarmLog($worker, $action, $customCount);
            });
            $afterWorkerCount = (int) (($char->farmer_stats ?? [])[$worker] ?? 0);
            $msg = "Log {$worker} untuk char {$char->ign} berhasil diubah! (Total: {$char->farm_count}x)";

            ActivityLog::record([
                'credited_worker' => $worker,
                'category' => 'Adjust Log',
                'action' => 'adjust_char_log',
                'kd_number' => (int) $char->kd_number,
                'target' => "{$char->ign} (Char #{$char->id})",
                'summary' => "Adjust log char {$char->ign} milik {$worker} ({$action}): {$beforeWorkerCount}x -> {$afterWorkerCount}x",
                'details' => ['mode' => $action, 'before' => $beforeWorkerCount, 'after' => $afterWorkerCount],
            ]);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'worker' => $worker,
                'farm_count' => $char->farm_count,
            ]);
        }

        return back()->with('success', $msg);
    }

    // Fitur Force Ready: Reset Cooldown SEMUA Char di satu KD sekaligus (Get Ready) - Atomic & Super Satset
    public function forceReadyKd(Request $request, int $kd): RedirectResponse|JsonResponse
    {
        $charsCount = Character::where('kd_number', $kd)->count();

        if ($charsCount === 0) {
            $msg = "Tidak ada karakter di KD #{$kd}.";
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 404);
            }

            return back()->with('error', $msg);
        }

        DB::transaction(function () use ($kd) {
            // Update langsung atomic 1 query SQL (10ms instan tanpa lag looping save)
            Character::where('kd_number', $kd)->update(['last_farmed_at' => null]);

            // Reset tracking notif KD juga
            $kingdom = Kingdom::where('kd_number', $kd)->first();
            if ($kingdom) {
                $kingdom->replied_at = null;
                $kingdom->replied_by = null;
                $kingdom->ready_since = null;
                $kingdom->reminder_count = 0;
                $kingdom->save();
            }
        });

        $msg = "✅ {$charsCount} Char di KD #{$kd} berhasil di-Get Ready (cooldown direset, siap panen sekarang)!";

        ActivityLog::record([
            'category' => 'Cooldown & Anti-Cheat',
            'action' => 'get_ready_kd',
            'kd_number' => (int) $kd,
            'target' => "KD #{$kd}",
            'summary' => "Klik Get Ready KD #{$kd} — mereset cooldown {$charsCount} char jadi siap panen sekarang",
            'details' => ['reset_count' => $charsCount],
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'kd_number' => (int) $kd,
                'reset_count' => $charsCount,
            ]);
        }

        return back()->with('success', $msg);
    }

    // Fitur Get Ready per Karakter Tunggal (Reset jeda cooldown jadi siap panen sekarang)
    public function forceReadyChar(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $char = Character::findOrFail((int) $id);
        $char->last_farmed_at = null;
        $char->save();

        $msg = "✅ Char {$char->ign} berhasil di-Get Ready (siap panen sekarang)!";

        ActivityLog::record([
            'category' => 'Cooldown & Anti-Cheat',
            'action' => 'get_ready_char',
            'kd_number' => (int) $char->kd_number,
            'target' => "{$char->ign} (Char #{$char->id})",
            'summary' => "Klik Get Ready char {$char->ign} di KD #{$char->kd_number}",
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'char_id' => $char->id,
            ]);
        }

        return back()->with('success', $msg);
    }

    // Fitur Tambah Waktu Cooldown KD Saat Ini (Kendala Lapangan / Molor)
    public function extendKdCooldown(Request $request, int $kd): RedirectResponse|JsonResponse
    {
        $request->validate([
            'minutes' => 'required|numeric|min:1|max:1440',
        ]);

        $minutes = (int) $request->input('minutes');
        $charsCount = Character::where('kd_number', $kd)->count();

        if ($charsCount === 0) {
            $msg = "Tidak ada karakter di KD #{$kd}.";
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 404);
            }

            return back()->with('error', $msg);
        }

        $kingdom = Kingdom::where('kd_number', $kd)->first();
        $cdHours = $kingdom ? (float) $kingdom->cooldown_hours : 4.0;
        $cdMinutes = (int) round($cdHours * 60);

        DB::transaction(function () use ($kd, $minutes, $cdMinutes, $kingdom) {
            // Karakter yang sedang cooldown (last_farmed_at NOT NULL): majukan last_farmed_at
            DB::statement('UPDATE characters SET last_farmed_at = DATE_ADD(last_farmed_at, INTERVAL ? MINUTE) WHERE kd_number = ? AND last_farmed_at IS NOT NULL', [$minutes, $kd]);

            // Karakter yang siap panen (last_farmed_at IS NULL): beri cooldown sebesar $minutes
            DB::statement('UPDATE characters SET last_farmed_at = DATE_ADD(DATE_SUB(NOW(), INTERVAL ? MINUTE), INTERVAL ? MINUTE) WHERE kd_number = ? AND last_farmed_at IS NULL', [$cdMinutes, $minutes, $kd]);

            // Reset status pengingat bot untuk siklus ini
            if ($kingdom) {
                $kingdom->replied_at = null;
                $kingdom->replied_by = null;
                $kingdom->ready_since = null;
                $kingdom->reminder_count = 0;
                $kingdom->save();
            }
        });

        $user = auth()->user() ? auth()->user()->name : 'Operator';
        $msg = "⏱️ Cooldown KD #{$kd} berhasil ditambah {$minutes} Menit oleh {$user}! Hanya berlaku untuk siklus ini.";

        ActivityLog::record([
            'category' => 'Cooldown & Anti-Cheat',
            'action' => 'extend_cooldown_kd',
            'kd_number' => (int) $kd,
            'target' => "KD #{$kd}",
            'summary' => "Menambah +CD {$minutes} menit untuk KD #{$kd} ({$charsCount} char)",
            'details' => ['added_minutes' => $minutes, 'chars_count' => $charsCount],
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'kd_number' => (int) $kd,
                'added_minutes' => $minutes,
            ]);
        }

        return back()->with('success', $msg);
    }

    // Fitur Tambah Waktu Cooldown Char Tunggal Saat Ini
    public function extendCharCooldown(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $request->validate([
            'minutes' => 'required|numeric|min:1|max:1440',
        ]);

        $minutes = (int) $request->input('minutes');
        $char = Character::findOrFail((int) $id);

        $kingdom = Kingdom::where('kd_number', $char->kd_number)->first();
        $cdHours = $kingdom ? (float) $kingdom->cooldown_hours : 4.0;
        $cdMinutes = (int) round($cdHours * 60);

        if ($char->last_farmed_at !== null) {
            $char->last_farmed_at = $char->last_farmed_at->copy()->addMinutes($minutes);
        } else {
            $char->last_farmed_at = now()->subMinutes($cdMinutes)->addMinutes($minutes);
        }
        $char->save();

        $user = auth()->user() ? auth()->user()->name : 'Operator';
        $msg = "⏱️ Cooldown char {$char->ign} berhasil ditambah {$minutes} Menit oleh {$user}!";

        ActivityLog::record([
            'category' => 'Cooldown & Anti-Cheat',
            'action' => 'extend_cooldown_char',
            'kd_number' => (int) $char->kd_number,
            'target' => "{$char->ign} (Char #{$char->id})",
            'summary' => "Menambah +CD {$minutes} menit untuk char {$char->ign} di KD #{$char->kd_number}",
            'details' => ['added_minutes' => $minutes],
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'char_id' => $char->id,
                'added_minutes' => $minutes,
            ]);
        }

        return back()->with('success', $msg);
    }

    // Fitur Kunci Sesi KD (Anti-Tabrakan Joki)
    public function toggleLockKd(Request $request, int $kd): RedirectResponse|JsonResponse
    {
        $isAdmin = auth()->check() ? auth()->user()->isAdmin() : false;
        $worker = $this->getActiveWorker($request) ?? (auth()->user()?->name ?: 'Admin');

        $kingdom = Kingdom::firstOrCreate(
            ['kd_number' => $kd],
            ['food' => 0, 'wood' => 0, 'stone' => 0, 'gold' => 0, 'cooldown_hours' => 4.0]
        );

        $isCurrentlyLocked = $kingdom->isLocked();
        $currentLocker = $kingdom->getActiveLockHolder();

        // 1. Jika KD sedang dikunci orang lain dan yang request bukan si pengunci dan bukan admin
        if ($isCurrentlyLocked && $currentLocker !== $worker && ! $isAdmin && ! $request->boolean('force')) {
            $minsAgo = $kingdom->locked_at ? (int) abs(now()->diffInMinutes($kingdom->locked_at)) : 0;
            $msg = "⚠️ KD #{$kd} sedang dikerjakan oleh {$currentLocker} sejak {$minsAgo} menit yang lalu! Jangan tabrakan akun.";
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'is_locked' => true,
                    'locked_by' => $currentLocker,
                    'message' => $msg,
                ], 409);
            }

            return back()->with('error', $msg);
        }

        // 2. Jika saat ini sedang dikunci oleh worker ini (atau admin melepas kunci, atau request explicitly unlock): Buka Kunci
        if ($isCurrentlyLocked && ($currentLocker === $worker || $isAdmin || $request->input('action') === 'unlock')) {
            $kingdom->locked_by = null;
            $kingdom->locked_at = null;
            $kingdom->save();

            ActivityLog::record([
                'credited_worker' => $worker,
                'category' => 'Cooldown & Anti-Cheat',
                'action' => 'lepas_kunci_kd',
                'kd_number' => (int) $kd,
                'target' => "KD #{$kd}",
                'summary' => "Melepas kunci sesi KD #{$kd} (pengunci sebelumnya: ".($currentLocker ?: '-').')',
                'details' => ['previous_locker' => $currentLocker],
            ]);

            $msg = "🔓 Kunci KD #{$kd} berhasil dilepas. Sekarang bebas dikerjakan siapa saja!";
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'action' => 'unlocked',
                    'is_locked' => false,
                    'locked_by' => null,
                    'kd_number' => (int) $kd,
                    'message' => $msg,
                ]);
            }

            return back()->with('success', $msg);
        }

        // 3. Kunci KD untuk worker ini (Lock)
        $kingdom->locked_by = $worker;
        $kingdom->locked_at = now();
        $kingdom->save();

        ActivityLog::record([
            'credited_worker' => $worker,
            'category' => 'Cooldown & Anti-Cheat',
            'action' => 'kunci_kd',
            'kd_number' => (int) $kd,
            'target' => "KD #{$kd}",
            'summary' => "Mengunci sesi KD #{$kd} atas nama {$worker}",
        ]);

        $msg = "🔒 KD #{$kd} berhasil Anda kunci (Operator: {$worker}). Joki lain akan melihat tanda bahwa Anda sedang macul!";
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'action' => 'locked',
                'is_locked' => true,
                'locked_by' => $worker,
                'locked_at' => $kingdom->locked_at->toIso8601String(),
                'kd_number' => (int) $kd,
                'message' => $msg,
            ]);
        }

        return back()->with('success', $msg);
    }

    // Atur Gaji Joki (Admin Only - via KingdomController, tapi guard bisa dipakai dari sini juga)
    public static function checkAdminOrFail(): void
    {
        if (auth()->check() && ! auth()->user()->isAdmin()) {
            abort(403, 'Akses ditolak! Hanya Admin yang bisa melakukan aksi ini.');
        }
    }
}
