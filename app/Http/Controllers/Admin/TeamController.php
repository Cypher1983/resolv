<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    public function index(): Response
    {
        $teams = Team::withCount(['users', 'categories', 'customers'])
            ->with('customers:id,name')
            ->orderBy('name')
            ->get();

        return Inertia::render('Admin/Teams/Index', [
            'teams' => $teams,
            'customers' => Customer::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:teams'],
            'color' => ['required', 'regex:/^#([A-Fa-f0-9]{6})$/'],
            'description' => ['nullable', 'string', 'max:500'],
            'customer_ids' => ['array'],
            'customer_ids.*' => ['exists:customers,id'],
        ]);

        $team = Team::create(collect($validated)->except('customer_ids')->all());
        $team->customers()->sync($validated['customer_ids'] ?? []);

        return back()->with('success', 'Team created.');
    }

    public function update(Request $request, Team $team): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:teams,name,' . $team->id],
            'color' => ['required', 'regex:/^#([A-Fa-f0-9]{6})$/'],
            'description' => ['nullable', 'string', 'max:500'],
            'customer_ids' => ['array'],
            'customer_ids.*' => ['exists:customers,id'],
        ]);

        $team->update(collect($validated)->except('customer_ids')->all());
        $team->customers()->sync($validated['customer_ids'] ?? []);

        return back()->with('success', 'Team updated.');
    }

    public function destroy(Team $team): RedirectResponse
    {
        $team->users()->detach();
        User::where('team_id', $team->id)->update(['team_id' => null]);
        $team->categories()->update(['team_id' => null]);
        $team->delete();

        return back()->with('success', 'Team deleted.');
    }
}
