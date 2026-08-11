<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

class TrackTicketController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Tickets/Track');
    }

    public function lookup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reference_id' => ['required', 'string'],
            'email' => ['required', 'email'],
        ]);

        $ticket = Ticket::where('reference_id', $validated['reference_id'])
            ->where(function ($query) use ($validated) {
                $query->whereRaw('LOWER(guest_email) = ?', [strtolower($validated['email'])])
                    ->orWhereHas('user', fn($q) => $q->whereRaw('LOWER(email) = ?', [strtolower($validated['email'])]));
            })
            ->first();

        if (! $ticket) {
            return back()
                ->withErrors(['email' => 'No ticket found matching that reference and email.'])
                ->withInput();
        }

        $url = URL::temporarySignedRoute('tickets.track.show', now()->addHours(24), ['ticket' => $ticket->id]);

        return redirect($url);
    }
}
