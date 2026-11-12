<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Monthly SLA report emailed to the customer's default contact on the chosen day.
        Schema::table('customers', function (Blueprint $table) {
            $table->boolean('monthly_report_enabled')->default(true)->after('is_active');
            $table->unsignedTinyInteger('monthly_report_day')->default(1)->after('monthly_report_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['monthly_report_enabled', 'monthly_report_day']);
        });
    }
};
