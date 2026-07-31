<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use App\Notifications\TicketReplyPosted;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TicketReplyController extends Controller
{
    public function store(Request $request, Ticket $ticket): RedirectResponse
    {
        $user = $request->user();

        // Customers can only reply to their own tickets
        if ($user->isCustomer() && $ticket->user_id !== $user->id) {
            abort(403);
        }

        // Only staff can post internal notes
        $isInternal = $request->boolean('is_internal') && $user->isStaff();

        $request->validate([
            'body' => ['required', 'string'],
        ]);

        $reply = TicketReply::create([
            'ticket_id'   => $ticket->id,
            'user_id'     => $user->id,
            'body'        => $request->body,
            'is_internal' => $isInternal,
        ]);

        $this->notifyReplyRecipients($ticket, $reply, $user);

        // Record first reply time for staff
        if ($user->isStaff() && ! $ticket->first_replied_at) {
            $ticket->update(['first_replied_at' => now()]);
        }

        // Re-open ticket if customer replies and it was resolved/closed
        if ($user->isCustomer() && in_array($ticket->status, ['resolved', 'closed'])) {
            $ticket->update(['status' => 'open', 'resolved_at' => null]);
        }

        // Move to pending when agent replies to open ticket
        if ($user->isStaff() && $ticket->status === 'open') {
            $ticket->update(['status' => 'pending']);
        }

        return back()->with('success', 'Reply added.');
    }

    private function notifyReplyRecipients(Ticket $ticket, TicketReply $reply, User $author): void
    {
        $notification = new TicketReplyPosted($ticket, $reply);

        if ($reply->is_internal) {
            if ($ticket->assigned_to && $ticket->assigned_to !== $author->id) {
                $ticket->assignedAgent?->notify($notification);
            }

            return;
        }

        if ($author->isStaff()) {
            $ticket->notifyRequester($notification);

            return;
        }

        if ($ticket->assigned_to && $ticket->assigned_to !== $author->id) {
            $ticket->assignedAgent?->notify($notification);
        }
    }
}
