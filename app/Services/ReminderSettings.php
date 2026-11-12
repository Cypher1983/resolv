<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Reminder, escalation and auto-close timings. Admin overrides live in the
 * settings table; config/tickets.php supplies the defaults. 0 turns a step off.
 */
class ReminderSettings
{
    /**
     * Setting name => config/settings key.
     */
    public const KEYS = [
        'agent_reminder_days' => 'tickets.reminders.agent_after_days',
        'customer_reminder_days' => 'tickets.reminders.customer_after_days',
        'escalate_ignored_reminder_days' => 'tickets.escalation.ignored_reminder_days',
        'escalate_unassigned_hours' => 'tickets.escalation.unassigned_after_hours',
        'resolve_pending_days' => 'tickets.auto_close.pending_after_days',
        'close_resolved_days' => 'tickets.auto_close.resolved_after_days',
    ];

    public static function get(string $name): int
    {
        $key = self::KEYS[$name] ?? throw new \InvalidArgumentException("Unknown reminder setting [{$name}].");

        return max(0, (int) Setting::get($key, config($key)));
    }

    /**
     * @return array<string, int>
     */
    public static function all(): array
    {
        return array_map(fn (string $name) => self::get($name), array_combine(array_keys(self::KEYS), array_keys(self::KEYS)));
    }

    /**
     * @param  array<string, int>  $values
     */
    public static function save(array $values): void
    {
        foreach (array_intersect_key($values, self::KEYS) as $name => $value) {
            Setting::put(self::KEYS[$name], (int) $value);
        }
    }
}
