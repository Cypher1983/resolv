<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Priority;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
}
