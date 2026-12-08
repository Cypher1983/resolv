<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ticket;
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

    public function test_editing_a_ticket_rejects_a_deleted_category(): void
    {
        $ticket = $this->ticket();

        $this->actingAs($this->staff)
            ->patch(route('tickets.update', $ticket), ['category_id' => $this->deleted->id])
            ->assertSessionHasErrors('category_id');

        $this->assertNull($ticket->fresh()->category_id);
    }

    public function test_editing_a_ticket_keeps_its_own_deleted_category(): void
    {
        $ticket = $this->ticket(['category_id' => $this->deleted->id]);

        $this->actingAs($this->staff)
            ->patch(route('tickets.update', $ticket), ['category_id' => $this->deleted->id, 'subject' => 'Renamed'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Renamed', $ticket->fresh()->subject);
        $this->assertSame($this->deleted->id, $ticket->fresh()->category_id);
    }

    public function test_editing_a_ticket_can_move_it_off_a_deleted_category(): void
    {
        $active = Category::create(['name' => 'Billing', 'color' => '#16A34A']);
        $ticket = $this->ticket(['category_id' => $this->deleted->id]);

        $this->actingAs($this->staff)
            ->patch(route('tickets.update', $ticket), ['category_id' => $active->id])
            ->assertSessionHasNoErrors();

        $this->assertSame($active->id, $ticket->fresh()->category_id);
    }

    private function ticket(array $attributes = []): Ticket
    {
        return Ticket::create(array_merge([
            'subject' => 'Need help',
            'description' => 'Please help.',
            'priority' => 'medium',
            'status' => 'open',
        ], $attributes));
    }
}
