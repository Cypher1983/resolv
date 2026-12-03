<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Application;
use Illuminate\Http\JsonResponse;

class ApplicationSummaryController extends Controller
{
    /**
     * Open, urgent and SLA-at-risk ticket counts for every application.
     */
    public function __invoke(): JsonResponse
    {
        $openStatuses = config('tickets.auto_assign.open_statuses');

        $applications = Application::query()
            ->withCount([
                'tickets as open_count' => fn ($query) => $query->whereIn('status', $openStatuses),
                'tickets as urgent_count' => fn ($query) => $query->whereIn('status', $openStatuses)->where('priority', 'urgent'),
                'tickets as sla_at_risk_count' => fn ($query) => $query->slaAtRisk(),
            ])
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $applications->map(fn (Application $application) => [
                'slug' => $application->slug,
                'name' => $application->name,
                'is_active' => (bool) $application->is_active,
                'open' => $application->open_count,
                'urgent' => $application->urgent_count,
                'sla_at_risk' => $application->sla_at_risk_count,
            ]),
        ]);
    }
}
