<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Http;
use Throwable;

class RoisAuthAuditListener
{
    public function handle(object $event): void
    {
        $base = rtrim(trim((string) config('services.rois_os.internal_url')), '/');
        $secret = trim((string) config('services.rois_os.hmac_secret'));
        if ($base === '' || $secret === '') {
            return;
        }

        $email = 'unknown';
        $role = null;
        $eventType = match (true) {
            $event instanceof Login => 'login_success',
            $event instanceof Failed => 'login_failed',
            $event instanceof Logout => 'logout',
            $event instanceof Lockout => 'lockout',
            default => null,
        };

        if ($eventType === null) {
            return;
        }

        if ($event instanceof Login || $event instanceof Logout) {
            $user = $event->user;
            $email = (string) ($user?->email ?? $user?->name ?? 'unknown');
            $role = ($user && method_exists($user, 'isAdmin') && $user->isAdmin()) ? 'admin' : 'operator';
        } elseif ($event instanceof Failed) {
            $creds = $event->credentials ?? [];
            $email = (string) ($creds['email'] ?? $creds['username'] ?? 'unknown');
            $role = 'unknown';
        } elseif ($event instanceof Lockout) {
            $email = (string) ($event->request?->input('email') ?? $event->request?->input('username') ?? 'unknown');
            $role = 'unknown';
        }

        $req = request();
        $payload = [
            'app_name' => 'rok-db',
            'user_email' => mb_substr($email, 0, 191),
            'user_role' => $role,
            'event_type' => $eventType,
            'ip_address' => mb_substr((string) ($req?->ip() ?? ''), 0, 45),
            'user_agent' => mb_substr((string) ($req?->userAgent() ?? ''), 0, 255),
            'meta_json' => [],
        ];

        try {
            $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
            $ts = (string) time();
            $sig = 'sha256='.hash_hmac('sha256', "{$ts}.{$json}", $secret);

            Http::withHeaders([
                'Content-Type' => 'application/json',
                'X-Rois-Timestamp' => $ts,
                'X-Rois-Signature' => $sig,
            ])
                ->withBody($json, 'application/json')
                ->connectTimeout(2)
                ->timeout(3)
                ->post($base.'/api/general/ingest/external-auth');
        } catch (Throwable) {
            // Never disrupt user auth flow on audit telemetry error
        }
    }
}
