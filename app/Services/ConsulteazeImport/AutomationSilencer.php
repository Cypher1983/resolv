<?php

namespace App\Services\ConsulteazeImport;

use App\Models\Ticket;
use App\Services\ReminderSettings;
use App\Services\SlaClock;
use Carbon\CarbonImmutable;

/**
 * Imported tickets are mostly long past every reminder, SLA and escalation deadline, so the
 * scheduled commands would email customers and staff about all of them on their next run.
 * Marks each automation that is already due as done, closes stale resolved tickets the way
 * auto-close would but without its email, and leaves later deadlines to run as normal.
 */
class AutomationSilencer implements ImportStep
{
    private const SLA_WARNING_SHARE = 0.8;

    public function run(ImportContext $context): int
    {
        $settings = ReminderSettings::all();
        $clock = new SlaClock;
        $now = $context->now;
        $silenced = 0;

        Ticket::whereKey(array_values($context->tickets))->chunkById(200, function ($tickets) use ($settings, $clock, $now, &$silenced) {
            foreach ($tickets as $ticket) {
                $this->closeStaleResolved($ticket, $settings['close_resolved_days'], $now);

                if (! in_array($ticket->status, ['resolved', 'closed'], true)) {
                    $this->markSlaNotified($ticket, $clock, $now);
                    $this->markRemindersSent($ticket, $settings, $now);
                }

                if ($ticket->isDirty()) {
                    $ticket->timestamps = false;
                    $ticket->save();
                    $silenced++;
                }
            }
        });

        return $silenced;
    }

    private function closeStaleResolved(Ticket $ticket, int $days, CarbonImmutable $now): void
    {
        if ($days && $ticket->status === 'resolved' && $ticket->resolved_at?->lte($now->subDays($days))) {
            $ticket->forceFill(['status' => 'closed', 'closed_at' => $ticket->resolved_at]);
        }
    }

    private function markSlaNotified(Ticket $ticket, SlaClock $clock, CarbonImmutable $now): void
    {
        if ($ticket->sla_due_at?->lte($now)) {
            $ticket->forceFill(['sla_breached_at' => $now, 'sla_warning_sent_at' => $now]);
        } elseif ($clock->thresholdAt($ticket, self::SLA_WARNING_SHARE)?->lte($now)) {
            $ticket->forceFill(['sla_warning_sent_at' => $now]);
        }
    }

    /**
     * @param  array<string, int>  $settings
     */
    private function markRemindersSent(Ticket $ticket, array $settings, CarbonImmutable $now): void
    {
        $isDue = fn (int $amount, string $unit) => $amount && $ticket->created_at->lte($now->sub($unit, $amount));

        if ($ticket->status === 'open' && $isDue($settings['agent_reminder_days'], 'days')) {
            // Escalation follows an ignored reminder; treat that as done too.
            $ticket->forceFill(['agent_reminder_sent_at' => $now, 'escalated_at' => $now]);
        }

        if ($ticket->status === 'pending' && $isDue($settings['customer_reminder_days'], 'days')) {
            $ticket->forceFill(['customer_reminder_sent_at' => $now]);
        }

        if (! $ticket->assigned_to && $isDue($settings['escalate_unassigned_hours'], 'hours')) {
            $ticket->forceFill(['unassigned_escalated_at' => $now]);
        }
    }
}
