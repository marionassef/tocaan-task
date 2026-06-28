<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\Response;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Services\AuthService;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService)
    {
    }

    public function register(RegisterRequest $request)
    {
        $payload = $this->authService->register($request->validated());

        return Response::success('User registered successfully.', [
            'user' => new UserResource($payload['user']),
            'token' => $payload['token'],
            'token_type' => $payload['token_type'],
        ], 201);
    }

    public function login(LoginRequest $request)
    {
        $payload = $this->authService->login($request->validated());

        if ($payload === null) {
            return Response::error('The provided credentials are invalid.', 422);
        }

        return Response::success('Login successful.', [
            'user' => new UserResource($payload['user']),
            'token' => $payload['token'],
            'token_type' => $payload['token_type'],
        ]);
    }

    public function logout(Request $request)
    {
        $this->authService->logout($request->bearerToken());

        return Response::success('Logout successful.');
    }

    public function me(Request $request)
    {
        return Response::success('Current user retrieved successfully.', new UserResource($request->user()));
    }
}
