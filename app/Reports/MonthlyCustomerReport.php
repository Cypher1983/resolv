<?php

namespace App\Reports;

use App\Models\Customer;
use App\Models\Priority;
use App\Models\Ticket;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Content of a customer's monthly SLA report: the same figures as the staff
 * reports, scoped to one customer and one calendar month (business timezone).
 */
class MonthlyCustomerReport
{
    private ReportFilters $filters;

    private ReportService $service;

    public function __construct(public readonly Customer $customer, CarbonInterface $month)
    {
        $this->filters = ReportFilters::forCustomerMonth($customer->id, CarbonImmutable::instance($month));
        $this->service = new ReportService($this->filters);
    }

    /**
     * The report for the calendar month before $now (in the business timezone).
     */
    public static function forPreviousMonth(Customer $customer, ?CarbonInterface $now = null): self
    {
        $now = CarbonImmutable::instance($now ?? now())->setTimezone(ReportFilters::timezone());

        return new self($customer, $now->startOfMonth()->subMonth());
    }

    /**
     * First day of the reported month, as stored in the send log.
     */
    public function period(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->filters->dates()['from']);
    }

    public function periodLabel(): string
    {
        return $this->period()->format('F Y');
    }

    /**
     * @return array<string, mixed>
     */
    public function data(): array
    {
        $timezone = ReportFilters::timezone();
        $priorities = Priority::withTrashed()->pluck('name', 'slug');
        $localDate = fn (?CarbonInterface $at) => $at?->setTimezone($timezone)->format('j M Y');

        return [
            'customer' => $this->customer->name,
            'period' => $this->periodLabel(),
            'from' => $this->filters->dates()['from'],
            'to' => $this->filters->dates()['to'],
            'summary' => $this->service->summary(),
            // Only priorities with SLA results this month; open-ticket counts belong to the staff view.
            'by_priority' => array_values(array_filter($this->service->byPriority(), fn (array $row) => $row['resolved'] > 0)),
            'trend' => $this->service->trend(),
            'resolved_tickets' => $this->service->finishedQuery()
                ->orderByRaw('COALESCE(tickets.resolved_at, tickets.closed_at)')
                ->get()
                ->map(fn (Ticket $ticket) => [
                    'reference' => $ticket->reference_id,
                    'subject' => $ticket->subject,
                    'priority' => $priorities[$ticket->priority] ?? $ticket->priority,
                    'resolved_on' => $localDate($ticket->resolved_at ?? $ticket->closed_at),
                    'sla_met' => $ticket->sla_met,
                    'business_hours' => $ticket->resolution_business_minutes === null ? null : round($ticket->resolution_business_minutes / 60, 1),
                ])
                ->all(),
            'open_tickets' => $this->openAtMonthEnd()
                ->orderBy('tickets.created_at')
                ->get()
                ->map(fn (Ticket $ticket) => [
                    'reference' => $ticket->reference_id,
                    'subject' => $ticket->subject,
                    'priority' => $priorities[$ticket->priority] ?? $ticket->priority,
                    'logged_on' => $localDate($ticket->created_at),
                    'status' => $ticket->status,
                ])
                ->all(),
            'generated_at' => now()->setTimezone($timezone)->format('j M Y H:i'),
        ];
    }

    /**
     * Tickets logged by the end of the month that were not yet finished at that point.
     */
    private function openAtMonthEnd(): Builder
    {
        $end = $this->filters->to;

        return $this->service->baseQuery()
            ->where('tickets.created_at', '<=', $end)
            ->where(fn (Builder $q) => $q
                ->whereNotIn('tickets.status', ReportService::FINISHED)
                ->orWhereRaw('COALESCE(tickets.resolved_at, tickets.closed_at) > ?', [$end]));
    }
}
