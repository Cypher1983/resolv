<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    private const RESOURCES = ['users', 'teams', 'categories', 'customers', 'priorities', 'applications', 'tickets', 'api-keys'];

    private const ACTIONS = ['view', 'create', 'update', 'delete'];

    private const AGENT_RESOURCES = ['tickets', 'customers', 'categories'];

    private const AGENT_ACTIONS = ['view', 'create', 'update'];

    private const EXTRA_PERMISSIONS = ['roles.view', 'roles.update', 'tickets.link-customer', 'sla-settings.view', 'sla-settings.update', 'reports.view'];

    private const AGENT_EXTRA_PERMISSIONS = ['tickets.link-customer', 'reports.view'];

    public function run(): void
    {
        $permissions = collect(self::RESOURCES)
            ->crossJoin(self::ACTIONS)
            ->map(fn($pair) => "{$pair[0]}.{$pair[1]}")
            ->concat(self::EXTRA_PERMISSIONS);

        $permissions->each(fn($name) => Permission::findOrCreate($name, 'web'));

        // Model events (which normally flush this cache) are muted when called from
        // a seeder using WithoutModelEvents, so clear it before syncing to roles.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $admin = Role::findOrCreate('admin', 'web');
        $admin->syncPermissions($permissions->all());

        $agentPermissions = collect(self::AGENT_RESOURCES)
            ->crossJoin(self::AGENT_ACTIONS)
            ->map(fn($pair) => "{$pair[0]}.{$pair[1]}")
            ->concat(self::AGENT_EXTRA_PERMISSIONS);

        $agent = Role::findOrCreate('agent', 'web');
        $agent->syncPermissions($agentPermissions->all());
    }
}
