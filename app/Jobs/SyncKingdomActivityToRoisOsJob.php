<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SyncKingdomActivityToRoisOsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 4;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(public array $payload) {}

    /** @return array<int, int> */
    public function backoff(): array
    {
        return [10, 30, 120, 300];
    }

    public function handle(): void
    {
        $internalUrl = rtrim(trim((string) config('services.rois_os.internal_url')), '/');
        $url = $internalUrl !== ''
            ? $internalUrl.'/api/kingdom-jockey/webhook'
            : trim((string) config('services.rois_os.webhook_url'));

        $secret = trim((string) config('services.rois_os.webhook_secret'));
        $hmacSecret = trim((string) config('services.rois_os.hmac_secret'));

        if ($url === '' || ($secret === '' && $hmacSecret === '')) {
            Log::warning('SyncKingdomActivityToRoisOsJob skipped: missing target URL or secret');

            return;
        }

        $json = json_encode($this->payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
        $headers = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
        if ($secret !== '') {
            $headers['X-KJ-Secret'] = $secret;
            $headers['X-Cron-Secret'] = $secret;
        }
        if ($hmacSecret !== '') {
            $ts = (string) time();
            $headers['X-Rois-Timestamp'] = $ts;
            $headers['X-Rois-Signature'] = 'sha256='.hash_hmac('sha256', "{$ts}.{$json}", $hmacSecret);
        }

        $resp = Http::withHeaders($headers)
            ->withBody($json, 'application/json')
            ->connectTimeout(3)
            ->timeout(5)
            ->post($url);

        if ($resp->serverError()) {
            throw new RuntimeException("rois-os webhook HTTP {$resp->status()}");
        }

        if (! $resp->successful()) {
            Log::warning('SyncKingdomActivityToRoisOsJob non-retryable HTTP error: '.$resp->status().' '.$resp->body());
        }
    }
}
