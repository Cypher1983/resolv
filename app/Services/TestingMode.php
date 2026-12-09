<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Testing mode: while it is on, outgoing mail goes only to the test
 * recipients and in-app notifications are not stored, so no real user or
 * customer is contacted. Admins switch it on the Testing page.
 */
class TestingMode
{
    public const ENABLED_KEY = 'testing.enabled';

    public const RECIPIENTS_KEY = 'testing.recipients';

    public static function enabled(): bool
    {
        return (bool) Setting::get(self::ENABLED_KEY, false);
    }

    /**
     * @return list<string>
     */
    public static function recipients(): array
    {
        $stored = json_decode((string) Setting::get(self::RECIPIENTS_KEY, '[]'), true);

        return is_array($stored) ? array_values(array_filter($stored, 'is_string')) : [];
    }

    /**
     * @param  list<string>  $recipients
     */
    public static function save(bool $enabled, array $recipients): void
    {
        $recipients = array_values(array_unique(array_map(
            fn (string $email) => strtolower(trim($email)),
            array_filter($recipients, fn ($email) => is_string($email) && trim($email) !== ''),
        )));

        Setting::put(self::RECIPIENTS_KEY, json_encode($recipients));
        Setting::put(self::ENABLED_KEY, $enabled ? '1' : '0');
    }
}
