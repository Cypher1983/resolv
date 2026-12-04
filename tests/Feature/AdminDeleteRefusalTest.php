<?php

namespace Tests\Feature;

use App\Models\Priority;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminDeleteRefusalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);

        Role::findOrCreate('admin', 'web');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->admin->syncRoles(['admin']);
    }

    public function test_deleting_a_priority_in_use_shows_why_it_was_refused(): void
    {
        $priority = Priority::where('slug', 'high')->firstOrFail();
        Ticket::create(['subject' => 'In use', 'description' => 'Uses high', 'priority' => 'high', 'status' => 'open']);

        $this->actingAs($this->admin)
            ->delete(route('admin.priorities.destroy', $priority))
            ->assertRedirect()
            ->assertSessionHas('error', 'Cannot delete a priority that is in use by tickets.');

        $this->assertNotSoftDeleted($priority);
    }

    public function test_deleting_your_own_account_shows_why_it_was_refused(): void
    {
        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->admin))
            ->assertRedirect()
            ->assertSessionHas('error', 'You cannot delete your own account.');

        $this->assertNotSoftDeleted($this->admin);
    }
}
