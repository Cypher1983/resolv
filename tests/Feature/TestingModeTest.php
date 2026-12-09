<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TestingMode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Message;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class TestingModeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return Collection<int, Email>
     */
    private function sentEmails(): Collection
    {
        return app('mailer')->getSymfonyTransport()->messages()
            ->map(fn ($sent) => $sent->getOriginalMessage());
    }

    private function sendRaw(): void
    {
        Mail::raw('Hello', function (Message $message) {
            $message->to('customer@example.com')
                ->cc('manager@example.com')
                ->bcc('audit@example.com')
                ->subject('Ticket update');
        });
    }

    private function addresses(array $addresses): array
    {
        return array_map(fn (Address $address) => $address->getAddress(), $addresses);
    }

    public function test_mail_goes_to_real_recipients_when_testing_mode_is_off(): void
    {
        TestingMode::save(false, ['tester@example.com']);

        $this->sendRaw();

        $email = $this->sentEmails()->sole();
        $this->assertSame(['customer@example.com'], $this->addresses($email->getTo()));
        $this->assertSame('Ticket update', $email->getSubject());
    }

    public function test_mail_is_redirected_to_test_recipients_when_testing_mode_is_on(): void
    {
        TestingMode::save(true, ['tester@example.com', 'qa@example.com']);

        $this->sendRaw();

        $email = $this->sentEmails()->sole();
        $this->assertSame(['tester@example.com', 'qa@example.com'], $this->addresses($email->getTo()));
        $this->assertSame([], $email->getCc());
        $this->assertSame([], $email->getBcc());
        $this->assertSame('[TEST] Ticket update', $email->getSubject());
        $this->assertSame(
            'customer@example.com, manager@example.com, audit@example.com',
            $email->getHeaders()->get('X-Original-To')->getBodyAsString(),
        );
    }

    public function test_mail_is_dropped_when_testing_mode_has_no_recipients(): void
    {
        TestingMode::save(true, []);

        $this->sendRaw();

        $this->assertCount(0, $this->sentEmails());
    }

    public function test_in_app_notifications_are_suppressed_and_mail_redirected_in_testing_mode(): void
    {
        TestingMode::save(true, ['tester@example.com']);
        $user = User::factory()->create(['email' => 'agent@example.com']);

        $user->notifyNow(new class extends Notification
        {
            public function via(object $notifiable): array
            {
                return ['mail', 'database'];
            }

            public function toMail(object $notifiable): MailMessage
            {
                return (new MailMessage)->subject('Assigned')->line('A ticket was assigned to you.');
            }

            public function toArray(object $notifiable): array
            {
                return ['message' => 'A ticket was assigned to you.'];
            }
        });

        $this->assertSame(0, $user->notifications()->count());
        $this->assertSame(['tester@example.com'], $this->addresses($this->sentEmails()->sole()->getTo()));
    }

    public function test_in_app_notifications_are_stored_when_testing_mode_is_off(): void
    {
        $user = User::factory()->create();

        $user->notifyNow(new class extends Notification
        {
            public function via(object $notifiable): array
            {
                return ['database'];
            }

            public function toArray(object $notifiable): array
            {
                return ['message' => 'Hello'];
            }
        });

        $this->assertSame(1, $user->notifications()->count());
    }

    public function test_save_normalises_recipients(): void
    {
        TestingMode::save(true, [' Tester@Example.com ', 'tester@example.com', '', 'qa@example.com']);

        $this->assertTrue(TestingMode::enabled());
        $this->assertSame(['tester@example.com', 'qa@example.com'], TestingMode::recipients());
    }
}
