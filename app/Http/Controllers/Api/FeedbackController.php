<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListFeedbackRequest;
use App\Http\Resources\IntegrationFeedbackResource;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;

class FeedbackController extends Controller
{
    private const DEFAULT_PER_PAGE = 10;

    /**
     * Client feedback on tickets on active systems, newest first.
     */
    public function __invoke(ListFeedbackRequest $request): JsonResponse
    {
        $filters = $request->validated();

        $feedback = Ticket::query()
            ->with(['application:id,slug,name', 'customer:id,name'])
            ->whereNotNull('csat_submitted_at')
            ->whereNotNull('csat_rating')
            ->whereHas('application', fn ($query) => $query
                ->where('is_active', true)
                ->when($filters['application'] ?? null, fn ($query, $slugs) => $query->whereIn('slug', $slugs)))
            ->latest('csat_submitted_at')
            ->latest('id')
            ->paginate($filters['per_page'] ?? self::DEFAULT_PER_PAGE);

        return response()->json([
            'data' => IntegrationFeedbackResource::collection($feedback->items()),
            'meta' => [
                'page' => $feedback->currentPage(),
                'per_page' => $feedback->perPage(),
                'total' => $feedback->total(),
                'last_page' => $feedback->lastPage(),
            ],
        ]);
    }
}
