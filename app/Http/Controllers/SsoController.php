<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SsoHandoffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class SsoController extends Controller
{
    public function consume(Request $request, SsoHandoffService $sso): RedirectResponse|Response
    {
        $token = trim((string) $request->query('token', ''));
        if ($token === '') {
            return response('Missing SSO token', 401, ['Cache-Control' => 'no-store']);
        }

        try {
            $claims = $sso->consume($token);
        } catch (RuntimeException $e) {
            $code = in_array($e->getCode(), [401, 403], true) ? $e->getCode() : 401;
            return response($e->getMessage(), $code, ['Cache-Control' => 'no-store']);
        }

        $mappedEmail = mb_strtolower(trim((string) config('services.sso.mapped_admin_email', '')));
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$mappedEmail])
            ->where('is_admin', true)
            ->first();

        if (! $user) {
            return response('Mapped admin account not found', 403, ['Cache-Control' => 'no-store']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        // Emit async-best-effort sso_handoff audit to rois-os
        try {
            $base = rtrim(trim((string) config('services.rois_os.internal_url')), '/');
            $secret = trim((string) config('services.rois_os.hmac_secret'));
            if ($base !== '' && $secret !== '') {
                $payload = json_encode([
                    'app_name' => 'rok-db',
                    'user_email' => $user->email,
                    'user_role' => 'admin',
                    'event_type' => 'sso_handoff',
                    'ip_address' => mb_substr((string) ($request->ip() ?? ''), 0, 45),
                    'user_agent' => mb_substr((string) ($request->userAgent() ?? ''), 0, 255),
                    'meta_json' => ['jti' => $claims['jti'] ?? null],
                ], JSON_UNESCAPED_SLASHES) ?: '{}';
                $ts = (string) time();
                $sig = 'sha256='.hash_hmac('sha256', "{$ts}.{$payload}", $secret);
                Http::withHeaders(['Content-Type' => 'application/json', 'X-Rois-Timestamp' => $ts, 'X-Rois-Signature' => $sig])
                    ->withBody($payload, 'application/json')->connectTimeout(1)->timeout(2)
                    ->post($base.'/api/general/ingest/external-auth');
            }
        } catch (Throwable) {}

        $allowedNext = ['/stok', '/general', '/eco', '/operations', '/developer', '/admin'];
        $next = trim((string) $request->query('next', '/stok'));
        if (! in_array($next, $allowedNext, true)) {
            $next = '/stok';
        }

        return redirect($next)->header('Cache-Control', 'no-store, private');
    }
}
