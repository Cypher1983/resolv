<?php

namespace Tests\Feature\Reports;

use App\Models\Ticket;
use Carbon\CarbonImmutable;

trait ReportTestHelpers
{
    /**
     * Create a ticket and force report-relevant fields, bypassing the SLA observer.
     */
    protected function reportTicket(array $attributes = []): Ticket
    {
        $ticket = Ticket::create([
            'subject' => $attributes['subject'] ?? 'Report ticket',
            'description' => 'For reporting',
            'priority' => $attributes['priority'] ?? 'medium',
            'status' => 'open',
        ]);

        $ticket->forceFill(collect($attributes)->except(['subject', 'priority'])->all())->saveQuietly();

        return $ticket->fresh();
    }

    protected function finished(string $at, bool $met, int $minutes, array $attributes = []): Ticket
    {
        return $this->reportTicket(array_merge([
            'status' => 'resolved',
            'created_at' => CarbonImmutable::parse($at)->subDay(),
            'resolved_at' => CarbonImmutable::parse($at),
            'sla_met' => $met,
            'resolution_business_minutes' => $minutes,
        ], $attributes));
    }

    protected function utcDay(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date, 'UTC');
    }
}
