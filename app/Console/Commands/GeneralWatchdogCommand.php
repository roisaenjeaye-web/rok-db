<?php

namespace App\Console\Commands;

use App\Models\General\SysNode;
use App\Services\General\IncidentService;
use Illuminate\Console\Command;

/**
 * Jaring pengaman bila host berhenti push: node yang tidak terlihat > stale_minutes
 * dianggap down. Bila node melapor lagi, insiden ditutup (IngestService juga menutupnya).
 */
class GeneralWatchdogCommand extends Command
{
    protected $signature = 'general:watchdog {--dry-run}';

    protected $description = 'Deteksi node yang berhenti melapor dan buka/tutup insiden node_down';

    public function handle(IncidentService $incidents): int
    {
        $staleMinutes = (int) config('general.thresholds.node_stale_minutes', 15);
        $cutoff = now()->subMinutes($staleMinutes);
        $opened = 0;
        $resolved = 0;

        $nodes = SysNode::query()->where('is_active', true)->get();

        foreach ($nodes as $node) {
            $isStale = $node->last_seen_at === null || $node->last_seen_at->lt($cutoff);
            $fingerprint = 'node:'.$node->code;

            if ($isStale) {
                $minutes = $node->last_seen_at?->diffInMinutes(now());

                if ($this->option('dry-run')) {
                    $this->line("[dry] raise {$fingerprint} (terakhir: ".($minutes === null ? 'belum pernah melapor' : $minutes.' menit lalu').')');
                    continue;
                }

                $result = $incidents->raise([
                    'fingerprint' => $fingerprint,
                    'kind' => 'node_down',
                    'severity' => (string) config('general.severity.node_down', 'critical'),
                    'title' => "Node {$node->code} tidak melapor > {$staleMinutes} menit",
                    'detail' => $node->last_seen_at
                        ? "Terakhir terlihat {$node->last_seen_at->toDateTimeString()} ({$minutes} menit lalu)."
                        : 'Belum pernah melapor sejak modul aktif.',
                    'node_id' => $node->id,
                    'meta' => ['stale_minutes' => $staleMinutes, 'last_seen_at' => $node->last_seen_at?->toIso8601String()],
                ]);

                if ($result['created']) {
                    $opened++;
                }

                if ($node->status !== 'down') {
                    $node->forceFill(['status' => 'down'])->save();
                }

                continue;
            }

            /* Node sehat: tutup sisa insiden & pulihkan status. */
            if ($this->option('dry-run')) {
                continue;
            }

            if ($incidents->resolve($fingerprint, 'Node melapor kembali')) {
                $resolved++;
            }

            if ($node->status === 'down') {
                $node->forceFill(['status' => 'up'])->save();
            }
        }

        $this->info("Watchdog: {$opened} insiden baru, {$resolved} dipulihkan, ".$nodes->count().' node diperiksa.');

        return self::SUCCESS;
    }
}
