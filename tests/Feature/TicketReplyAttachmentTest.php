<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TicketReplyAttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    private function makeAgent(): User
    {
        Role::findOrCreate('agent', 'web');

        $agent = User::factory()->create(['role' => 'agent']);
        $agent->syncRoles(['agent']);

        return $agent;
    }

    private function makeCustomer(): User
    {
        Role::findOrCreate('customer', 'web');

        $customer = User::factory()->create(['role' => 'customer']);
        $customer->syncRoles(['customer']);

        return $customer;
    }

    private function makeTicket(User $customer, array $overrides = []): Ticket
    {
        return Ticket::create(array_merge([
            'subject'     => 'Test ticket',
            'description' => 'Something is broken',
            'priority'    => 'medium',
            'status'      => 'open',
            'user_id'     => $customer->id,
        ], $overrides));
    }

    public function test_replying_with_multiple_attachments_stores_them_against_the_reply(): void
    {
        Storage::fake('local');

        $agent = $this->makeAgent();
        $customer = $this->makeCustomer();
        $ticket = $this->makeTicket($customer, ['assigned_to' => $agent->id]);

        $this->actingAs($agent)
            ->post(route('tickets.replies.store', $ticket), [
                'body' => 'Please see the attached screenshots.',
                'attachments' => [
                    UploadedFile::fake()->create('screenshot1.png', 100, 'image/png'),
                    UploadedFile::fake()->create('screenshot2.png', 100, 'image/png'),
                ],
            ])
            ->assertRedirect();

        $reply = $ticket->replies()->latest()->firstOrFail();

        $this->assertCount(2, $reply->attachments);
        $this->assertDatabaseCount('ticket_attachments', 2);

        foreach ($reply->attachments as $attachment) {
            $this->assertSame($ticket->id, $attachment->ticket_id);
            Storage::disk('local')->assertExists($attachment->path);
        }
    }

    public function test_reply_attachments_respect_the_five_file_limit(): void
    {
        Storage::fake('local');

        $agent = $this->makeAgent();
        $customer = $this->makeCustomer();
        $ticket = $this->makeTicket($customer, ['assigned_to' => $agent->id]);

        $files = collect(range(1, 6))->map(
            fn($i) => UploadedFile::fake()->create("file{$i}.pdf", 50, 'application/pdf')
        )->all();

        $this->actingAs($agent)
            ->post(route('tickets.replies.store', $ticket), [
                'body' => 'Too many files.',
                'attachments' => $files,
            ])
            ->assertSessionHasErrors('attachments');

        $this->assertDatabaseCount('ticket_attachments', 0);
    }

    public function test_customer_cannot_download_an_attachment_from_an_internal_note(): void
    {
        Storage::fake('local');

        $agent = $this->makeAgent();
        $customer = $this->makeCustomer();
        $ticket = $this->makeTicket($customer, ['assigned_to' => $agent->id]);

        $this->actingAs($agent)
            ->post(route('tickets.replies.store', $ticket), [
                'body' => 'Internal note with a file.',
                'is_internal' => true,
                'attachments' => [
                    UploadedFile::fake()->create('internal.pdf', 50, 'application/pdf'),
                ],
            ])
            ->assertRedirect();

        $reply = $ticket->replies()->latest()->firstOrFail();
        $attachment = $reply->attachments->first();

        $this->actingAs($customer)
            ->get(route('tickets.attachments.download', [$ticket, $attachment]))
            ->assertForbidden();

        $this->actingAs($agent)
            ->get(route('tickets.attachments.download', [$ticket, $attachment]))
            ->assertOk();
    }
}
