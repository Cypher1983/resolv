<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // When the team leads were told, so each escalation is sent once until a staff reply or reassignment.
        Schema::table('tickets', function (Blueprint $table) {
            $table->timestamp('escalated_at')->nullable()->after('customer_reminder_sent_at');
            $table->timestamp('unassigned_escalated_at')->nullable()->after('escalated_at');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn(['escalated_at', 'unassigned_escalated_at']);
        });
    }
};
