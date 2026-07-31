<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    private const LOCKED_ROLE = 'admin';

    public function index(): Response
    {
        $roles = Role::with('permissions')->orderBy('name')->get()->map(fn (Role $role) => [
            'id' => $role->id,
            'name' => $role->name,
            'locked' => $role->name === self::LOCKED_ROLE,
            'permissions' => $role->permissions->pluck('name'),
        ]);

        $permissions = Permission::orderBy('name')->pluck('name');

        $groups = $permissions
            ->filter(fn ($name) => str_contains($name, '.'))
            ->groupBy(fn ($name) => explode('.', $name)[0])
            ->map(fn ($names) => $names->values())
            ->sortKeys()
            ->map(fn ($names, $resource) => [
                'resource' => $resource,
                'permissions' => $names,
            ])
            ->values();

        return Inertia::render('Admin/Roles/Index', [
            'roles' => $roles,
            'groups' => $groups,
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        if ($role->name === self::LOCKED_ROLE) {
            abort(403, 'The admin role cannot be modified.');
        }

        $validated = $request->validate([
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $role->syncPermissions($validated['permissions'] ?? []);

        return back()->with('success', 'Role permissions updated.');
    }
}
