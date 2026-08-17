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

];
