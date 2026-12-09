<?php

namespace App\Listeners;

use App\Services\TestingMode;
use Illuminate\Mail\Events\MessageSending;
use Symfony\Component\Mime\Address;

/**
 * In testing mode every outgoing email, whatever sent it, goes to the test
 * recipients instead of its real ones. With no test recipients set the mail
 * is dropped: it never falls back to the real recipients.
 */
class RedirectMailInTestingMode
{
    public function handle(MessageSending $event): ?bool
    {
        if (! TestingMode::enabled()) {
            return null;
        }

        $recipients = TestingMode::recipients();

        if ($recipients === []) {
            return false;
        }

        $message = $event->message;

        $original = array_map(
            fn (Address $address) => $address->getAddress(),
            [...$message->getTo(), ...$message->getCc(), ...$message->getBcc()],
        );

        $message->to(...$recipients);
        $message->getHeaders()->remove('Cc');
        $message->getHeaders()->remove('Bcc');
        $message->subject('[TEST] '.$message->getSubject());
        $message->getHeaders()->addTextHeader('X-Original-To', implode(', ', $original) ?: '(none)');

        return null;
    }
}
