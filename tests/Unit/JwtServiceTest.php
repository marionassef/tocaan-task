<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Tests\TestCase;

class JwtServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_payload_from_token_rejects_malformed_token(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The token format is invalid.');

        app(JwtService::class)->payloadFromToken('bad-token');
    }

    public function test_payload_from_token_rejects_tampered_signature(): void
    {
        $user = User::factory()->create();
        $token = app(JwtService::class)->issueToken($user);
        $tampered = substr($token, 0, -1).(substr($token, -1) === 'a' ? 'b' : 'a');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The token signature is invalid.');

        app(JwtService::class)->payloadFromToken($tampered);
    }

    public function test_payload_from_token_rejects_revoked_token(): void
    {
        $user = User::factory()->create();
        $service = app(JwtService::class);
        $token = $service->issueToken($user);
        $payload = $this->decodeJwtPayload($token);

        Cache::put('jwt:blacklist:'.$payload['jti'], true, now()->addMinutes(5));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Token has been revoked.');

        $service->payloadFromToken($token);
    }

    private function decodeJwtPayload(string $token): array
    {
        [, $payload] = explode('.', $token);

        return json_decode(base64_decode(strtr($payload, '-_', '+/')), true, 512, JSON_THROW_ON_ERROR);
    }
}
