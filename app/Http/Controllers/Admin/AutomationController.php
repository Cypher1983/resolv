<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Automation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AutomationController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Automations/Index', [
            'automations' => Automation::orderBy('created_at', 'desc')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'trigger'     => ['required', 'in:ticket_created,reply_added,status_changed,priority_changed,ticket_unassigned'],
            'conditions'  => ['required', 'array'],
            'actions'     => ['required', 'array'],
        ]);

        Automation::create($validated);

        return back()->with('success', 'Automation rule created.');
    }

    public function update(Request $request, Automation $automation): RedirectResponse
    {
        $validated = $request->validate([
            'name'        => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'trigger'     => ['sometimes', 'in:ticket_created,reply_added,status_changed,priority_changed,ticket_unassigned'],
            'conditions'  => ['sometimes', 'array'],
            'actions'     => ['sometimes', 'array'],
            'is_active'   => ['sometimes', 'boolean'],
        ]);

        $automation->update($validated);

        return back()->with('success', 'Automation updated.');
    }

    public function destroy(Automation $automation): RedirectResponse
    {
        $automation->delete();

        return back()->with('success', 'Automation deleted.');
    }
}
