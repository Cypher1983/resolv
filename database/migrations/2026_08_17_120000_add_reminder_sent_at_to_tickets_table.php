<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->timestamp('agent_reminder_sent_at')->nullable()->after('sla_warning_sent_at');
            $table->timestamp('customer_reminder_sent_at')->nullable()->after('agent_reminder_sent_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn(['agent_reminder_sent_at', 'customer_reminder_sent_at']);
        });
    }
};
