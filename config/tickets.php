<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Ticket reminder thresholds
    |--------------------------------------------------------------------------
    |
    | Defaults for the reminder, escalation and auto-close timings. Admins can
    | override them on the SLA settings page (see App\Services\ReminderSettings).
    | A value of 0 turns that step off.
    |
    */

    'reminders' => [
        'agent_after_days' => (int) env('TICKET_AGENT_REMINDER_DAYS', 1),
        'customer_after_days' => (int) env('TICKET_CUSTOMER_REMINDER_DAYS', 1),
    ],

    'escalation' => [
        // Days after the agent reminder with still no staff reply.
        'ignored_reminder_days' => (int) env('TICKET_ESCALATE_IGNORED_REMINDER_DAYS', 1),
        // Business hours a ticket may stay unassigned.
        'unassigned_after_hours' => (int) env('TICKET_ESCALATE_UNASSIGNED_HOURS', 4),
    ],

    'auto_close' => [
        // Days after the customer reminder before a pending ticket is resolved.
        'pending_after_days' => (int) env('TICKET_RESOLVE_PENDING_DAYS', 7),
        // Days after resolving before a ticket is closed.
        'resolved_after_days' => (int) env('TICKET_CLOSE_RESOLVED_DAYS', 7),
    ],

    /*
    |--------------------------------------------------------------------------
    | Automatic assignment
    |--------------------------------------------------------------------------
    |
    | New tickets are routed to a team (application team, then category team,
    | then the customer's linked team) and assigned to the available member
    | with the fewest tickets in the "open_statuses" below. Members who support
    | the ticket's application are preferred.
    |
    */

    'auto_assign' => [
        'enabled' => (bool) env('TICKET_AUTO_ASSIGN', true),
        'eligible_roles' => ['agent', 'admin'],
        'open_statuses' => ['open', 'pending'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Ticket API
    |--------------------------------------------------------------------------
    |
    | External websites create tickets through POST /api/v1/tickets using an
    | application API key. Requests are rate limited per key and client IP.
    |
    */

    'api' => [
        'rate_limit_per_minute' => (int) env('TICKET_API_RATE_LIMIT', 30),
        // Integration keys (e.g. WatchTowerX) reading and writing across systems.
        'integration_rate_limit_per_minute' => (int) env('TICKET_INTEGRATION_API_RATE_LIMIT', 120),
    ],

];
