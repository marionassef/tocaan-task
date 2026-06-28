<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;

class JwtService
{
    private const ALGORITHM = 'HS256';

    public function issueToken(User $user): string
    {
        $now = now();
        $ttl = max(1, (int) config('jwt.ttl', 120));
        $jti = (string) Str::uuid();

        $payload = [
            'iss' => config('jwt.issuer'),
            'sub' => $user->getKey(),
            'iat' => $now->timestamp,
            'exp' => $now->addMinutes($ttl)->timestamp,
            'jti' => $jti,
            'email' => $user->email,
        ];

        return $this->encode($payload);
    }

    public function payloadFromToken(string $token): object
    {
        [$header, $payload, $signature] = $this->splitToken($token);
        $this->assertSignature($header, $payload, $signature);

        $decoded = json_decode($this->base64UrlDecode($payload), false, 512, JSON_THROW_ON_ERROR);

        if (isset($decoded->exp) && now()->timestamp > ((int) $decoded->exp + (int) config('jwt.leeway', 0))) {
            throw new RuntimeException('Token has expired.');
        }

        if (isset($decoded->jti) && Cache::has($this->blacklistKey((string) $decoded->jti))) {
            throw new RuntimeException('Token has been revoked.');
        }

        return $decoded;
    }

    public function revokeToken(string $token): void
    {
        $payload = $this->payloadFromToken($token);
        $expiresInSeconds = max(1, ((int) $payload->exp) - now()->timestamp);

        Cache::put($this->blacklistKey((string) $payload->jti), true, $expiresInSeconds);
    }

    private function encode(array $payload): string
    {
        $header = $this->base64UrlEncode(json_encode([
            'alg' => self::ALGORITHM,
            'typ' => 'JWT',
        ], JSON_THROW_ON_ERROR));

        $payload = $this->base64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR));
        $signature = $this->sign($header.'.'.$payload);

        return $header.'.'.$payload.'.'.$signature;
    }

    private function splitToken(string $token): array
    {
        $segments = explode('.', $token);

        if (count($segments) !== 3) {
            throw new RuntimeException('The token format is invalid.');
        }

        return $segments;
    }

    private function assertSignature(string $header, string $payload, string $signature): void
    {
        $expected = $this->sign($header.'.'.$payload);

        if (! hash_equals($expected, $signature)) {
            throw new RuntimeException('The token signature is invalid.');
        }
    }

    private function sign(string $value): string
    {
        $secret = (string) config('jwt.secret', '');

        if ($secret === '') {
            throw new RuntimeException('JWT secret is not configured.');
        }

        return $this->base64UrlEncode(hash_hmac('sha256', $value, $secret, true));
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): string
    {
        return base64_decode(strtr($value, '-_', '+/'), true);
    }

    private function blacklistKey(string $jti): string
    {
        return 'jwt:blacklist:'.$jti;
    }
}
