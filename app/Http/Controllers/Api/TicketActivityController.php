<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListTicketActivityRequest;
use App\Services\TicketActivityFeed;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class TicketActivityController extends Controller
{
    private const DEFAULT_LIMIT = 50;

    /**
     * Recent ticket events on active systems, newest first: by default the
     * last 24 hours.
     */
    public function __invoke(ListTicketActivityRequest $request, TicketActivityFeed $feed): JsonResponse
    {
        $filters = $request->validated();
        $since = isset($filters['since'])
            ? Carbon::parse($filters['since'])
            : now()->subHours(ListTicketActivityRequest::MAX_HOURS);

        return response()->json([
            'data' => $feed->since($since, $filters['application'] ?? null, $filters['limit'] ?? self::DEFAULT_LIMIT),
            'meta' => ['since' => $since->toIso8601String()],
        ]);
    }
}
