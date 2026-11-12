<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendMonthlyCustomerReport;
use App\Models\Customer;
use App\Reports\MonthlyCustomerReport;
use App\Reports\MonthlyReportPdf;
use App\Reports\ReportFilters;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CustomerMonthlyReportController extends Controller
{
    /**
     * Open the PDF for a month in the browser, exactly as the customer would receive it.
     */
    public function preview(Request $request, Customer $customer): Response
    {
        $pdf = new MonthlyReportPdf(new MonthlyCustomerReport($customer, $this->month($request)));

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$pdf->filename().'"',
        ]);
    }

    /**
     * Email a month's report now (first send or resend), regardless of the schedule.
     */
    public function send(Request $request, Customer $customer): RedirectResponse
    {
        $month = $this->month($request);

        if (! $customer->reportRecipient()) {
            return back()->with('error', "{$customer->name} has no default contact or email address to send the report to.");
        }

        SendMonthlyCustomerReport::dispatch($customer->id, $month->toDateString(), $request->user()->id);

        return back()->with('success', "The {$month->format('F Y')} report for {$customer->name} is being sent.");
    }

    /**
     * The requested month (YYYY-MM), defaulting to last month; future months are rejected.
     */
    private function month(Request $request): CarbonImmutable
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);

        $thisMonth = CarbonImmutable::now(ReportFilters::timezone())->startOfMonth();
        $month = $request->filled('month')
            ? CarbonImmutable::createFromFormat('Y-m-d', $request->string('month')->value().'-01', ReportFilters::timezone())->startOfDay()
            : $thisMonth->subMonth();

        abort_if($month->greaterThan($thisMonth), 422, 'Reports are only available for past and current months.');

        return $month;
    }
}
