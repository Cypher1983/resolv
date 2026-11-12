<?php

namespace App\Console\Commands;

use App\Jobs\SendMonthlyCustomerReport;
use App\Models\Customer;
use App\Reports\ReportFilters;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('reports:send-monthly')]
#[Description("Queue last month's report for every opted-in customer whose send day has arrived")]
class SendMonthlyCustomerReports extends Command
{
    public function handle(): void
    {
        $today = CarbonImmutable::now(ReportFilters::timezone());
        $period = $today->startOfMonth()->subMonth()->toDateString();

        // Customers whose day has come, who are due a report for last month, and who have
        // no attempt logged for it yet.
        // Catch-up is automatic: a missed run is picked up on the next day.
        $customers = Customer::where('is_active', true)
            ->where('monthly_report_enabled', true)
            ->where('monthly_report_day', '<=', $today->day)
            ->where(fn ($q) => $q->whereNull('monthly_report_from')->orWhereDate('monthly_report_from', '<=', $period))
            ->whereDoesntHave('monthlyReports', fn ($q) => $q->whereDate('period', $period))
            ->pluck('id');

        $customers->each(fn (int $id) => SendMonthlyCustomerReport::dispatch($id, $period));

        $this->info("Queued {$customers->count()} monthly report(s) for {$period}.");
    }
}
