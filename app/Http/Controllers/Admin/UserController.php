<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $users = User::withCount([
            'tickets as customer_tickets_count',
            'assignedTickets as assigned_tickets_count',
        ])
            ->with(['roles:id,name', 'team:id,name,color', 'teams:id,name,color'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->string('search')->value();

                $q->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('role'), fn($q) => $q->role($request->role))
            ->when($request->filled('team'), fn($q) => $q->whereHas('teams', fn($t) => $t->whereKey($request->integer('team'))))
            ->orderBy('created_at', 'desc')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'teams' => Team::orderBy('name')->get(['id', 'name']),
            'filters' => $request->only(['search', 'role', 'team']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'role' => ['required', 'in:admin,agent,customer'],
            'team_id' => ['nullable', 'exists:teams,id'],
            'team_ids' => ['array'],
            'team_ids.*' => ['integer', 'exists:teams,id'],
            'password' => ['required', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'team_id' => $validated['team_id'] ?? null,
            'password' => Hash::make($validated['password']),
        ]);

        $user->teams()->sync($validated['team_ids'] ?? []);

        Role::findOrCreate($validated['role'], 'web');
        $user->syncRoles([$validated['role']]);

        return back()->with('success', 'User created.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'unique:users,email,' . $user->id],
            'role' => ['sometimes', 'in:admin,agent,customer'],
            'team_id' => ['sometimes', 'nullable', 'exists:teams,id'],
            'team_ids' => ['sometimes', 'array'],
            'team_ids.*' => ['integer', 'exists:teams,id'],
            'password' => ['sometimes', 'nullable', Rules\Password::defaults()],
        ]);

        $role = $validated['role'] ?? null;
        unset($validated['role']);

        if (array_key_exists('team_ids', $validated)) {
            $user->teams()->sync($validated['team_ids']);
            unset($validated['team_ids']);
        }

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        if ($role) {
            Role::findOrCreate($role, 'web');
            $user->update(['role' => $role]);
            $user->syncRoles([$role]);
        }

        return back()->with('success', 'User updated.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['error' => 'You cannot delete your own account.']);
        }

        $user->delete();

        return back()->with('success', 'User deleted.');
    }
}
