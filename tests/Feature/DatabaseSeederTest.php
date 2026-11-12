<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_runs_and_places_agents_in_teams(): void
    {
        $this->seed(DatabaseSeeder::class);

        $sarah = User::where('email', 'sarah@resolv.app')->sole();
        $marcus = User::where('email', 'marcus@resolv.app')->sole();

        $this->assertSame(2, $sarah->teams()->count());
        $this->assertSame(1, $marcus->teams()->count());
    }
}
