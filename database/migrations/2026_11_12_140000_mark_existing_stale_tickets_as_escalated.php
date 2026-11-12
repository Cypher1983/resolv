<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Escalation went live after these tickets went stale, so the first scheduler run
     * would email team leads about the whole backlog. Treat them as already escalated;
     * a staff reply or reassignment clears the flag and escalation resumes as normal.
     */
    public function up(): void
    {
        $now = now();

        DB::table('tickets')
            ->where('status', 'open')
            ->whereNotNull('agent_reminder_sent_at')
            ->whereNull('escalated_at')
            ->update(['escalated_at' => $now]);

        DB::table('tickets')
            ->whereNotIn('status', ['resolved', 'closed'])
            ->whereNull('assigned_to')
            ->whereNull('unassigned_escalated_at')
            ->update(['unassigned_escalated_at' => $now]);
    }

    public function down(): void
    {
        // Nothing to undo: the flags only suppress a one-off backlog of emails.
    }
};
