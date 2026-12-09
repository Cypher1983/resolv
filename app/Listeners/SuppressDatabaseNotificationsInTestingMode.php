<?php

namespace App\Listeners;

use App\Services\TestingMode;
use Illuminate\Notifications\Events\NotificationSending;

/**
 * In testing mode in-app (bell) notifications are not stored, so real staff
 * are not alerted. Mail is handled by RedirectMailInTestingMode.
 */
class SuppressDatabaseNotificationsInTestingMode
{
    public function handle(NotificationSending $event): ?bool
    {
        if ($event->channel === 'database' && TestingMode::enabled()) {
            return false;
        }

        return null;
    }
}
