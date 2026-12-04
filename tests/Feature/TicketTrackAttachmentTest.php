<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TicketTrackAttachmentTest extends TestCase
{
    use RefreshDatabase;

    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->ticket = Ticket::create([
            'subject' => 'Printer offline',
            'description' => 'The office printer is offline.',
            'priority' => 'medium',
            'status' => 'open',
            'guest_name' => 'Guest',
            'guest_email' => 'guest@example.com',
        ]);
    }

    private function attach(string $name, ?TicketReply $reply = null): TicketAttachment
    {
        Storage::disk('local')->put("attachments/{$name}", 'contents');

        return TicketAttachment::create([
            'ticket_id' => $this->ticket->id,
            'ticket_reply_id' => $reply?->id,
            'original_name' => $name,
            'path' => "attachments/{$name}",
            'mime_type' => 'text/plain',
            'size' => 8,
        ]);
    }

    private function reply(bool $internal): TicketReply
    {
        return TicketReply::create([
            'ticket_id' => $this->ticket->id,
            'user_id' => User::factory()->create()->id,
            'body' => $internal ? 'Internal note' : 'Public reply',
            'is_internal' => $internal,
        ]);
    }

    private function downloadUrl(TicketAttachment $attachment): string
    {
        return URL::temporarySignedRoute('tickets.track.attachments.download', now()->addHour(), [
            'ticket' => $this->ticket->id,
            'attachment' => $attachment->id,
        ]);
    }

    public function test_tracking_page_lists_ticket_and_public_reply_attachments_but_not_internal_ones(): void
    {
        $this->attach('original.txt');
        $this->attach('public.txt', $this->reply(internal: false));
        $this->attach('internal.txt', $this->reply(internal: true));

        $url = URL::temporarySignedRoute('tickets.track.show', now()->addHour(), ['ticket' => $this->ticket->id]);

        $this->get($url)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tickets/TrackShow')
                ->has('ticket.attachments', 2)
                ->where('ticket.attachments.0.original_name', 'original.txt')
                ->where('ticket.attachments.1.original_name', 'public.txt'));
    }

    public function test_guest_can_download_a_public_attachment(): void
    {
        $attachment = $this->attach('public.txt', $this->reply(internal: false));

        $this->get($this->downloadUrl($attachment))->assertOk();
    }

    public function test_guest_cannot_download_an_internal_note_attachment(): void
    {
        $attachment = $this->attach('internal.txt', $this->reply(internal: true));

        $this->get($this->downloadUrl($attachment))->assertNotFound();
    }
}
