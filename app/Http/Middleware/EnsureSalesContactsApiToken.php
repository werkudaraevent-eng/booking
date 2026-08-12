<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSalesContactsApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expectedHash = (string) config('sales-contacts-api.token_hash');

        if (! preg_match('/^[a-f0-9]{64}$/i', $expectedHash)) {
            return $this->error(
                'API_NOT_CONFIGURED',
                'The Sales Mission Contacts API is not configured.',
                Response::HTTP_SERVICE_UNAVAILABLE
            );
        }

        $token = $request->bearerToken();

        if (! $token || ! hash_equals(strtolower($expectedHash), hash('sha256', $token))) {
            return $this->error(
                'UNAUTHENTICATED',
                'A valid Bearer token is required.',
                Response::HTTP_UNAUTHORIZED
            );
        }

        return $next($request);
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ], $status);
    }
}
