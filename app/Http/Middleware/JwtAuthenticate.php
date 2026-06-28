<?php

namespace App\Http\Middleware;

use App\Helpers\Response;
use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Throwable;

class JwtAuthenticate
{
    public function __construct(private readonly JwtService $jwtService)
    {
    }

    public function handle(Request $request, Closure $next): SymfonyResponse
    {
        $token = $request->bearerToken();

        if ($token === null || $token === '') {
            return Response::error('Authentication token is missing.', 401);
        }

        try {
            $payload = $this->jwtService->payloadFromToken($token);
            $user = User::query()->findOrFail((int) $payload->sub);

            Auth::setUser($user);
            $request->setUserResolver(static fn (): User => $user);
        } catch (Throwable $throwable) {
            return Response::error($throwable->getMessage(), 401);
        }

        return $next($request);
    }
}
