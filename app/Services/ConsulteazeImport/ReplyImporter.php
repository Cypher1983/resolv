<?php

namespace App\Services\ConsulteazeImport;

use App\Models\Ticket;
use App\Models\TicketReply;

/**
 * Source conversations as replies. "user" replies come from the ticket's requester, numeric
 * senders are staff. The source never recorded an assignee, so each ticket is assigned to the
 * last staff member who replied and its first response time comes from the first staff reply.
 */
class ReplyImporter implements ImportStep
{
    public function run(ImportContext $context): int
    {
        $orphans = 0;
        $firstStaffReplyAt = [];
        $lastStaffUserId = [];

        $conversions = $context->source->table('conversions')->orderBy('created_at')->orderBy('id')->get();

        foreach ($conversions as $source) {
            $ticketId = $context->tickets[$source->ticket_id] ?? null;

            if (! $ticketId) {
                $orphans++;

                continue;
            }

            $fromRequester = $source->sender === 'user';
            $requester = $context->ticketRequesters[$source->ticket_id];
            $userId = $fromRequester ? $requester['user_id'] : ($context->users[(int) $source->sender] ?? null);

            $reply = new TicketReply;
            $reply->timestamps = false;
            $reply->forceFill([
                'ticket_id' => $ticketId,
                'user_id' => $userId,
                // A guest requester, or staff deleted from the source before the import.
                'guest_name' => $userId ? null : ($fromRequester ? $requester['name'] : 'Former agent'),
                'guest_email' => $userId || ! $fromRequester ? null : $requester['email'],
                'body' => HtmlToText::convert($source->description) ?: '(No text)',
                'is_internal' => false,
                'created_at' => $source->created_at ?? $context->now,
                'updated_at' => $source->updated_at ?? $source->created_at ?? $context->now,
            ])->save();

            $context->replies[$source->id] = ['id' => $reply->id, 'user_id' => $userId];

            if (! $fromRequester) {
                $firstStaffReplyAt[$ticketId] ??= $reply->created_at;

                if ($userId) {
                    $lastStaffUserId[$ticketId] = $userId;
                }
            }
        }

        foreach ($firstStaffReplyAt as $ticketId => $repliedAt) {
            $ticket = Ticket::find($ticketId);
            $ticket->timestamps = false;
            $ticket->forceFill([
                'first_replied_at' => $repliedAt,
                'assigned_to' => $lastStaffUserId[$ticketId] ?? null,
            ])->save();
        }

        if ($orphans) {
            $context->warn("Skipped {$orphans} source repl(ies) whose ticket no longer exists.");
        }

        return count($context->replies);
    }
}
