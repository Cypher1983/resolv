<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    private const RESOURCES = ['users', 'teams', 'categories', 'customers', 'priorities', 'applications', 'tickets'];

    private const ACTIONS = ['view', 'create', 'update', 'delete'];

    private const AGENT_RESOURCES = ['tickets', 'customers', 'categories'];

    private const AGENT_ACTIONS = ['view', 'create', 'update'];

    private const EXTRA_PERMISSIONS = ['roles.view', 'roles.update'];

    public function run(): void
    {
        $permissions = collect(self::RESOURCES)
            ->crossJoin(self::ACTIONS)
            ->map(fn($pair) => "{$pair[0]}.{$pair[1]}")
            ->concat(self::EXTRA_PERMISSIONS);

        $permissions->each(fn($name) => Permission::findOrCreate($name, 'web'));

        $admin = Role::findOrCreate('admin', 'web');
        $admin->syncPermissions($permissions->all());

        $agentPermissions = collect(self::AGENT_RESOURCES)
            ->crossJoin(self::AGENT_ACTIONS)
            ->map(fn($pair) => "{$pair[0]}.{$pair[1]}");

        $agent = Role::findOrCreate('agent', 'web');
        $agent->syncPermissions($agentPermissions->all());
    }
}
