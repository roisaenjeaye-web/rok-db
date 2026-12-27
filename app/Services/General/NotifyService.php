<?php

namespace App\Services\General;

use App\Models\General\SysIncident;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Notifikasi keluar untuk insiden critical (Telegram / WhatsApp gateway).
 * Tidak pernah memblokir alur ingest: semua kegagalan hanya di-log.
 */
class NotifyService
{
    public function enabled(): bool
    {
        if (! config('general.notify.enabled')) {
            return false;
        }

        return $this->telegramReady() || $this->whatsappReady();
    }

    public function telegramReady(): bool
    {
        return (bool) config('general.notify.telegram.enabled')
            && filled(config('general.notify.telegram.token'))
            && filled(config('general.notify.telegram.chat_id'));
    }

    public function whatsappReady(): bool
    {
        return (bool) config('general.notify.whatsapp.enabled')
            && filled(config('general.notify.whatsapp.endpoint'))
            && filled(config('general.notify.whatsapp.target'));
    }

    /** Apakah severity ini memenuhi ambang notifikasi? */
    public function meetsThreshold(string $severity): bool
    {
        $min = (string) config('general.notify.min_severity', 'critical');

        return \App\Models\General\SysRank::weightOf($severity) >= \App\Models\General\SysRank::weightOf($min);
    }

    /**
     * @return array<string,bool> status per channel
     */
    public function sendIncident(SysIncident $incident): array
    {
        if (! $this->enabled()) {
            return [];
        }

        $message = $this->formatIncident($incident);
        $results = [];

        if ($this->telegramReady()) {
            $results['telegram'] = $this->sendTelegram($message);
        }

        if ($this->whatsappReady()) {
            $results['whatsapp'] = $this->sendWhatsapp($message);
        }

        return $results;
    }

    public function sendRaw(string $message): array
    {
        $results = [];

        if ($this->telegramReady()) {
            $results['telegram'] = $this->sendTelegram($message);
        }

        if ($this->whatsappReady()) {
            $results['whatsapp'] = $this->sendWhatsapp($message);
        }

        return $results;
    }

    public function formatIncident(SysIncident $incident): string
    {
        $emoji = match ($incident->severity) {
            'critical' => '🚨',
            'high' => '⚠️',
            'medium' => '🔶',
            default => 'ℹ️',
        };

        $lines = [
            $emoji.' <b>'.e($incident->severity).'</b> — '.e($incident->title),
            'Fingerprint: <code>'.e($incident->fingerprint).'</code>',
            'Node: '.e($incident->node?->code ?? '-'),
            'Mulai: '.($incident->opened_at?->timezone(config('app.timezone'))->format('d/m H:i') ?? '-'),
            'Kejadian: '.$incident->occurrences.'x',
        ];

        if (filled($incident->detail)) {
            $lines[] = '';
            $lines[] = e(mb_substr((string) $incident->detail, 0, 400));
        }

        $lines[] = '';
        $lines[] = '<i>rois-os · general · 0 token</i>';

        return implode("\n", $lines);
    }

    protected function sendTelegram(string $message): bool
    {
        $token = (string) config('general.notify.telegram.token');
        $chatId = (string) config('general.notify.telegram.chat_id');
        $base = rtrim((string) config('general.notify.telegram.api_base', 'https://api.telegram.org'), '/');

        try {
            $response = Http::timeout((int) config('general.notify.timeout', 6))
                ->retry(2, 200, throw: false)
                ->asForm()
                ->post("{$base}/bot{$token}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $message,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ]);

            if (! $response->successful()) {
                Log::warning('[general] telegram notify failed', [
                    'status' => $response->status(),
                    'body' => mb_substr($response->body(), 0, 300),
                ]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('[general] telegram notify exception', ['error' => $e->getMessage()]);

            return false;
        }
    }

    protected function sendWhatsapp(string $message): bool
    {
        $endpoint = (string) config('general.notify.whatsapp.endpoint');
        $token = (string) config('general.notify.whatsapp.token');
        $target = (string) config('general.notify.whatsapp.target');

        /* Plain text untuk WA (tag HTML dibuang). */
        $plain = trim(strip_tags(str_replace(['<br>', '</b>'], ["\n", ''], $message)));

        try {
            $response = Http::timeout((int) config('general.notify.timeout', 6))
                ->retry(2, 200, throw: false)
                ->withHeaders(array_filter(['Authorization' => $token]))
                ->asForm()
                ->post($endpoint, [
                    'target' => $target,
                    'message' => $plain,
                    'countryCode' => '62',
                ]);

            if (! $response->successful()) {
                Log::warning('[general] whatsapp notify failed', [
                    'status' => $response->status(),
                    'body' => mb_substr($response->body(), 0, 300),
                ]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('[general] whatsapp notify exception', ['error' => $e->getMessage()]);

            return false;
        }
    }
}
