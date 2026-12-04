<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $base = Ticket::query()->forUser($user);

        $stats = [
            'total'    => (clone $base)->count(),
            'open'     => (clone $base)->where('status', 'open')->count(),
            'pending'  => (clone $base)->where('status', 'pending')->count(),
            'resolved' => (clone $base)->where('status', 'resolved')->count(),
            'closed'   => (clone $base)->where('status', 'closed')->count(),
        ];

        // Last 7-day trend
        $trend = collect(range(6, 0))->map(function (int $daysAgo) use ($base, $user) {
            $date = now()->subDays($daysAgo);

            return [
                'label' => $date->format('D'),
                'date'  => $date->toDateString(),
                'count' => (clone $base)->whereDate('created_at', $date)->count(),
            ];
        })->values();

        // Resolved today
        $resolvedToday = (clone $base)
            ->where('status', 'resolved')
            ->whereDate('resolved_at', today())
            ->count();

        // Closed today
        $closedToday = (clone $base)
            ->where('status', 'closed')
            ->whereDate('closed_at', today())
            ->count();

        // Avg first-reply time in hours (last 30 days, staff only)
        $avgReplyHours = null;
        if ($user->isStaff()) {
            // Averaged in PHP: TIMESTAMPDIFF is MySQL-only and fails on PostgreSQL and SQLite
            $avgMinutes = Ticket::whereNotNull('first_replied_at')
                ->where('created_at', '>=', now()->subDays(30))
                ->get(['created_at', 'first_replied_at'])
                ->avg(fn (Ticket $ticket) => (int) $ticket->created_at->diffInMinutes($ticket->first_replied_at));
            $avgReplyHours = $avgMinutes ? round($avgMinutes / 60, 1) : null;
        }

        // Recent tickets
        $recentTickets = Ticket::with(['user:id,name,email', 'category:id,name,color', 'assignedAgent:id,name'])
            ->forUser($user)
            ->latest()
            ->limit(8)
            ->get();

        // Top agents (admin/agent only)
        $topAgents = [];
        if ($user->isStaff()) {
            $topAgents = User::whereHas('roles', fn($q) => $q->where('name', 'agent')->where('guard_name', 'web'))
                ->withCount([
                    'assignedTickets as open_count'     => fn($q) => $q->where('status', 'open'),
                    'assignedTickets as resolved_count' => fn($q) => $q->where('status', 'resolved'),
                ])
                ->orderByDesc('resolved_count')
                ->limit(5)
                ->get(['id', 'name', 'email']);
        }

        return Inertia::render('Dashboard', [
            'stats'         => $stats,
            'trend'         => $trend,
            'resolvedToday' => $resolvedToday,
            'closedToday'   => $closedToday,
            'avgReplyHours' => $avgReplyHours,
            'recentTickets' => $recentTickets,
            'topAgents'     => $topAgents,
        ]);
    }
}
