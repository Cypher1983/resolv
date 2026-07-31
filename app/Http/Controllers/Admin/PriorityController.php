<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Priority;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PriorityController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Priorities/Index', [
            'priorities' => Priority::orderBy('position')->get([
                'id',
                'name',
                'slug',
                'color',
                'description',
                'time_to_resolve',
                'position',
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:priorities,name'],
            'color' => ['required', 'regex:/^#([A-Fa-f0-9]{6})$/'],
            'description' => ['nullable', 'string', 'max:500'],
            'time_to_resolve' => ['required', 'integer', 'min:1', 'max:8760'],
        ]);

        Priority::create([
            ...$validated,
            'slug' => Str::slug($validated['name']),
            'position' => Priority::max('position') + 1,
        ]);

        return back()->with('success', 'Priority created.');
    }

    public function update(Request $request, Priority $priority): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:priorities,name,' . $priority->id],
            'color' => ['required', 'regex:/^#([A-Fa-f0-9]{6})$/'],
            'description' => ['nullable', 'string', 'max:500'],
            'time_to_resolve' => ['required', 'integer', 'min:1', 'max:8760'],
        ]);

        $priority->update($validated);

        return back()->with('success', 'Priority SLA updated.');
    }

    public function destroy(Priority $priority): RedirectResponse
    {
        if (Ticket::where('priority', $priority->slug)->exists()) {
            return back()->withErrors(['error' => 'Cannot delete a priority that is in use by tickets.']);
        }

        $priority->delete();

        return back()->with('success', 'Priority deleted.');
    }
}
