<?php

use App\Models\Ticket;
use App\Services\ReminderSettings;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Auto-close would close every ticket resolved before it went live on its first run,
     * emailing each customer. Close that backlog here without emails; the activity log
     * still records why each ticket changed.
     */
    public function up(): void
    {
        $days = ReminderSettings::get('close_resolved_days');

        if (! $days) {
            return;
        }

        Ticket::where('status', 'resolved')
            ->whereNotNull('resolved_at')
            ->where('resolved_at', '<=', now()->subDays($days))
            ->each(fn (Ticket $ticket) => $ticket->updateAutomatically(
                ['status' => 'closed', 'closed_at' => $ticket->closed_at ?? now()],
                "Resolved more than {$days} day(s) before automatic closing went live; closed without emailing the customer.",
            ));
    }

    public function down(): void
    {
        // Not reversed: reopening these tickets would be its own change.
    }
};
