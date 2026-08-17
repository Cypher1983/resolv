<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TicketFeedbackController extends Controller
{
    public function show(Ticket $ticket): Response
    {
        return Inertia::render('Tickets/Feedback', [
            'ticket' => [
                'reference_id' => $ticket->reference_id,
                'subject' => $ticket->subject,
            ],
            'submitted' => (bool) $ticket->csat_submitted_at,
            'rating' => $ticket->csat_rating,
            'trackUrl' => $ticket->guestTrackUrl(),
        ]);
    }

    public function store(Request $request, Ticket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        if (! $ticket->csat_submitted_at) {
            $ticket->update([
                'csat_rating' => $validated['rating'],
                'csat_comment' => $validated['comment'] ?? null,
                'csat_submitted_at' => now(),
            ]);
        }

        return back();
    }
}
