<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\SsoHandoffService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase3SsoAndIsolationTest extends TestCase
{
    private function makeToken(array $overrides = [], ?string $secret = null, string $prefix = 'v1'): string
    {
        $sec = $secret ?? (string) config('services.sso.shared_secret');
        $now = time();
        $payload = array_merge([
            'iss' => 'rois-os',
            'aud' => (string) config('services.sso.audience', 'rok-db'),
            'sub' => (string) config('services.sso.mapped_admin_email'),
            'role' => 'owner',
            'jti' => (string) Str::uuid7(),
            'iat' => $now,
            'exp' => $now + 30,
        ], $overrides);
        $b = SsoHandoffService::base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES));
        $s = SsoHandoffService::base64UrlEncode(hash_hmac('sha256', "{$prefix}.{$b}", $sec, true));
        return "{$prefix}.{$b}.{$s}";
    }

    public function test_valid_sso_logs_in_admin_and_replay_is_rejected(): void
    {
        $jti = (string) Str::uuid7();
        $token = $this->makeToken(['jti' => $jti]);
        try {
            $res1 = $this->get('/auth/sso?token='.urlencode($token));
            $res1->assertRedirect('/stok');
            $this->assertAuthenticated();
            $this->assertTrue((bool) auth()->user()->is_admin);

            // Replay exact same token must return 401
            $res2 = $this->get('/auth/sso?token='.urlencode($token));
            $res2->assertStatus(401);
        } finally {
            DB::table('sso_consumed_nonces')->where('jti', $jti)->delete();
        }
    }

    public function test_tampered_expired_wrong_aud_and_unmapped_sub_rejected(): void
    {
        $now = time();
        $this->get('/auth/sso?token='.urlencode($this->makeToken([], 'wrong-secret')))->assertStatus(401);
        $this->get('/auth/sso?token='.urlencode($this->makeToken(['iat' => $now - 60, 'exp' => $now - 30])))->assertStatus(401);
        $this->get('/auth/sso?token='.urlencode($this->makeToken(['aud' => 'email-aja'])))->assertStatus(401);
        $this->get('/auth/sso?token='.urlencode($this->makeToken(['sub' => 'hacker@evil.test'])))->assertStatus(403);
        $this->get('/auth/sso?token='.urlencode($this->makeToken([], null, 'v0')))->assertStatus(401);
    }

    public function test_regular_operator_cannot_access_admin_or_general(): void
    {
        $operator = User::query()->where('is_admin', false)->first();
        $this->assertNotNull($operator, 'Expected at least one non-admin operator');
        $this->actingAs($operator)->get('/admin')->assertStatus(403);
        $this->actingAs($operator)->get('/general')->assertStatus(403);
    }
}
