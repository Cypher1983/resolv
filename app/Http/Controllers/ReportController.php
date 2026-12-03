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
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const EXPORTABLE = ['priorities', 'customers', 'teams', 'agents', 'breached'];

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

    /**
     * Download one report table as CSV, using the same filters as the page.
     */
    public function export(Request $request, string $section): StreamedResponse
    {
        abort_unless(in_array($section, self::EXPORTABLE, true), 404);
        $this->validateFilters($request);

        $filters = ReportFilters::fromRequest($request, $request->user());
        $report = new ReportService($filters);
        $dates = $filters->dates();

        [$header, $rows] = match ($section) {
            'breached' => [
                ['Reference', 'Subject', 'Priority', 'Status', 'Customer', 'Team', 'Assignee', 'Due'],
                array_map(fn (array $row) => [
                    $row['reference_id'], $row['subject'], $row['priority'], $row['status'],
                    $row['customer'], $row['team'], $row['assignee'], $row['due_at'],
                ], $report->breachedOpen(1000)),
            ],
            default => [
                ['Name', 'Created', 'Resolved', 'Open now', 'SLA met', 'SLA missed', 'Compliance %', 'Avg resolution (business hours)', 'Avg CSAT', 'CSAT responses'],
                array_map(fn (array $row) => [
                    $row['name'], $row['created'], $row['resolved'], $row['open'], $row['met'], $row['missed'],
                    $row['compliance'],
                    $row['avg_resolution_minutes'] === null ? null : round($row['avg_resolution_minutes'] / 60, 1),
                    $row['csat_average'], $row['csat_responses'],
                ], match ($section) {
                    'priorities' => $report->byPriority(),
                    'customers' => $report->byCustomer(),
                    'teams' => $report->byTeam(),
                    'agents' => $report->byAgent(),
                }),
            ],
        };

        $filename = "report-{$section}-{$dates['from']}-to-{$dates['to']}.csv";

        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $header);

            foreach ($rows as $row) {
                fputcsv($out, $row);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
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
            'agents' => User::whereHas('roles', fn ($q) => $q->whereIn('name', ['agent', 'admin']))
                // Same scope as the team filter: non-admins only pick from their own teams' members.
                ->unless($user->isAdmin(), fn ($q) => $q->whereHas('teams', fn ($t) => $t->whereIn('teams.id', $teams->pluck('id'))))
                ->orderBy('name')
                ->get(['id', 'name']),
            'priorities' => Priority::orderBy('position')->get(['slug', 'name']),
        ];
    }
}
