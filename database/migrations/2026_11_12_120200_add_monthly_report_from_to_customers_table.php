<?php

use App\Reports\ReportFilters;
use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // First month a customer is reported on automatically, so turning the feature on
        // does not email existing customers a report for the month before it went live.
        Schema::table('customers', function (Blueprint $table) {
            $table->date('monthly_report_from')->nullable()->after('monthly_report_day');
        });

        $timezone = rescue(fn () => ReportFilters::timezone(), 'Africa/Johannesburg', false);

        DB::table('customers')->update([
            'monthly_report_from' => CarbonImmutable::now($timezone)->startOfMonth()->toDateString(),
        ]);
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('monthly_report_from');
        });
    }
};
