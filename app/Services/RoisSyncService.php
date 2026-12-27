<?php

namespace App\Services;

use App\Jobs\SyncKingdomActivityToRoisOsJob;
use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Throwable;

class RoisSyncService
{
    public function syncOrder(Order $order, string $stage): void
    {
        $internalUrl = trim((string) config('services.rois_os.internal_url'));
        $url = trim((string) config('services.rois_os.webhook_url'));
        $secret = trim((string) config('services.rois_os.webhook_secret'));
        $hmacSecret = trim((string) config('services.rois_os.hmac_secret'));

        if (($internalUrl === '' && $url === '') || ($secret === '' && $hmacSecret === '')) {
            Log::warning('RoisSyncService skipped: ROIS_INTERNAL_WEB2_URL / ROIS_OS_WEBHOOK_URL or secret not configured');

            return;
        }

        $isDone = $stage === 'completed';
        $isReverted = $stage === 'reverted';
        $payload = [
            'external_ref' => match ($stage) {
                'completed' => "rokdb-paid-{$order->id}",
                'reverted' => "rokdb-revert-{$order->id}-".time(),
                default => "rokdb-order-{$order->id}",
            },
            'event_type' => $isDone ? 'order_paid' : ($isReverted ? 'alert' : 'new_order'),
            'title' => ($isReverted ? '[Batal Lunas] ' : '')."Order #{$order->id} {$order->buyer_name} (KD #{$order->kd_number} · {$order->amount_requested}M {$order->rss_type})",
            'amount' => (int) round((float) $order->total_price),
            'status' => $isDone ? 'done' : 'open',
            'notes' => $isReverted
                ? "Status lunas dibatalkan kembali ke antrean (stok KD #{$order->kd_number} dikembalikan)."
                : "Kirim {$order->amount_to_send}M (pajak {$order->tax_percentage}%)",
            'auto_cashflow' => $isDone,
        ];

        try {
            SyncKingdomActivityToRoisOsJob::dispatch($payload);
        } catch (Throwable $e) {
            Log::warning('RoisSyncService dispatch failed: '.$e->getMessage());
        }
    }
}
