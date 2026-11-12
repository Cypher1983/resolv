<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Priority;
use App\Models\Team;
use App\Models\User;
use App\Reports\ReportFilters;
use App\Reports\ReportService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $this->validateFilters($request);

        $user = $request->user();
        $filters = ReportFilters::fromRequest($request, $user);
        $report = new ReportService($filters);

        return Inertia::render('Reports/Index', [
            'summary' => $report->summary(),
            'trend' => $report->trend(),
            'byPriority' => $report->byPriority(),
            'byCustomer' => $report->byCustomer(),
            'byTeam' => $report->byTeam(),
            'byAgent' => $report->byAgent(),
            'breachedOpen' => $report->breachedOpen(),
            'filters' => array_merge($filters->dates(), $request->only(['customer_id', 'team_id', 'agent_id', 'priority'])),
            'options' => $this->filterOptions($user),
            'isTeamScoped' => $filters->teamScope !== null,
        ]);
    }

    private function validateFilters(Request $request): void
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'customer_id' => ['nullable', 'integer'],
            'team_id' => ['nullable', 'integer'],
            'agent_id' => ['nullable', 'integer'],
            'priority' => ['nullable', 'string'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function filterOptions(User $user): array
    {
        $teams = $user->isAdmin()
            ? Team::orderBy('name')->get(['id', 'name'])
            : $user->teams()->orderBy('name')->get(['teams.id', 'teams.name']);

        return [
            'customers' => Customer::orderBy('name')->get(['id', 'name']),
            'teams' => $teams->map(fn (Team $team) => ['id' => $team->id, 'name' => $team->name]),
            'agents' => User::whereHas('roles', fn ($q) => $q->whereIn('name', ['agent', 'admin']))->orderBy('name')->get(['id', 'name']),
            'priorities' => Priority::orderBy('position')->get(['slug', 'name']),
        ];
    }
}
