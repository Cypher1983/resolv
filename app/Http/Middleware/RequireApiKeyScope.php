<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a request through only when it was made with an integration key that
 * holds the given scope, e.g. "api.scope:tickets:read". Runs after api.key.
 */
class RequireApiKeyScope
{
    public function handle(Request $request, Closure $next, string $scope): Response
    {
        /** @var ApiKey|null $apiKey */
        $apiKey = $request->attributes->get('api_key');

        if (! $apiKey || ! $apiKey->isIntegration() || ! $apiKey->hasScope($scope)) {
            return response()->json(['message' => "This key does not have the {$scope} scope."], 403);
        }

        return $next($request);
    }
}
