<?php

namespace Tests\Feature\Sla;

use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReplySlaFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        Notification::fake();
        Role::findOrCreate('customer', 'web');

        $this->agent = User::factory()->create(['role' => 'agent']);
        $this->agent->syncRoles(['agent']);
        $this->customer = User::factory()->create(['role' => 'customer']);
        $this->customer->syncRoles(['customer']);
    }

    private function ticket(array $attributes = []): Ticket
    {
        return Ticket::create(array_merge([
            'subject' => 'Reply flow',
            'description' => 'Back and forth',
            'priority' => 'high',
            'status' => 'open',
            'user_id' => $this->customer->id,
        ], $attributes));
    }

    public function test_a_staff_reply_pauses_the_sla_clock(): void
    {
        $ticket = $this->ticket();

        $this->actingAs($this->agent)->post(route('tickets.replies.store', $ticket), ['body' => 'Can you send a screenshot?']);

        $ticket->refresh();
        $this->assertSame('pending', $ticket->status);
        $this->assertNotNull($ticket->sla_paused_at);
    }

    public function test_an_internal_note_does_not_pause_the_sla_clock(): void
    {
        $ticket = $this->ticket();

        $this->actingAs($this->agent)->post(route('tickets.replies.store', $ticket), ['body' => 'Checking logs', 'is_internal' => true]);

        $ticket->refresh();
        $this->assertSame('open', $ticket->status);
        $this->assertNull($ticket->sla_paused_at);
    }

    public function test_a_customer_reply_resumes_the_sla_clock(): void
    {
        $ticket = $this->ticket(['status' => 'pending']);

        $this->actingAs($this->customer)->post(route('tickets.replies.store', $ticket), ['body' => 'Screenshot attached']);

        $ticket->refresh();
        $this->assertSame('open', $ticket->status);
        $this->assertNull($ticket->sla_paused_at);
    }

    public function test_a_guest_reply_resumes_the_sla_clock(): void
    {
        $ticket = $this->ticket(['status' => 'pending', 'user_id' => null, 'guest_name' => 'Jane', 'guest_email' => 'jane@example.com']);

        $this->post(URL::signedRoute('tickets.track.replies.store', ['ticket' => $ticket->id]), ['body' => 'Here you go']);

        $ticket->refresh();
        $this->assertSame('open', $ticket->status);
        $this->assertNull($ticket->sla_paused_at);
    }
}
