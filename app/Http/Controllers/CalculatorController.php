<?php

namespace App\Http\Controllers;

use App\Models\Kingdom;
use App\Services\RssCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalculatorController extends Controller
{
    public function index(): View
    {
        return view('calculator');
    }

    public function calculate(Request $request, RssCalculatorService $rssCalc): RedirectResponse
    {
        $request->validate([
            'calc_mode' => 'nullable|in:deduct_tax,target_net',
            'food' => 'nullable|string|max:255',
            'wood' => 'nullable|string|max:255',
            'stone' => 'nullable|string|max:255',
            'gold' => 'nullable|string|max:255',
            'tax' => 'required|numeric|min:0|max:99.9',
            'price_per_m' => 'nullable|numeric|min:0',
            'kd_number' => 'nullable|numeric|min:1',
            'stock_action' => 'nullable|in:add,set,deduct',
        ]);

        $mode = (string) $request->input('calc_mode', 'deduct_tax');
        $taxPercentage = (float) $request->input('tax', 8);
        $pricePerM = (float) $request->input('price_per_m', 0);
        $stockAction = (string) $request->input('stock_action', 'add');
        $kdNumber = $request->filled('kd_number') ? (int) $request->input('kd_number') : null;

        $rawInputs = [
            'food' => (string) $request->input('food', ''),
            'wood' => (string) $request->input('wood', ''),
            'stone' => (string) $request->input('stone', ''),
            'gold' => (string) $request->input('gold', ''),
        ];

        $computed = $rssCalc->computeTotals($rawInputs, $mode, $taxPercentage, $pricePerM);
        $results = $computed['results'];

        if ($computed['total_gross'] <= 0 && $computed['total_net'] <= 0) {
            return back()->withInput()->with('error', 'Masukkan minimal salah satu jumlah RSS (Food, Wood, Stone, atau Gold)!');
        }

        // Jika nomor KD diisi -> Simpan / update ke Dashboard Stok (tabel kingdoms)
        $savedToDashboard = false;
        if ($kdNumber) {
            $kingdom = Kingdom::firstOrNew(['kd_number' => $kdNumber]);
            if (! $kingdom->exists) {
                $kingdom->food = 0;
                $kingdom->wood = 0;
                $kingdom->stone = 0;
                $kingdom->gold = 0;
            }

            foreach (['food', 'wood', 'stone', 'gold'] as $res) {
                $val = $results[$res]['net'];

                if ($stockAction === 'add') {
                    $kingdom->$res += $val;
                } elseif ($stockAction === 'deduct') {
                    $deductVal = ($mode === 'target_net') ? $results[$res]['gross'] : $val;
                    $kingdom->$res = max(0, $kingdom->$res - $deductVal);
                } elseif ($stockAction === 'set') {
                    $kingdom->$res = $val;
                }
            }

            $kingdom->save();
            $savedToDashboard = true;

            $actionText = [
                'add' => 'ditambahkan ke',
                'set' => 'diset menjadi stok',
                'deduct' => 'dikurangi dari',
            ][$stockAction] ?? 'masuk ke';

            $stockMessage = "Kalkulasi berhasil dan data otomatis {$actionText} Dashboard Stok KD #{$kdNumber}!";
        } else {
            $stockMessage = 'Kalkulasi berhasil. (Mode Simulasi: KD tidak diisi sehingga tidak disimpan ke Dashboard Stok).';
        }

        return back()->withInput()->with([
            'result' => true,
            'calc_mode' => $mode,
            'tax' => $taxPercentage,
            'price_per_m' => $pricePerM,
            'kd_number' => $kdNumber,
            'stock_action' => $stockAction,
            'saved_to_dashboard' => $savedToDashboard,
            'stock_message' => $stockMessage,
            'results' => $results,
            'breakdown_gross' => $computed['breakdown_gross'],
            'rss_type_label' => $computed['rss_type_label'],
            'total_gross' => $computed['total_gross'],
            'total_tax' => $computed['total_tax'],
            'total_net' => $computed['total_net'],
            'total_price' => $computed['total_price'],
            'success' => $stockMessage,
        ]);
    }
}
