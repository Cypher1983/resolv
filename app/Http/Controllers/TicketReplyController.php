<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use App\Notifications\TicketReopened;
use App\Notifications\TicketReplyPosted;
use App\Services\TicketRecipients;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class TicketReplyController extends Controller
{
    private const ATTACHMENT_RULES = [
        'attachments' => ['nullable', 'array', 'max:5'],
        'attachments.*' => ['file', 'mimes:pdf,doc,docx,xls,xlsx,csv,txt,jpg,jpeg,png,webp', 'max:10240'],
    ];

    public function store(Request $request, Ticket $ticket): RedirectResponse
    {
        $user = $request->user();

        // Customers can only reply to their own tickets
        if ($user->isCustomer() && $ticket->user_id !== $user->id) {
            abort(403);
        }

        // Only staff can post internal notes
        $isInternal = $request->boolean('is_internal') && $user->isStaff();

        $request->validate(array_merge([
            'body' => ['required', 'string'],
        ], self::ATTACHMENT_RULES));

        $reply = TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'body' => $request->body,
            'is_internal' => $isInternal,
        ]);

        $this->storeReplyAttachments($request, $ticket, $reply, $user->id);

        $this->notifyReplyRecipients($ticket, $reply, $user);

        // Record first reply time for staff
        if ($user->isStaff() && ! $ticket->first_replied_at) {
            $ticket->update(['first_replied_at' => now()]);
        }

        // Re-open ticket if customer replies and it was resolved/closed
        if ($user->isCustomer() && in_array($ticket->status, ['resolved', 'closed'])) {
            $ticket->update(['status' => 'open', 'resolved_at' => null]);

            $this->notifyTicketReopened($ticket);
        }

        // The customer has answered: the ticket is no longer waiting on them, so the SLA clock resumes.
        if ($user->isCustomer() && $ticket->status === 'pending') {
            $ticket->update(['status' => 'open']);
        }

        // Move to pending when an agent replies to the customer (internal notes don't wait on anyone)
        if ($user->isStaff() && ! $isInternal && $ticket->status === 'open') {
            $ticket->update(['status' => 'pending']);
        }

        if ($user->isStaff()) {
            $ticket->update(['agent_reminder_sent_at' => null, 'escalated_at' => null]);
        }

        if ($user->isCustomer()) {
            $ticket->update(['customer_reminder_sent_at' => null]);
        }

        return back()->with('success', 'Reply added.');
    }

    public function storeGuest(Request $request, Ticket $ticket): RedirectResponse
    {
        $request->validate(array_merge([
            'body' => ['required', 'string'],
        ], self::ATTACHMENT_RULES));

        $reply = TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => null,
            'guest_name' => $ticket->guest_name,
            'guest_email' => $ticket->guest_email,
            'body' => $request->body,
            'is_internal' => false,
        ]);

        $this->storeReplyAttachments($request, $ticket, $reply);

        $this->notifyReplyRecipients($ticket, $reply, null);

        if (in_array($ticket->status, ['resolved', 'closed'])) {
            $ticket->update(['status' => 'open', 'resolved_at' => null]);

            $this->notifyTicketReopened($ticket);
        }

        if ($ticket->status === 'pending') {
            $ticket->update(['status' => 'open']);
        }

        $ticket->update(['customer_reminder_sent_at' => null]);

        return back()->with('success', 'Reply added.');
    }

    private function notifyTicketReopened(Ticket $ticket): void
    {
        if ($ticket->assigned_to) {
            $ticket->assignedAgent?->notify(new TicketReopened($ticket));

            return;
        }

        $admins = User::whereHas('roles', fn ($q) => $q->where('name', 'admin')->where('guard_name', 'web'))->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new TicketReopened($ticket));
        }
    }

    private function notifyReplyRecipients(Ticket $ticket, TicketReply $reply, ?User $author): void
    {
        $notification = new TicketReplyPosted($ticket, $reply);

        if ($reply->is_internal) {
            if ($ticket->assigned_to && (! $author || $ticket->assigned_to !== $author->id)) {
                $ticket->assignedAgent?->notify($notification);
            }

            return;
        }

        if ($author?->isStaff()) {
            $ticket->notifyRequester($notification);

            return;
        }

        if ($ticket->assigned_to && (! $author || $ticket->assigned_to !== $author->id)) {
            $ticket->assignedAgent?->notify($notification);

            return;
        }

        // Nobody owns it yet: tell whoever would pick it up, so the reply isn't missed
        if (! $ticket->assigned_to) {
            Notification::send(TicketRecipients::responders($ticket), $notification);
        }
    }

    private function storeReplyAttachments(Request $request, Ticket $ticket, TicketReply $reply, ?int $uploadedBy = null): void
    {
        foreach ($request->file('attachments', []) as $file) {
            $path = $file->store('ticket-attachments/'.$ticket->id);

            $reply->attachments()->create([
                'ticket_id' => $ticket->id,
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime_type' => $file->getClientMimeType(),
                'size' => $file->getSize(),
                'uploaded_by' => $uploadedBy,
            ]);
        }
    }
}
