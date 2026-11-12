<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    public function index(): Response
    {
        $teams = Team::withCount(['users', 'categories', 'customers'])
            ->with([
                'customers:id,name',
                'users' => fn ($q) => $q->select('users.id', 'users.name', 'users.is_available')->orderBy('users.name'),
                'applications:id,name,team_id',
            ])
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
            'name' => ['required', 'string', 'max:255', 'unique:teams,name,'.$team->id],
            'color' => ['required', 'regex:/^#([A-Fa-f0-9]{6})$/'],
            'description' => ['nullable', 'string', 'max:500'],
            'customer_ids' => ['array'],
            'customer_ids.*' => ['exists:customers,id'],
            'lead_ids' => ['sometimes', 'array'],
            'lead_ids.*' => ['integer', Rule::in($team->users()->pluck('users.id')->all())],
        ], [
            'lead_ids.*.in' => 'Team leads must be members of the team.',
        ]);

        $team->update(collect($validated)->except(['customer_ids', 'lead_ids'])->all());
        $team->customers()->sync($validated['customer_ids'] ?? []);

        if (array_key_exists('lead_ids', $validated)) {
            $team->users()->newPivotQuery()->update(['is_lead' => false]);
            $team->users()->newPivotQuery()->whereIn('user_id', $validated['lead_ids'])->update(['is_lead' => true]);
        }

        return back()->with('success', 'Team updated.');
    }

    public function destroy(Team $team): RedirectResponse
    {
        $team->users()->detach();
        $team->categories()->update(['team_id' => null]);
        $team->delete();

        return back()->with('success', 'Team deleted.');
    }
}
