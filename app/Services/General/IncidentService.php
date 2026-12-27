<?php

namespace App\Services\General;

use App\Models\General\SysIncident;
use App\Models\General\SysRank;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sumber kebenaran untuk siklus hidup insiden.
 * Dedupe: fingerprint + open_key ('1' selama belum resolved).
 */
class IncidentService
{
    public function __construct(private NotifyService $notifier) {}

    /**
     * Naikkan insiden (idempotent). Mengembalikan array dengan metadata.
     *
     * @param  array{fingerprint:string,kind?:string,severity?:string,title:string,detail?:?string,node_id?:?int,entity_id?:?int,meta?:array}  $data
     * @return array{incident:SysIncident,created:bool,notified:bool,channels:array}
     */
    public function raise(array $data): array
    {
        $fingerprint = (string) $data['fingerprint'];
        $severity = (string) ($data['severity'] ?? 'medium');
        $now = now();

        $attributes = [
            'fingerprint' => $fingerprint,
            'open_key' => '1',
        ];

        $values = [
            'rank_id' => $this->rankId($severity),
            'node_id' => $data['node_id'] ?? null,
            'entity_id' => $data['entity_id'] ?? null,
            'severity' => $severity,
            'kind' => (string) ($data['kind'] ?? 'generic'),
            'title' => mb_substr((string) $data['title'], 0, 180),
            'detail' => $data['detail'] ?? null,
            'status' => SysIncident::STATUS_OPEN,
            'occurrences' => 1,
            'opened_at' => $now,
            'last_seen_at' => $now,
            'meta' => $data['meta'] ?? null,
        ];

        try {
            $incident = SysIncident::firstOrCreate($attributes, $values);
        } catch (UniqueConstraintViolationException) {
            /* Balapan dua request ingest: baris sudah dibuat proses lain. */
            $incident = SysIncident::query()
                ->where('fingerprint', $fingerprint)
                ->where('open_key', '1')
                ->firstOrFail();
        }

        $created = $incident->wasRecentlyCreated;

        if (! $created) {
            $escalated = SysRank::weightOf($severity) > SysRank::weightOf($incident->severity);

            $incident->forceFill([
                'occurrences' => $incident->occurrences + 1,
                'last_seen_at' => $now,
                'detail' => $data['detail'] ?? $incident->detail,
                'title' => mb_substr((string) ($data['title'] ?? $incident->title), 0, 180),
                'severity' => $escalated ? $severity : $incident->severity,
                'rank_id' => $escalated ? $this->rankId($severity) : $incident->rank_id,
                'entity_id' => $incident->entity_id ?? ($data['entity_id'] ?? null),
                'node_id' => $incident->node_id ?? ($data['node_id'] ?? null),
                /* eskalasi membuka kembali jendela notifikasi */
                'notified_at' => $escalated ? null : $incident->notified_at,
            ])->save();
        }

        [$notified, $channels] = $this->maybeNotify($incident, $created);

        return [
            'incident' => $incident->refresh(),
            'created' => $created,
            'notified' => $notified,
            'channels' => $channels,
        ];
    }

    /** Tutup insiden bila kondisi sudah pulih. */
    public function resolve(string $fingerprint, ?string $note = null, string $by = 'auto'): ?SysIncident
    {
        $incident = SysIncident::query()
            ->where('fingerprint', $fingerprint)
            ->where('open_key', '1')
            ->first();

        if (! $incident) {
            return null;
        }

        return $this->resolveIncident($incident, $note, $by);
    }

    public function resolveIncident(SysIncident $incident, ?string $note = null, string $by = 'auto'): SysIncident
    {
        if ($incident->status === SysIncident::STATUS_RESOLVED) {
            return $incident;
        }

        $incident->forceFill([
            'status' => SysIncident::STATUS_RESOLVED,
            'open_key' => null,          // NULL agar unique index tidak menghalangi insiden baru
            'resolved_at' => now(),
            'resolved_by' => $by,
            'resolution_note' => $note,
        ])->save();

        return $incident;
    }

    public function ack(SysIncident $incident, string $by): SysIncident
    {
        if ($incident->status === SysIncident::STATUS_RESOLVED) {
            return $incident;
        }

        $incident->forceFill([
            'status' => SysIncident::STATUS_ACK,
            'acked_at' => $incident->acked_at ?? now(),
            'acked_by' => $by,
        ])->save();

        return $incident;
    }

    public function openCount(?string $severity = null): int
    {
        return SysIncident::query()->open()
            ->when($severity, fn ($q) => $q->where('severity', $severity))
            ->count();
    }

    public function criticalOpenCount(): int
    {
        return $this->openCount('critical');
    }

    /**
     * @return array{0:bool,1:array}
     */
    protected function maybeNotify(SysIncident $incident, bool $created): array
    {
        if (! $this->notifier->enabled()) {
            return [false, []];
        }

        if (! $this->notifier->meetsThreshold((string) $incident->severity)) {
            return [false, []];
        }

        $cooldown = (int) config('general.notify.cooldown_minutes', 30);

        if ($incident->notified_at && $incident->notified_at->gt(now()->subMinutes($cooldown))) {
            return [false, []];
        }

        /* Kunci singkat: dua worker tidak mengirim pesan sama. */
        $lock = cache()->lock('general:notify:'.$incident->id, 30);

        if (! $lock->get()) {
            return [false, []];
        }

        try {
            $results = $this->notifier->sendIncident($incident);
            $sent = in_array(true, $results, true);

            if ($sent) {
                $incident->forceFill([
                    'notified_at' => now(),
                    'notify_count' => $incident->notify_count + 1,
                ])->save();
            }

            Log::info('[general] incident notify', [
                'fingerprint' => $incident->fingerprint,
                'created' => $created,
                'results' => $results,
            ]);

            return [$sent, $results];
        } catch (Throwable $e) {
            Log::warning('[general] incident notify error', ['error' => $e->getMessage()]);

            return [false, []];
        } finally {
            $lock->release();
        }
    }

    protected function rankId(string $severity): ?int
    {
        static $cache = [];

        if (! array_key_exists($severity, $cache)) {
            $cache[$severity] = DB::table('sys_ranks')->where('code', $severity)->value('id');
        }

        return $cache[$severity];
    }
}
