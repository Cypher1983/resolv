<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Reminders sent before auto-resolve existed never warned the customer that the
     * ticket would be resolved. Clear them so the next run sends the reminder that
     * does, and the auto-resolve wait starts from that one.
     */
    public function up(): void
    {
        DB::table('tickets')
            ->where('status', 'pending')
            ->whereNotNull('customer_reminder_sent_at')
            ->update(['customer_reminder_sent_at' => null]);
    }

    public function down(): void
    {
        // Nothing to undo: the original send times are not needed elsewhere.
    }
};
