<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketAttachment;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

class TicketTrackController extends Controller
{
    public function show(Ticket $ticket): Response
    {
        $ticket->load([
            'replies' => fn($query) => $query->where('is_internal', false)->orderBy('created_at'),
            'replies.attachments' => fn($query) => $query->orderBy('id'),
            // Files on internal notes are for staff only
            'attachments' => fn($query) => $query->where(fn($query) => $query
                ->whereNull('ticket_reply_id')
                ->orWhereHas('reply', fn($query) => $query->where('is_internal', false)))
                ->orderBy('id'),
        ]);

        return Inertia::render('Tickets/TrackShow', [
            'ticket' => [
                'reference_id' => $ticket->reference_id,
                'subject' => $ticket->subject,
                'description' => $ticket->description,
                'status' => $ticket->status,
                'created_at' => $ticket->created_at,
                'csat_rating' => $ticket->csat_rating,
                'csat_comment' => $ticket->csat_comment,
                'csat_submitted_at' => $ticket->csat_submitted_at,
                'replies' => $ticket->replies->map(fn($reply) => [
                    'id' => $reply->id,
                    'author_name' => $reply->author_name,
                    'is_staff' => (bool) $reply->user_id,
                    'body' => $reply->body,
                    'created_at' => $reply->created_at,
                    'attachments' => $reply->attachments->map(fn($attachment) => [
                        'id' => $attachment->id,
                        'original_name' => $attachment->original_name,
                        'size' => $attachment->size,
                        'download_url' => URL::temporarySignedRoute(
                            'tickets.track.attachments.download',
                            now()->addDays(90),
                            ['ticket' => $ticket->id, 'attachment' => $attachment->id],
                        ),
                    ]),
                ]),
                'attachments' => $ticket->attachments->map(fn($attachment) => [
                    'id' => $attachment->id,
                    'original_name' => $attachment->original_name,
                    'size' => $attachment->size,
                    'download_url' => URL::temporarySignedRoute(
                        'tickets.track.attachments.download',
                        now()->addHours(24),
                        ['ticket' => $ticket->id, 'attachment' => $attachment->id],
                    ),
                ]),
            ],
            'replyUrl' => URL::temporarySignedRoute('tickets.track.replies.store', now()->addDays(90), ['ticket' => $ticket->id]),
            'feedbackUrl' => in_array($ticket->status, ['resolved', 'closed'])
                ? URL::temporarySignedRoute('tickets.feedback.show', now()->addDays(14), ['ticket' => $ticket->id])
                : null,
        ]);
    }

    public function downloadAttachment(Ticket $ticket, TicketAttachment $attachment)
    {
        abort_unless($attachment->ticket_id === $ticket->id, 404);
        abort_if($attachment->reply?->is_internal, 404);
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }
}
