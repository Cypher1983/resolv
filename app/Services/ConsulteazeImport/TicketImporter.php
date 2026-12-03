<?php

namespace App\Services\ConsulteazeImport;

use App\Models\Ticket;
use App\Services\SlaClock;
use Illuminate\Support\Str;

/**
 * Source tickets with their original dates, mapped status and priority, and an SLA due date
 * (plus outcome for finished tickets) worked out as if they had been raised here.
 */
class TicketImporter implements ImportStep
{
    private const STATUSES = [
        'New Ticket' => 'open',
        'In Progress' => 'open',
        'On Hold' => 'pending',
        'Resolved' => 'resolved',
        'Closed' => 'closed',
    ];

    /** The description column is TEXT; leave room for multibyte characters. */
    private const MAX_DESCRIPTION_BYTES = 65000;

    public function run(ImportContext $context): int
    {
        $clock = new SlaClock;

        foreach ($context->source->table('tickets')->orderBy('id')->get() as $source) {
            $requester = $context->requesters[Str::lower(trim($source->email))];
            $status = $this->status($source, $context);

            $ticket = new Ticket;
            $ticket->forceFill([
                'subject' => Str::limit(trim($source->subject), 250),
                'description' => mb_strcut(HtmlToText::convert($source->description) ?: '(No description)', 0, self::MAX_DESCRIPTION_BYTES),
                'status' => $status,
                'priority' => $context->priorities[$source->priority] ?? 'medium',
                'category_id' => $context->categories[$source->category] ?? null,
                'team_id' => $context->teamId,
                'user_id' => $requester['user_id'],
                'customer_id' => $requester['customer_id'],
                'guest_name' => $requester['user_id'] ? null : $requester['name'],
                'guest_email' => $requester['user_id'] ? null : $requester['email'],
                'resolved_at' => $this->resolvedAt($source, $status),
                'closed_at' => $status === 'closed' ? $source->updated_at : null,
                'created_at' => $source->created_at ?? $context->now,
                'updated_at' => $source->updated_at ?? $source->created_at ?? $context->now,
            ]);

            $clock->start($ticket);

            if (in_array($status, ['resolved', 'closed'], true)) {
                $clock->recordOutcome($ticket, $ticket->resolved_at ?? $ticket->closed_at);
            }

            // Off only now: with timestamps off, created_at is no longer cast for the SLA clock.
            $ticket->timestamps = false;
            $ticket->save();
            $ticket->forceFill(['reference_id' => 'TKT-'.str_pad($ticket->id, 5, '0', STR_PAD_LEFT)])->save();

            $context->tickets[$source->id] = $ticket->id;
            $context->ticketRequesters[$source->id] = $requester;
        }

        return count($context->tickets);
    }

    private function status(object $source, ImportContext $context): string
    {
        if (! isset(self::STATUSES[$source->status])) {
            $context->warn("Ticket {$source->ticket_id} has unknown status \"{$source->status}\"; imported as open.");
        }

        return self::STATUSES[$source->status] ?? 'open';
    }

    private function resolvedAt(object $source, string $status): ?string
    {
        return match ($status) {
            'resolved' => $source->reslove_at ?? $source->updated_at,
            'closed' => $source->reslove_at,
            default => null,
        };
    }
}
