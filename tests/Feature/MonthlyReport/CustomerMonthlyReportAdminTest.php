<?php

namespace Tests\Feature\MonthlyReport;

use App\Jobs\SendMonthlyCustomerReport;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\MonthlyReport;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomerMonthlyReportAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->travelTo(CarbonImmutable::parse('2026-11-20 10:00', 'Africa/Johannesburg'));

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->admin->syncRoles(['admin']);

        $this->customer = Customer::create(['type' => 'company', 'name' => 'Acme', 'is_active' => true]);
        CustomerContact::create(['customer_id' => $this->customer->id, 'name' => 'Dana', 'email' => 'dana@acme.test', 'is_default' => true]);
    }

    public function test_admin_can_preview_last_months_pdf(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.customers.monthly-report.preview', $this->customer));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('acme-support-report-2026-10.pdf', $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_admin_can_preview_a_chosen_month(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.customers.monthly-report.preview', [$this->customer, 'month' => '2026-08']));

        $this->assertStringContainsString('2026-08.pdf', $response->headers->get('Content-Disposition'));
    }

    public function test_future_months_and_bad_formats_are_rejected(): void
    {
        $this->actingAs($this->admin)->get(route('admin.customers.monthly-report.preview', [$this->customer, 'month' => '2027-01']))->assertStatus(422);
        $this->actingAs($this->admin)->get(route('admin.customers.monthly-report.preview', [$this->customer, 'month' => 'October']))->assertSessionHasErrors('month');
    }

    public function test_send_now_queues_the_report_and_records_who_sent_it(): void
    {
        Queue::fake();

        $this->actingAs($this->admin)
            ->post(route('admin.customers.monthly-report.send', $this->customer), ['month' => '2026-10'])
            ->assertSessionHas('success');

        Queue::assertPushed(SendMonthlyCustomerReport::class, fn ($job) => $job->customerId === $this->customer->id
            && $job->period === '2026-10-01'
            && $job->sentBy === $this->admin->id);
    }

    public function test_send_now_explains_a_missing_recipient(): void
    {
        Queue::fake();
        $noEmail = Customer::create(['type' => 'company', 'name' => 'Ghost', 'is_active' => true]);

        $this->actingAs($this->admin)
            ->post(route('admin.customers.monthly-report.send', $noEmail))
            ->assertSessionHas('error');

        Queue::assertNothingPushed();
    }

    public function test_agents_who_manage_customers_can_preview_and_send(): void
    {
        Queue::fake();
        $agent = User::factory()->create(['role' => 'agent']);
        $agent->syncRoles(['agent']);

        $this->actingAs($agent)->get(route('admin.customers.monthly-report.preview', $this->customer))->assertOk();
        $this->actingAs($agent)->post(route('admin.customers.monthly-report.send', $this->customer))->assertSessionHas('success');
    }

    public function test_customers_cannot_preview_or_send(): void
    {
        Role::findOrCreate('customer', 'web');
        $user = User::factory()->create(['role' => 'customer']);
        $user->syncRoles(['customer']);

        $this->actingAs($user)->get(route('admin.customers.monthly-report.preview', $this->customer))->assertForbidden();
        $this->actingAs($user)->post(route('admin.customers.monthly-report.send', $this->customer))->assertForbidden();
    }

    public function test_customers_list_includes_recent_send_history(): void
    {
        MonthlyReport::create(['customer_id' => $this->customer->id, 'period' => '2026-10-01', 'recipient_email' => 'dana@acme.test', 'sent_at' => now(), 'sent_by' => $this->admin->id]);

        $this->actingAs($this->admin)
            ->get(route('admin.customers.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('customers.0.monthly_reports.0.recipient_email', 'dana@acme.test')
                ->where('customers.0.monthly_reports.0.sender.name', $this->admin->name)
                ->where('customers.0.monthly_report_enabled', true));
    }
}
