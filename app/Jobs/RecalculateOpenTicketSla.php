<?php

namespace App\Jobs;

use App\Models\Ticket;
use App\Services\BusinessCalendar;
use App\Services\SlaClock;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Recompute SLA due dates for every unresolved ticket, e.g. after business hours,
 * holidays or the business timezone change. Pending tickets without a pause
 * moment (from before the clock existed) start their pause now.
 */
class RecalculateOpenTicketSla implements ShouldQueue
{
    use Queueable;

    public function handle(): int
    {
        $clock = new SlaClock(new BusinessCalendar);
        $count = 0;

        Ticket::with(['prioritySetting', 'customer.prioritySlas'])
            ->whereNotIn('status', ['resolved', 'closed'])
            ->chunkById(200, function ($tickets) use ($clock, &$count) {
                foreach ($tickets as $ticket) {
                    if ($ticket->status === 'pending') {
                        $clock->pause($ticket);
                    }

                    $clock->recalculate($ticket);
                    $ticket->saveQuietly();
                    $count++;
                }
            });

        return $count;
    }
}
