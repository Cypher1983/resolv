<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Snapshot of the SLA outcome taken when a ticket is resolved/closed, so reports
        // can aggregate in SQL and stay stable if business hours change later.
        Schema::table('tickets', function (Blueprint $table) {
            $table->boolean('sla_met')->nullable()->after('sla_paused_minutes')->index();
            $table->unsignedInteger('resolution_business_minutes')->nullable()->after('sla_met');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['sla_met']);
            $table->dropColumn(['sla_met', 'resolution_business_minutes']);
        });
    }
};
