<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Customer;
use App\Models\CustomerContact;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class ApplicationSummaryController extends Controller
{
    /**
     * Ticket counts for every active application, with the customers who use
     * it and their contacts' names and roles only.
     */
    public function __invoke(): JsonResponse
    {
        $openStatuses = config('tickets.auto_assign.open_statuses');

        $applications = Application::query()
            ->where('is_active', true)
            ->withCount([
                'tickets as open_count' => fn ($query) => $query->where('status', 'open'),
                'tickets as pending_count' => fn ($query) => $query->where('status', 'pending'),
                'tickets as urgent_count' => fn ($query) => $query->whereIn('status', $openStatuses)->where('priority', 'urgent'),
                'tickets as sla_at_risk_count' => fn ($query) => $query->slaAtRisk(),
                'tickets as sla_breached_count' => fn ($query) => $query->slaBreached(),
            ])
            ->withMin(['tickets as oldest_open_at' => fn ($query) => $query->whereIn('status', $openStatuses)], 'created_at')
            ->with([
                'customers' => fn ($query) => $query->select(['customers.id', 'customers.name'])->orderBy('customers.name'),
                'customers.contacts' => fn ($query) => $query
                    ->select(['id', 'customer_id', 'name', 'role', 'is_default'])
                    ->orderByDesc('is_default')
                    ->orderBy('name'),
            ])
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $applications->map(fn (Application $application) => [
                'slug' => $application->slug,
                'name' => $application->name,
                'open' => $application->open_count,
                'pending' => $application->pending_count,
                'urgent' => $application->urgent_count,
                'sla_at_risk' => $application->sla_at_risk_count,
                'sla_breached' => $application->sla_breached_count,
                'oldest_open_at' => $application->oldest_open_at
                    ? Carbon::parse($application->oldest_open_at)->toIso8601String()
                    : null,
                'customers' => $application->customers->map(fn (Customer $customer) => [
                    'name' => $customer->name,
                    'contacts' => $customer->contacts->map(fn (CustomerContact $contact) => [
                        'name' => $contact->name,
                        'role' => $contact->role,
                    ])->values(),
                ])->values(),
            ]),
            'generated_at' => now()->toIso8601String(),
        ]);
    }
}
