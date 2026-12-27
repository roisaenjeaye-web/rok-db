<?php
namespace App\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SsoHandoffService
{
    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $data): string|false
    {
        $pad = strlen($data) % 4;
        if ($pad > 0) $data .= str_repeat('=', 4 - $pad);
        return base64_decode(strtr($data, '-_', '+/'), true);
    }

    /** @return array<string, mixed> */
    public function consume(string $token): array
    {
        $secret = trim((string) config('services.sso.shared_secret', ''));
        $expectedAud = trim((string) config('services.sso.audience', 'rok-db'));
        $parts = explode('.', $token);
        if (count($parts) !== 3 || $parts[0] !== 'v1' || $secret === '') {
            throw new RuntimeException('Invalid SSO token format', 401);
        }
        [$ver, $payloadB64, $sigB64] = $parts;
        $expectedSig = self::base64UrlEncode(hash_hmac('sha256', "{$ver}.{$payloadB64}", $secret, true));
        if (! hash_equals($expectedSig, $sigB64)) {
            throw new RuntimeException('Invalid SSO signature', 401);
        }
        $raw = self::base64UrlDecode($payloadB64);
        $data = $raw !== false ? json_decode($raw, true) : null;
        if (! is_array($data)) throw new RuntimeException('Invalid SSO payload', 401);

        $now = time();
        if (($data['iss'] ?? '') !== 'rois-os') throw new RuntimeException('Invalid SSO issuer', 401);
        if (($data['aud'] ?? '') !== $expectedAud) throw new RuntimeException('Invalid SSO audience', 401);
        if (($data['role'] ?? '') !== 'owner') throw new RuntimeException('Invalid SSO role', 403);
        if (empty($data['jti']) || ! isset($data['iat'], $data['exp'], $data['sub'])) {
            throw new RuntimeException('Missing SSO claims', 401);
        }
        if ($now > ((int) $data['exp'] + 5)) throw new RuntimeException('SSO token expired', 401);
        if (((int) $data['iat']) > ($now + 5)) throw new RuntimeException('SSO token not yet valid', 401);

        $mappedEmail = mb_strtolower(trim((string) config('services.sso.mapped_admin_email', '')));
        $sub = mb_strtolower(trim((string) $data['sub']));
        if ($mappedEmail === '' || ! hash_equals($mappedEmail, $sub)) {
            throw new RuntimeException('SSO subject is not mapped to local admin', 403);
        }

        // Atomic anti-replay insert
        try {
            DB::table('sso_consumed_nonces')->insert([
                'jti' => (string) $data['jti'],
                'consumed_at' => now(),
            ]);
        } catch (QueryException) {
            throw new RuntimeException('SSO token already consumed (replay detected)', 401);
        }

        return $data;
    }
}
