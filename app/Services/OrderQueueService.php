<?php

namespace App\Services;

use App\Models\Kingdom;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class OrderQueueService
{
    /**
     * Hitung kebutuhan RSS kotor per resource untuk sebuah order.
     *
     * @return array<string, float>
     */
    public function requiredResources(Order $order): array
    {
        $breakdown = is_array($order->rss_breakdown) ? $order->rss_breakdown : null;
        if ($breakdown) {
            $needed = [];
            foreach (RssCalculatorService::RES_KEYS as $res) {
                $qty = (float) ($breakdown[$res] ?? 0);
                if ($qty > 0) {
                    $needed[$res] = round($qty, 2);
                }
            }
            if (! empty($needed)) {
                return $needed;
            }
        }

        $type = strtolower(trim((string) $order->rss_type));
        $qty = round((float) $order->amount_to_send, 2);
        if (in_array($type, RssCalculatorService::RES_KEYS, true) && $qty > 0) {
            return [$type => $qty];
        }

        return [];
    }

    /**
     * Cek kecukupan stok kingdom untuk sebuah order.
     *
     * @return array{ok: bool, shortfalls: array<string, float>, note: string}
     */
    public function evaluateStock(Order $order, ?Kingdom $kingdom): array
    {
        if (! $kingdom) {
            return [
                'ok' => false,
                'shortfalls' => [],
                'note' => "KD #{$order->kd_number} belum terdaftar di database",
            ];
        }

        $needed = $this->requiredResources($order);
        if (empty($needed)) {
            return [
                'ok' => false,
                'shortfalls' => [],
                'note' => 'Tipe/jumlah RSS order belum valid',
            ];
        }

        $shortfalls = [];
        $parts = [];
        foreach ($needed as $res => $reqAmt) {
            $avail = round((float) $kingdom->$res, 2);
            if ($avail + 0.0001 < $reqAmt) {
                $diff = round($reqAmt - $avail, 2);
                $shortfalls[$res] = $diff;
                $parts[] = ucfirst($res)." kurang {$diff}M (stok {$avail}M, perlu {$reqAmt}M)";
            }
        }

        if (! empty($shortfalls)) {
            return [
                'ok' => false,
                'shortfalls' => $shortfalls,
                'note' => mb_substr(implode('; ', $parts), 0, 255),
            ];
        }

        return [
            'ok' => true,
            'shortfalls' => [],
            'note' => "Stok KD #{$order->kd_number} cukup & siap kirim",
        ];
    }

    /**
     * Sinkronisasi status antrean order pending secara FIFO + cek lock kingdom.
     *
     * @return array{total_pending: int, ready: int, processing: int, insufficient_stock: int, queued: int}
     */
    public function syncPendingQueue(): array
    {
        return DB::transaction(function (): array {
            $orders = Order::query()
                ->where('status', 'pending')
                ->orderBy('queue_priority')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $kdNumbers = $orders->pluck('kd_number')->unique()->values()->all();
            $kingdoms = empty($kdNumbers)
                ? collect()
                : Kingdom::query()->whereIn('kd_number', $kdNumbers)->lockForUpdate()->get()->keyBy('kd_number');

            $counts = [
                'total_pending' => $orders->count(),
                'ready' => 0,
                'processing' => 0,
                'insufficient_stock' => 0,
                'queued' => 0,
            ];

            foreach ($orders as $order) {
                /** @var Kingdom|null $kd */
                $kd = $kingdoms->get($order->kd_number);

                // Lepas alokasi processing yang menggantung > 30 menit
                if ($order->queue_status === Order::QUEUE_PROCESSING) {
                    if ($order->allocated_at && $order->allocated_at->greaterThan(now()->subMinutes(30))) {
                        $counts['processing']++;
                        continue;
                    }
                    $order->allocated_by = null;
                    $order->allocated_at = null;
                }

                $check = $this->evaluateStock($order, $kd);
                if (! $check['ok']) {
                    $order->queue_status = Order::QUEUE_INSUFFICIENT;
                    $order->stock_check_note = $check['note'];
                    $order->save();
                    $counts['insufficient_stock']++;
                    continue;
                }

                if ($kd && $kd->isLocked()) {
                    $holder = $kd->getActiveLockHolder();
                    $order->queue_status = Order::QUEUE_QUEUED;
                    $order->stock_check_note = "Menunggu lock KD #{$order->kd_number} oleh {$holder}";
                    $order->save();
                    $counts['queued']++;
                    continue;
                }

                $order->queue_status = Order::QUEUE_READY;
                $order->stock_check_note = $check['note'];
                $order->save();
                $counts['ready']++;
            }

            return $counts;
        });
    }

    /**
     * Klaim 1 order teratas yang stoknya cukup dan mengunci KD secara atomik untuk mencegah double-claim.
     *
     * @return array{ok: bool, order?: Order, message: string}
     */
    public function claimNextOrder(string $operatorName, ?int $kdNumber = null): array
    {
        $operator = mb_substr(trim($operatorName), 0, 64);
        if ($operator === '') {
            return ['ok' => false, 'message' => 'Nama operator wajib diisi.'];
        }

        return DB::transaction(function () use ($operator, $kdNumber): array {
            $query = Order::query()
                ->where('status', 'pending')
                ->whereIn('queue_status', [Order::QUEUE_QUEUED, Order::QUEUE_READY])
                ->orderBy('queue_priority')
                ->orderBy('id');

            if ($kdNumber !== null) {
                $query->where('kd_number', $kdNumber);
            }

            $candidates = $query->lockForUpdate()->get();
            if ($candidates->isEmpty()) {
                return ['ok' => false, 'message' => 'Tidak ada order dalam antrean siap klaim.'];
            }

            foreach ($candidates as $order) {
                $kd = Kingdom::query()->where('kd_number', $order->kd_number)->lockForUpdate()->first();
                $check = $this->evaluateStock($order, $kd);
                if (! $check['ok']) {
                    $order->queue_status = Order::QUEUE_INSUFFICIENT;
                    $order->stock_check_note = $check['note'];
                    $order->save();
                    continue;
                }

                if ($kd && $kd->isLocked() && $kd->locked_by !== $operator) {
                    continue;
                }

                if ($kd) {
                    $kd->locked_by = $operator;
                    $kd->locked_at = now();
                    $kd->save();
                }

                $order->queue_status = Order::QUEUE_PROCESSING;
                $order->allocated_by = $operator;
                $order->allocated_at = now();
                $order->stock_check_note = "Diklaim oleh {$operator}";
                $order->save();

                return [
                    'ok' => true,
                    'order' => $order,
                    'message' => "Order #{$order->id} ({$order->buyer_name}, KD #{$order->kd_number}) diklaim oleh {$operator}.",
                ];
            }

            return ['ok' => false, 'message' => 'Semua order pending terkendala stok kurang atau KD sedang dikunci operator lain.'];
        });
    }
}
