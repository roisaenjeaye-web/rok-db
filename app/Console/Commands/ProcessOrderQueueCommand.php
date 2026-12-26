<?php

namespace App\Console\Commands;

use App\Services\OrderQueueService;
use Illuminate\Console\Command;

class ProcessOrderQueueCommand extends Command
{
    protected $signature = 'rok:queue-check {--json : Cetak hasil dalam format JSON}';

    protected $description = 'Sinkronisasi antrean order FIFO dan cek kecukupan stok serta lock kingdom';

    public function handle(OrderQueueService $queue): int
    {
        $stats = $queue->syncPendingQueue();
        if ($this->option('json')) {
            $this->line(json_encode(['ok' => true, 'queue' => $stats], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } else {
            $this->info("Queue synced: pending={$stats['total_pending']}, ready={$stats['ready']}, processing={$stats['processing']}, insufficient={$stats['insufficient_stock']}, waiting_lock={$stats['queued']}");
        }

        return self::SUCCESS;
    }
}
