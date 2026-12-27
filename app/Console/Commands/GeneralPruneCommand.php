<?php

namespace App\Console\Commands;

use App\Services\General\PruneService;
use Illuminate\Console\Command;

class GeneralPruneCommand extends Command
{
    protected $signature = 'general:prune {--days= : Retensi metrik dalam hari} {--dry-run}';

    protected $description = 'Hapus snapshot metrik & cron lama (batch kecil, aman untuk TiDB)';

    public function handle(PruneService $pruner): int
    {
        $days = $this->option('days');
        $days = $days !== null ? max(1, (int) $days) : null;

        if ($this->option('dry-run')) {
            $this->line('Retensi: '.(string) json_encode(config('general.retention')));

            return self::SUCCESS;
        }

        $result = $pruner->run($days);

        $this->table(
            ['Tabel', 'Baris dihapus'],
            collect($result['deleted'] ?? $result)->map(fn ($v, $k) => [$k, is_scalar($v) ? $v : json_encode($v)])->values()->all()
        );

        $this->info('Prune selesai: '.json_encode($result));

        return self::SUCCESS;
    }
}
