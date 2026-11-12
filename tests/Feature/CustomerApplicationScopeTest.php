<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomerApplicationScopeTest extends TestCase
{
    use RefreshDatabase;

    private Application $crm;

    private Application $billing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        Role::findOrCreate('customer', 'web');

        $this->crm = Application::create(['name' => 'CRM', 'slug' => 'crm', 'is_active' => true]);
        $this->billing = Application::create(['name' => 'Billing', 'slug' => 'billing', 'is_active' => true]);
    }

    private function customerUser(?Application ...$linked): User
    {
        $user = User::factory()->create(['role' => 'customer']);
        $user->syncRoles(['customer']);

        $customer = Customer::create(['type' => 'company', 'name' => 'Acme', 'is_active' => true]);
        $customer->applications()->attach(collect($linked)->filter()->pluck('id'));
        CustomerContact::create(['customer_id' => $customer->id, 'user_id' => $user->id, 'name' => $user->name, 'email' => $user->email]);

        return $user;
    }

    private function createPageApplications(User $user): array
    {
        $names = [];

        $this->actingAs($user)->get(route('tickets.create'))->assertInertia(function (Assert $page) use (&$names) {
            $names = collect($page->toArray()['props']['applications'])->pluck('name')->all();
        });

        return $names;
    }

    public function test_customer_only_sees_their_companys_applications(): void
    {
        $this->assertSame(['CRM'], $this->createPageApplications($this->customerUser($this->crm)));
    }

    public function test_customer_without_linked_applications_sees_all_active_ones(): void
    {
        Application::create(['name' => 'Retired', 'slug' => 'retired', 'is_active' => false]);

        $this->assertSame(['Billing', 'CRM'], $this->createPageApplications($this->customerUser()));
    }

    public function test_staff_see_all_active_applications(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $agent->syncRoles(['agent']);

        $this->assertSame(['Billing', 'CRM'], $this->createPageApplications($agent));
    }

    public function test_customer_cannot_submit_against_another_companys_application(): void
    {
        $this->actingAs($this->customerUser($this->crm))
            ->post(route('tickets.store'), [
                'subject' => 'Billing problem',
                'description' => 'Not my system',
                'application_id' => $this->billing->id,
            ])
            ->assertSessionHasErrors('application_id');
    }

    public function test_customer_can_submit_against_their_own_application(): void
    {
        $this->actingAs($this->customerUser($this->crm))
            ->post(route('tickets.store'), [
                'subject' => 'CRM problem',
                'description' => 'My system',
                'application_id' => $this->crm->id,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tickets', ['subject' => 'CRM problem', 'application_id' => $this->crm->id]);
    }
}
