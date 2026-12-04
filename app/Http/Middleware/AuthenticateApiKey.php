<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates external API calls by API key, sent as
 * "Authorization: Bearer <key>" (or the X-Api-Key header as a fallback).
 * The matched key is stored on the request attributes, and for an
 * application key its application too.
 */
class AuthenticateApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $plain = $request->bearerToken() ?: $request->header('X-Api-Key');

        $apiKey = $plain ? ApiKey::findActive($plain) : null;

        if (! $apiKey) {
            return $this->reject('Invalid or missing API key.', 401);
        }

        // An integration key has no application; each endpoint checks its scopes.
        // The application attribute stays unset, so intake still refuses it.
        if ($apiKey->isIntegration()) {
            $request->attributes->set('api_key', $apiKey);

            $response = $next($request);

            // A call its scopes refused does not count as using the key.
            if ($response->getStatusCode() !== Response::HTTP_FORBIDDEN) {
                $apiKey->markUsed();
            }

            return $response;
        }

        if (! $apiKey->application) {
            return $this->reject('Invalid or missing API key.', 401);
        }

        if (! $apiKey->application->is_active) {
            return $this->reject('This system is not accepting tickets.', 403);
        }

        $apiKey->markUsed();

        $request->attributes->set('api_key', $apiKey);
        $request->attributes->set('application', $apiKey->application);

        return $next($request);
    }

    private function reject(string $message, int $status): JsonResponse
    {
        return response()->json(['message' => $message], $status);
    }
}
