<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Services\BusinessCalendar;
use App\Services\SlaClock;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tickets:backfill-sla-outcomes')]
#[Description('Record SLA met/missed and business resolution time for finished tickets that have none yet')]
class BackfillSlaOutcomes extends Command
{
    public function handle(): void
    {
        $clock = new SlaClock(new BusinessCalendar);
        $count = 0;

        Ticket::with(['prioritySetting', 'customer.prioritySlas'])
            ->whereIn('status', ['resolved', 'closed'])
            ->whereNull('resolution_business_minutes')
            ->chunkById(200, function ($tickets) use ($clock, &$count) {
                foreach ($tickets as $ticket) {
                    // Tickets finished before the SLA clock existed have no due date yet.
                    // Their time spent waiting on the customer was never tracked, so none is excluded.
                    if (! $ticket->sla_due_at) {
                        $clock->recalculate($ticket);
                    }

                    $clock->recordOutcome($ticket, $ticket->resolved_at ?? $ticket->closed_at ?? $ticket->updated_at);
                    $ticket->saveQuietly();
                    $count++;
                }
            });

        $this->info("Recorded SLA outcome for {$count} ticket(s).");
    }
}
