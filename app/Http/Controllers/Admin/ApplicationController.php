<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ApplicationController extends Controller
{
    public function index(): Response
    {
        $applications = Application::with(['team:id,name,color'])
            ->withCount('tickets')
            ->orderBy('name')
            ->get();

        return Inertia::render('Admin/Applications/Index', [
            'applications' => $applications,
            'teams' => Team::orderBy('name')->get(['id', 'name', 'color']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:applications'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', 'unique:applications'],
            'color' => ['required', 'regex:/^#([A-Fa-f0-9]{6})$/'],
            'description' => ['nullable', 'string', 'max:500'],
            'url' => ['nullable', 'url', 'max:255'],
            'team_id' => ['nullable', 'exists:teams,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        Application::create($validated);

        return back()->with('success', 'System/Application created.');
    }

    public function update(Request $request, Application $application): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:applications,name,' . $application->id],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', 'unique:applications,slug,' . $application->id],
            'color' => ['required', 'regex:/^#([A-Fa-f0-9]{6})$/'],
            'description' => ['nullable', 'string', 'max:500'],
            'url' => ['nullable', 'url', 'max:255'],
            'team_id' => ['nullable', 'exists:teams,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        $application->update($validated);

        return back()->with('success', 'System/Application updated.');
    }

    public function destroy(Application $application): RedirectResponse
    {
        $application->delete();

        return back()->with('success', 'System/Application deleted.');
    }
}
