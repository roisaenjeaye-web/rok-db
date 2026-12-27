<?php

namespace App\Services\General;

use App\Models\General\SysAiProvider;
use App\Models\General\SysCronRun;
use App\Models\General\SysIncident;
use App\Models\General\SysNode;
use Illuminate\Support\Facades\Cache;

/**
 * Konteks lokal untuk AI Coach (StudentLifeService) — 100% dari TiDB.
 * Tidak ada HTTP call ke provider AI, jadi biaya token tambahan = 0.
 * Hasil di-cache singkat agar tidak menambah query di setiap pesan.
 */
class LocalContextProvider
{
    public const CACHE_KEY = 'general:coach-context';
    public const CACHE_TTL = 60;

    /** @return array<string,mixed> */
    public function context(bool $fresh = false): array
    {
        if ($fresh) {
            Cache::forget(self::CACHE_KEY);
        }

        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, fn () => $this->build());
    }

    /** @return array<string,mixed> */
    protected function build(): array
    {
        $nodes = SysNode::query()->active()->orderBy('code')->limit(10)->get();
        $incidents = SysIncident::query()->open()->orderByDesc('opened_at')->limit(5)->get();
        $ai = SysAiProvider::query()->orderBy('code')->limit(10)->get();

        $cron = collect(SysCronRun::healthSummary(24))
            ->filter(fn ($row) => $row['failures'] > 0 || $row['status'] !== 'ok')
            ->take(5)
            ->values()
            ->all();

        return [
            'generated_at' => now()->toIso8601String(),
            'nodes' => $nodes->map(fn (SysNode $n) => [
                'code' => $n->code,
                'status' => $n->isStale() ? 'stale' : $n->status,
                'disk' => round((float) $n->disk_used_percent, 1),
                'mem' => round((float) $n->mem_used_percent, 1),
                'containers' => $n->containers_running.'/'.$n->containers_total,
                'last_seen' => $n->last_seen_at?->diffForHumans(),
            ])->all(),
            'incidents' => $incidents->map(fn (SysIncident $i) => [
                'severity' => $i->severity,
                'title' => $i->title,
                'age' => $i->ageMinutes().'m',
                'occurrences' => $i->occurrences,
            ])->all(),
            'ai' => $ai->map(fn (SysAiProvider $p) => [
                'code' => $p->code,
                'status' => $p->status,
                'latency_ms' => $p->latency_ms,
                'quota_percent' => $p->quotaPercent(),
            ])->all(),
            'cron_problems' => $cron,
            'healthy' => $incidents->where('severity', 'critical')->isEmpty() && $nodes->isNotEmpty(),
        ];
    }

    /** Ringkasan satu baris untuk prompt/system message. */
    public function summaryLine(): string
    {
        $ctx = $this->context();
        $nodes = $ctx['nodes'];

        if (empty($nodes)) {
            return 'Status server: belum ada data push (general-push.sh belum jalan).';
        }

        $up = collect($nodes)->whereIn('status', ['up', 'degraded'])->count();
        $disk = collect($nodes)->max('disk') ?? 0;
        $critical = collect($ctx['incidents'])->where('severity', 'critical')->count();
        $open = count($ctx['incidents']);

        return sprintf(
            'Status server (lokal, %s): %d/%d node online, disk maks %s%%, %d insiden terbuka (%d critical), AI: %s.',
            now()->format('H:i'),
            $up,
            count($nodes),
            $disk,
            $open,
            $critical,
            collect($ctx['ai'])->map(fn ($a) => $a['code'].'='.$a['status'])->implode(', ') ?: 'belum ada data'
        );
    }

    /**
     * Blok teks siap tempel ke prompt AI Coach.
     * Format ketat + dipotong agar tidak membengkakkan token input.
     */
    public function promptBlock(int $maxChars = 900): string
    {
        $ctx = $this->context();
        $lines = ['[KONTEKS SISTEM LOKAL — dari database rois-os, bukan dari internet]'];

        foreach ($ctx['nodes'] as $node) {
            $lines[] = sprintf(
                '- node %s: %s, disk %s%%, mem %s%%, container %s, terakhir %s',
                $node['code'], $node['status'], $node['disk'], $node['mem'], $node['containers'], $node['last_seen'] ?? '-'
            );
        }

        foreach ($ctx['incidents'] as $incident) {
            $lines[] = sprintf('- insiden [%s] %s (%s, %dx)', $incident['severity'], $incident['title'], $incident['age'], $incident['occurrences']);
        }

        foreach ($ctx['ai'] as $provider) {
            $lines[] = sprintf('- ai %s: %s, %dms, kuota %s%%', $provider['code'], $provider['status'], $provider['latency_ms'], $provider['quota_percent']);
        }

        foreach ($ctx['cron_problems'] as $job) {
            $lines[] = sprintf('- cron %s: %s, gagal %dx/24h', $job['job'], $job['status'], $job['failures']);
        }

        if ($ctx['healthy']) {
            $lines[] = '- kesimpulan: infrastruktur sehat, tidak ada insiden critical.';
        }

        $text = implode("\n", $lines);

        return mb_strlen($text) > $maxChars ? mb_substr($text, 0, $maxChars)."\n…" : $text;
    }

    /**
     * Helper siap pakai di StudentLifeService:
     *   $prompt = $this->general->attach($prompt);
     */
    public function attach(string $prompt, int $maxChars = 900): string
    {
        try {
            return rtrim($prompt)."\n\n".$this->promptBlock($maxChars);
        } catch (\Throwable) {
            return $prompt;   // modul belum dimigrasi -> jangan ganggu AI Coach
        }
    }
}
