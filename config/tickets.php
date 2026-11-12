<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Ticket reminder thresholds
    |--------------------------------------------------------------------------
    |
    | Number of days of inactivity before a reminder is sent by
    | App\Console\Commands\SendTicketReminders.
    |
    */

    'reminders' => [
        'agent_after_days' => (int) env('TICKET_AGENT_REMINDER_DAYS', 1),
        'customer_after_days' => (int) env('TICKET_CUSTOMER_REMINDER_DAYS', 1),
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

];
