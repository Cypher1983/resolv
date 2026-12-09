<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAutoResolved;
use App\Notifications\TicketClosed;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Resolv does not read incoming email, so system emails must not invite replies.
 */
class NoReplyMailTest extends TestCase
{
    use RefreshDatabase;

    private const FOOTER = 'Replies to this email are not monitored';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    private function makeTicket(): Ticket
    {
        return Ticket::create([
            'subject' => 'Test ticket',
            'description' => 'Something is broken',
            'priority' => 'medium',
            'status' => 'closed',
            'user_id' => User::factory()->create(['role' => 'customer'])->id,
        ]);
    }

    public function test_closed_and_auto_resolved_emails_send_people_to_the_ticket_to_reopen_it(): void
    {
        $ticket = $this->makeTicket();
        $customer = $ticket->user;

        foreach ([new TicketClosed($ticket), new TicketAutoResolved($ticket, 7)] as $notification) {
            $lines = implode(' ', array_merge(
                $notification->toMail($customer)->introLines,
                $notification->toMail($customer)->outroLines,
            ));

            $this->assertStringContainsString('add a reply there', $lines, $notification::class);
            $this->assertStringNotContainsString('please reply to reopen', $lines, $notification::class);
            $this->assertStringNotContainsString('Just reply', $lines, $notification::class);
        }
    }

    public function test_notification_emails_carry_the_do_not_reply_footer(): void
    {
        $ticket = $this->makeTicket();

        $html = (string) (new TicketClosed($ticket))->toMail($ticket->user)->render();

        $this->assertStringContainsString(self::FOOTER, $html);
    }

    public function test_the_configured_reply_to_address_is_added_to_sent_emails(): void
    {
        $replyTo = $this->sendClosedEmailWithReplyTo('support@example.com');

        $this->assertCount(1, $replyTo);
        $this->assertSame('support@example.com', $replyTo[0]->getAddress());
    }

    public function test_no_reply_to_header_is_added_when_the_address_is_empty(): void
    {
        $this->assertSame([], $this->sendClosedEmailWithReplyTo(null));
    }

    /**
     * @return array<int, \Symfony\Component\Mime\Address>
     */
    private function sendClosedEmailWithReplyTo(?string $address): array
    {
        config([
            'mail.default' => 'array',
            'mail.reply_to' => ['address' => $address, 'name' => 'Support'],
        ]);
        app('mail.manager')->forgetMailers();

        Notification::route('mail', 'guest@example.com')->notifyNow(new TicketClosed($this->makeTicket()));

        $messages = app('mail.manager')->mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);

        return $messages->first()->getOriginalMessage()->getReplyTo();
    }
}
