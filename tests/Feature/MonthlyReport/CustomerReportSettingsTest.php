<?php

namespace Tests\Feature\MonthlyReport;

use App\Models\Customer;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerReportSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->admin->syncRoles(['admin']);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge(['type' => 'company', 'name' => 'Acme', 'is_active' => true], $overrides);
    }

    public function test_new_customers_get_the_report_on_the_first_by_default(): void
    {
        $this->actingAs($this->admin)->post(route('admin.customers.store'), $this->payload())->assertSessionHasNoErrors();

        $customer = Customer::where('name', 'Acme')->sole();
        $this->assertTrue($customer->monthly_report_enabled);
        $this->assertSame(1, $customer->monthly_report_day);
    }

    public function test_admin_can_opt_a_customer_out_and_change_the_day(): void
    {
        $customer = Customer::create($this->payload());

        $this->actingAs($this->admin)
            ->put(route('admin.customers.update', $customer), $this->payload(['monthly_report_enabled' => false, 'monthly_report_day' => 15]))
            ->assertSessionHasNoErrors();

        $customer->refresh();
        $this->assertFalse($customer->monthly_report_enabled);
        $this->assertSame(15, $customer->monthly_report_day);
    }

    public function test_send_day_must_exist_in_every_month(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.customers.store'), $this->payload(['monthly_report_day' => 31]))
            ->assertSessionHasErrors('monthly_report_day');
    }
}
