<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TicketPriorityChoiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        Role::findOrCreate('customer', 'web');
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['role' => $role]);
        $user->syncRoles([$role]);

        return $user;
    }

    public function test_customers_are_not_offered_a_priority_on_new_ticket(): void
    {
        $this->actingAs($this->userWithRole('customer'))
            ->get(route('tickets.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tickets/Create')
                ->where('canChoosePriority', false));
    }

    public function test_staff_are_offered_a_priority_on_new_ticket(): void
    {
        foreach (['agent', 'admin'] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get(route('tickets.create'))
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Tickets/Create')
                    ->where('canChoosePriority', true));
        }
    }
}
