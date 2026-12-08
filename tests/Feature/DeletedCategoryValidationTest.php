<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DeletedCategoryValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private Category $deleted;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        Notification::fake();

        $this->staff = User::factory()->create(['role' => 'admin']);
        $this->staff->syncRoles(['admin']);

        $this->deleted = Category::create(['name' => 'Retired', 'color' => '#64748B']);
        $this->deleted->delete();
    }

    public function test_the_guest_form_rejects_a_deleted_category(): void
    {
        $this->post(route('guest.tickets.store'), [
            'name' => 'Jane Visitor',
            'email' => 'jane@example.com',
            'subject' => 'Need help',
            'description' => 'Please help.',
            'category_id' => $this->deleted->id,
        ])->assertSessionHasErrors('category_id');

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_the_new_ticket_form_rejects_a_deleted_category(): void
    {
        $this->actingAs($this->staff)
            ->post(route('tickets.store'), [
                'subject' => 'Need help',
                'description' => 'Please help.',
                'category_id' => $this->deleted->id,
            ])->assertSessionHasErrors('category_id');

        $this->assertDatabaseCount('tickets', 0);
    }
}
