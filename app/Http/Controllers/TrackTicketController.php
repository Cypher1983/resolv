<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Notifications\TicketReferenceReminder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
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

        $ticket = Ticket::where('reference_id', $validated['reference_id'])->first();

        if (! $ticket) {
            return back()
                ->withErrors(['reference_id' => "We couldn't find a ticket with that reference. Double-check the reference from your confirmation email."])
                ->withInput();
        }

        $matchesEmail = strtolower((string) $ticket->guest_email) === strtolower($validated['email'])
            || ($ticket->user && strtolower($ticket->user->email) === strtolower($validated['email']));

        if (! $matchesEmail) {
            return back()
                ->withErrors(['email' => 'That email address does not match our records for this ticket reference.'])
                ->withInput();
        }

        return redirect($ticket->guestTrackUrl());
    }

    public function resend(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $tickets = Ticket::whereRaw('LOWER(guest_email) = ?', [strtolower($validated['email'])])
            ->orWhereHas('user', fn ($query) => $query->whereRaw('LOWER(email) = ?', [strtolower($validated['email'])]))
            ->latest()
            ->get();

        if ($tickets->isNotEmpty()) {
            Notification::route('mail', $validated['email'])->notify(new TicketReferenceReminder($tickets));
        }

        return back()->with('success', "If we found any tickets for {$validated['email']}, we've emailed the reference numbers to you.");
    }
}
