<?php

namespace Tests\Feature\MonthlyReport;

use App\Models\Customer;
use App\Reports\MonthlyCustomerReport;
use App\Reports\MonthlyReportPdf;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Reports\ReportTestHelpers;
use Tests\TestCase;

class MonthlyReportPdfTest extends TestCase
{
    use RefreshDatabase, ReportTestHelpers;

    public function test_renders_a_pdf_with_a_descriptive_filename(): void
    {
        $customer = Customer::create(['type' => 'company', 'name' => 'Acme & Sons', 'is_active' => true]);
        $this->finished('2026-10-10 10:00', true, 90, ['customer_id' => $customer->id, 'subject' => 'Printer fixed']);

        $pdf = new MonthlyReportPdf(new MonthlyCustomerReport($customer, CarbonImmutable::parse('2026-10-15')));

        $this->assertStringStartsWith('%PDF-', $pdf->output());
        $this->assertSame('acme-sons-support-report-2026-10.pdf', $pdf->filename());
    }

    public function test_the_template_shows_the_months_figures(): void
    {
        $customer = Customer::create(['type' => 'company', 'name' => 'Acme', 'is_active' => true]);
        $this->finished('2026-10-10 10:00', false, 600, ['customer_id' => $customer->id, 'subject' => 'VPN slow']);

        $html = view('reports.monthly-customer', (new MonthlyCustomerReport($customer, CarbonImmutable::parse('2026-10-15')))->data())->render();

        $this->assertStringContainsString('Support report · October 2026', $html);
        $this->assertStringContainsString('VPN slow', $html);
        $this->assertStringContainsString('Missed', $html);
        $this->assertStringContainsString('0%', $html);
    }
}
