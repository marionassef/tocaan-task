<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JwtMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_rejects_missing_bearer_token(): void
    {
        $this->getJson('/api/v1/orders')
            ->assertUnauthorized()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('message', 'Authentication token is missing.');
    }

    public function test_api_rejects_revoked_bearer_token(): void
    {
        $user = User::factory()->create();
        $service = app(JwtService::class);
        $token = $service->issueToken($user);

        $service->revokeToken($token);

        $this->getJson('/api/v1/orders', ['Authorization' => 'Bearer '.$token])
            ->assertUnauthorized()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('message', 'Token has been revoked.');
    }
}
