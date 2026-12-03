<?php

namespace App\Services\ConsulteazeImport;

use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Source admins and agents become staff users; every agent joins one Support team.
 * Users without a role (e.g. spam sign-ups) are skipped.
 */
class StaffImporter implements ImportStep
{
    private const ROLES = ['Admin' => 'admin', 'Agent' => 'agent'];

    public function run(ImportContext $context): int
    {
        $team = Team::create([
            'name' => 'Support',
            'color' => '#2563EB',
            'description' => 'Imported from Consulteaze Support',
        ]);
        $context->teamId = $team->id;

        $sourceRoles = $context->source->table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->pluck('roles.name', 'model_has_roles.model_id');

        $count = 0;

        foreach ($context->source->table('users')->orderBy('id')->get() as $source) {
            $role = self::ROLES[$sourceRoles[$source->id] ?? ''] ?? null;

            if (! $role) {
                $context->warn("Skipped source user {$source->email}: no admin or agent role.");

                continue;
            }

            $email = Str::lower(trim($source->email));
            $user = User::where('email', $email)->first() ?? User::find($this->insert($source, $email, $role, $context));

            $user->syncRoles([$role]);

            if ($role === 'agent') {
                $user->teams()->syncWithoutDetaching([$team->id]);
            }

            $context->users[$source->id] = $user->id;
            $count++;
        }

        return $count;
    }

    /**
     * Inserted directly so the source bcrypt hash is kept as-is and existing passwords keep working.
     */
    private function insert(object $source, string $email, string $role, ImportContext $context): int
    {
        return DB::table('users')->insertGetId([
            'name' => trim($source->name),
            'email' => $email,
            'password' => $source->password ?: Hash::make(Str::random(40)),
            'role' => $role,
            // A disabled source login stays out of automatic assignment.
            'is_available' => (bool) $source->is_enable_login,
            'email_verified_at' => $source->email_verified_at ?? $source->created_at ?? $context->now,
            'created_at' => $source->created_at ?? $context->now,
            'updated_at' => $source->updated_at ?? $context->now,
        ]);
    }
}
