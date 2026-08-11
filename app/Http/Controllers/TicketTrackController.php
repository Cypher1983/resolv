<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

class TicketTrackController extends Controller
{
    public function show(Ticket $ticket): Response
    {
        $ticket->load(['replies' => fn($query) => $query->where('is_internal', false)->orderBy('created_at')]);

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
                ]),
            ],
            'replyUrl' => URL::temporarySignedRoute('tickets.track.replies.store', now()->addHours(24), ['ticket' => $ticket->id]),
            'feedbackUrl' => in_array($ticket->status, ['resolved', 'closed'])
                ? URL::temporarySignedRoute('tickets.feedback.show', now()->addDays(14), ['ticket' => $ticket->id])
                : null,
        ]);
    }
}
