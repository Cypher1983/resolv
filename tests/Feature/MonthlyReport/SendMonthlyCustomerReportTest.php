<?php

namespace Tests\Feature\MonthlyReport;

use App\Jobs\SendMonthlyCustomerReport;
use App\Mail\MonthlyCustomerReportMail;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\MonthlyReport;
use App\Models\User;
use App\Reports\MonthlyCustomerReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SendMonthlyCustomerReportTest extends TestCase
{
    use RefreshDatabase;

    private function customer(?string $contactEmail = 'dana@acme.test'): Customer
    {
        $customer = Customer::create(['type' => 'company', 'name' => 'Acme', 'is_active' => true]);

        if ($contactEmail) {
            CustomerContact::create(['customer_id' => $customer->id, 'name' => 'Dana', 'email' => $contactEmail, 'is_default' => true]);
        }

        return $customer;
    }

    public function test_report_is_emailed_to_the_default_contact_with_the_pdf(): void
    {
        Mail::fake();
        $customer = $this->customer();

        (new SendMonthlyCustomerReport($customer->id, '2026-10-01'))->handle();

        Mail::assertSent(MonthlyCustomerReportMail::class, function (MonthlyCustomerReportMail $mail) {
            $mail->assertHasSubject('Your support report for October 2026');
            $attachment = $mail->attachments()[0];
            $this->assertSame('acme-support-report-2026-10.pdf', $attachment->as);
            $this->assertSame('application/pdf', $attachment->mime);

            return $mail->hasTo('dana@acme.test');
        });

        $log = MonthlyReport::sole();
        $this->assertSame('2026-10-01', $log->period->toDateString());
        $this->assertSame('dana@acme.test', $log->recipient_email);
        $this->assertNotNull($log->sent_at);
        $this->assertNull($log->failed_at);
    }

    public function test_email_lists_the_months_figures(): void
    {
        $customer = $this->customer();

        $html = (new MonthlyCustomerReportMail(new MonthlyCustomerReport($customer, now()->setDate(2026, 10, 15)), 'Dana'))->render();

        $this->assertStringContainsString('Hi Dana', $html);
        $this->assertStringContainsString('SLA compliance', $html);
        $this->assertStringContainsString('No SLA results', $html);
    }

    public function test_missing_recipient_is_logged_as_a_failure(): void
    {
        Mail::fake();
        $customer = $this->customer(null);

        (new SendMonthlyCustomerReport($customer->id, '2026-10-01'))->handle();

        Mail::assertNothingSent();
        $log = MonthlyReport::sole();
        $this->assertNotNull($log->failed_at);
        $this->assertStringContainsString('No default contact', $log->error);
    }

    public function test_mail_errors_are_logged_instead_of_thrown(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP refused'));
        $customer = $this->customer();

        (new SendMonthlyCustomerReport($customer->id, '2026-10-01'))->handle();

        $log = MonthlyReport::sole();
        $this->assertNull($log->sent_at);
        $this->assertSame('SMTP refused', $log->error);
    }

    public function test_the_admin_who_triggered_a_send_is_recorded(): void
    {
        Mail::fake();
        $admin = User::factory()->create();
        $customer = $this->customer();

        (new SendMonthlyCustomerReport($customer->id, '2026-10-01', $admin->id))->handle();

        $this->assertSame($admin->id, MonthlyReport::sole()->sent_by);
    }
}
