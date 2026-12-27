<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Kingdom;
use App\Models\Order;
use App\Services\RoisSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(): View
    {
        $orders = Order::orderBy('created_at', 'desc')->get();
        $kingdoms = Kingdom::orderBy('kd_number')->get();

        return view('riwayat', compact('orders', 'kingdoms'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'buyer_name' => 'required|string',
            'kd_number' => 'required|numeric',
        ]);

        $rawBreakdown = $request->input('rss_breakdown');
        $breakdown = null;
        if (is_string($rawBreakdown) && $rawBreakdown !== '') {
            $decoded = json_decode($rawBreakdown, true);
            if (is_array($decoded)) {
                $breakdown = $decoded;
            }
        } elseif (is_array($rawBreakdown)) {
            $breakdown = $rawBreakdown;
        }

        $order = Order::create([
            'buyer_name' => $request->buyer_name,
            'kd_number' => $request->kd_number,
            'rss_type' => $request->rss_type,
            'rss_breakdown' => $breakdown,
            'amount_requested' => $request->amount_requested,
            'amount_to_send' => $request->amount_to_send,
            'tax_percentage' => $request->tax_percentage,
            'total_price' => $request->total_price,
            'status' => 'pending',
            'queue_status' => Order::QUEUE_QUEUED,
            'queue_priority' => max(1, (int) $request->input('queue_priority', 100)),
        ]);

        ActivityLog::record([
            'category' => 'Order Kas',
            'action' => 'buat_order',
            'kd_number' => $order->kd_number,
            'target' => "Order #{$order->id} ({$order->buyer_name})",
            'summary' => "Catat order {$order->buyer_name} di KD #{$order->kd_number}: {$order->amount_requested}M {$order->rss_type} (Kirim {$order->amount_to_send}M, Rp ".number_format((float) $order->total_price, 0, ',', '.').')',
        ]);

        app(RoisSyncService::class)->syncOrder($order, 'new');

        return redirect('/riwayat')->with('success', 'Pesanan atas nama '.$request->buyer_name.' berhasil dicatat!');
    }

    /**
     * Tandai lunas + kurangi stok KD secara atomik (mendukung single RSS maupun Paket FWSG rss_breakdown).
     */
    public function complete(int $id): RedirectResponse
    {
        $outcome = DB::transaction(function () use ($id) {
            $order = Order::where('id', $id)->lockForUpdate()->firstOrFail();
            if ($order->status !== 'pending') {
                return ['already_done' => true, 'buyer' => $order->buyer_name];
            }

            $kingdom = Kingdom::where('kd_number', $order->kd_number)->lockForUpdate()->first();
            $beforeStock = null;
            $afterStock = null;

            if ($kingdom) {
                $breakdown = is_array($order->rss_breakdown) ? $order->rss_breakdown : null;
                if ($breakdown && (isset($breakdown['food']) || isset($breakdown['wood']) || isset($breakdown['stone']) || isset($breakdown['gold']))) {
                    $beforeStock = [];
                    $afterStock = [];
                    foreach (['food', 'wood', 'stone', 'gold'] as $res) {
                        $qty = (float) ($breakdown[$res] ?? 0);
                        if ($qty > 0) {
                            $beforeStock[$res] = (float) $kingdom->$res;
                            $kingdom->$res = $beforeStock[$res] - $qty;
                            $afterStock[$res] = (float) $kingdom->$res;
                        }
                    }
                    $kingdom->save();
                } else {
                    $type = strtolower((string) $order->rss_type);
                    if (in_array($type, ['food', 'wood', 'stone', 'gold'], true)) {
                        $beforeStock = (float) $kingdom->$type;
                        $kingdom->$type = $beforeStock - (float) $order->amount_to_send;
                        $kingdom->save();
                        $afterStock = (float) $kingdom->$type;
                    }
                }
            }

            $order->status = 'completed';
            $order->save();

            return [
                'already_done' => false,
                'order' => $order,
                'has_kingdom' => (bool) $kingdom,
                'before_stock' => $beforeStock,
                'after_stock' => $afterStock,
            ];
        });

        if (! empty($outcome['already_done'])) {
            return back()->with('error', "Pesanan {$outcome['buyer']} sudah berstatus lunas sebelumnya (stok tidak dipotong ulang).");
        }

        /** @var Order $order */
        $order = $outcome['order'];
        $pesan = ! empty($outcome['has_kingdom'])
            ? 'Pesanan '.$order->buyer_name.' lunas! Stok '.$order->rss_type.' di KD #'.$order->kd_number.' otomatis dikurangi '.$order->amount_to_send.'M.'
            : 'Pesanan lunas, tapi peringatan: KD #'.$order->kd_number.' tidak ditemukan di data stok, jadi stok tidak dipotong otomatis.';

        ActivityLog::record([
            'category' => 'Order Kas',
            'action' => 'lunas_potong_stok',
            'kd_number' => $order->kd_number,
            'target' => "Order #{$order->id} ({$order->buyer_name})",
            'summary' => "Tandai lunas order {$order->buyer_name} ({$order->amount_to_send}M {$order->rss_type}) di KD #{$order->kd_number}",
            'details' => [
                'rss_type' => $order->rss_type,
                'rss_breakdown' => $order->rss_breakdown,
                'before_stock' => $outcome['before_stock'],
                'after_stock' => $outcome['after_stock'],
                'total_price' => (float) $order->total_price,
            ],
        ]);

        app(RoisSyncService::class)->syncOrder($order, 'completed');

        return back()->with('success', $pesan);
    }

    /**
     * Batalkan status lunas & kembalikan stok KD secara atomik (mendukung single RSS & Paket FWSG).
     */
    public function revertComplete(int $id): RedirectResponse
    {
        $outcome = DB::transaction(function () use ($id) {
            $order = Order::where('id', $id)->lockForUpdate()->firstOrFail();
            if ($order->status !== 'completed') {
                return ['not_completed' => true, 'buyer' => $order->buyer_name];
            }

            $kingdom = Kingdom::where('kd_number', $order->kd_number)->lockForUpdate()->first();
            $beforeStock = null;
            $afterStock = null;

            if ($kingdom) {
                $breakdown = is_array($order->rss_breakdown) ? $order->rss_breakdown : null;
                if ($breakdown && (isset($breakdown['food']) || isset($breakdown['wood']) || isset($breakdown['stone']) || isset($breakdown['gold']))) {
                    $beforeStock = [];
                    $afterStock = [];
                    foreach (['food', 'wood', 'stone', 'gold'] as $res) {
                        $qty = (float) ($breakdown[$res] ?? 0);
                        if ($qty > 0) {
                            $beforeStock[$res] = (float) $kingdom->$res;
                            $kingdom->$res = $beforeStock[$res] + $qty;
                            $afterStock[$res] = (float) $kingdom->$res;
                        }
                    }
                    $kingdom->save();
                } else {
                    $type = strtolower((string) $order->rss_type);
                    if (in_array($type, ['food', 'wood', 'stone', 'gold'], true)) {
                        $beforeStock = (float) $kingdom->$type;
                        $kingdom->$type = $beforeStock + (float) $order->amount_to_send;
                        $kingdom->save();
                        $afterStock = (float) $kingdom->$type;
                    }
                }
            }

            $order->status = 'pending';
            $order->save();

            return [
                'not_completed' => false,
                'order' => $order,
                'has_kingdom' => (bool) $kingdom,
                'before_stock' => $beforeStock,
                'after_stock' => $afterStock,
            ];
        });

        if (! empty($outcome['not_completed'])) {
            return back()->with('error', "Pesanan {$outcome['buyer']} memang masih berstatus Pending.");
        }

        /** @var Order $order */
        $order = $outcome['order'];
        $msg = ! empty($outcome['has_kingdom'])
            ? "Status lunas {$order->buyer_name} dibatalkan. Stok {$order->rss_type} di KD #{$order->kd_number} dikembalikan +{$order->amount_to_send}M."
            : "Status lunas {$order->buyer_name} dibatalkan kembali ke Pending.";

        ActivityLog::record([
            'category' => 'Order Kas',
            'action' => 'batal_lunas_order',
            'kd_number' => $order->kd_number,
            'target' => "Order #{$order->id} ({$order->buyer_name})",
            'summary' => "Membatalkan status lunas order {$order->buyer_name} (+{$order->amount_to_send}M {$order->rss_type} dikembalikan ke KD #{$order->kd_number})",
            'details' => [
                'rss_type' => $order->rss_type,
                'rss_breakdown' => $order->rss_breakdown,
                'before_stock' => $outcome['before_stock'],
                'after_stock' => $outcome['after_stock'],
                'total_price' => (float) $order->total_price,
            ],
        ]);

        app(RoisSyncService::class)->syncOrder($order, 'reverted');

        return back()->with('success', $msg);
    }

    // Hapus Riwayat Pesanan
    public function destroy(int $id): RedirectResponse
    {
        $order = Order::findOrFail((int) $id);
        $buyer = $order->buyer_name;
        $kdNum = $order->kd_number;
        $price = (float) $order->total_price;
        $status = $order->status;
        $order->delete();

        ActivityLog::record([
            'category' => 'Order Kas',
            'action' => 'hapus_order',
            'kd_number' => $kdNum,
            'target' => "Order #{$id} ({$buyer})",
            'summary' => "Menghapus pesanan {$buyer} di KD #{$kdNum} (Status: {$status}, Rp ".number_format($price, 0, ',', '.').')',
            'details' => ['status' => $status, 'total_price' => $price],
        ]);

        return back()->with('success', "Pesanan atas nama {$buyer} berhasil dihapus dari Buku Kas!");
    }
}
