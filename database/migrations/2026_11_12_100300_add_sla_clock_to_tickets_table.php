<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Resolution SLA in business time; the clock pauses while a ticket awaits the customer.
        Schema::table('tickets', function (Blueprint $table) {
            $table->timestamp('sla_due_at')->nullable()->after('closed_at')->index();
            $table->timestamp('sla_paused_at')->nullable()->after('sla_due_at');
            $table->unsignedInteger('sla_paused_minutes')->default(0)->after('sla_paused_at');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['sla_due_at']);
            $table->dropColumn(['sla_due_at', 'sla_paused_at', 'sla_paused_minutes']);
        });
    }
};
