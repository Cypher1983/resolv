<?php

namespace App\Reports;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class MonthlyReportPdf
{
    public function __construct(private readonly MonthlyCustomerReport $report) {}

    public function output(): string
    {
        return Pdf::loadView('reports.monthly-customer', $this->report->data())
            ->setPaper('a4')
            // Embed only the glyphs used; the full DejaVu font made each PDF ~0.9 MB.
            ->setOption('isFontSubsettingEnabled', true)
            ->output();
    }

    public function filename(): string
    {
        return Str::slug($this->report->customer->name).'-support-report-'.$this->report->period()->format('Y-m').'.pdf';
    }
}
