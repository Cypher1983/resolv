<?php

namespace Tests\Feature\MonthlyReport;

use App\Models\Customer;
use App\Models\CustomerContact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportRecipientTest extends TestCase
{
    use RefreshDatabase;

    private function customer(?string $email = null): Customer
    {
        return Customer::create(['type' => 'company', 'name' => 'Acme', 'email' => $email, 'is_active' => true]);
    }

    public function test_the_default_contact_receives_the_report(): void
    {
        $customer = $this->customer('info@acme.test');
        CustomerContact::create(['customer_id' => $customer->id, 'name' => 'Other', 'email' => 'other@acme.test', 'is_default' => false]);
        CustomerContact::create(['customer_id' => $customer->id, 'name' => 'Dana Default', 'email' => 'dana@acme.test', 'is_default' => true]);

        $this->assertSame(['email' => 'dana@acme.test', 'name' => 'Dana Default'], $customer->reportRecipient());
    }

    public function test_falls_back_to_the_customer_email(): void
    {
        $customer = $this->customer('info@acme.test');
        CustomerContact::create(['customer_id' => $customer->id, 'name' => 'No Email', 'email' => null, 'is_default' => true]);

        $this->assertSame(['email' => 'info@acme.test', 'name' => 'Acme'], $customer->reportRecipient());
    }

    public function test_no_recipient_without_any_email(): void
    {
        $this->assertNull($this->customer()->reportRecipient());
    }
}
