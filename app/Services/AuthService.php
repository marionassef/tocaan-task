<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    public function __construct(private readonly JwtService $jwtService)
    {
    }

    public function register(array $data): array
    {
        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        return $this->formatResponse($user);
    }

    public function login(array $data): ?array
    {
        $user = User::query()->where('email', $data['email'])->first();

        if ($user === null || ! Hash::check($data['password'], $user->password)) {
            return null;
        }

        return $this->formatResponse($user);
    }

    public function logout(?string $token): void
    {
        if ($token !== null && $token !== '') {
            $this->jwtService->revokeToken($token);
        }
    }

    private function formatResponse(User $user): array
    {
        return [
            'user' => $user,
            'token' => $this->jwtService->issueToken($user),
            'token_type' => 'Bearer',
        ];
    }
}
