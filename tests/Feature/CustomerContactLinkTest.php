<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomerContactLinkTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $contactUser;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);

        Role::findOrCreate('admin', 'web');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->admin->syncRoles(['admin']);

        $this->contactUser = User::factory()->create(['email' => 'thandi@acme.example']);

        $this->customer = Customer::create(['type' => 'company', 'name' => 'Acme Inc', 'is_active' => true]);
        $this->customer->contacts()->create([
            'name' => 'Thandi',
            'email' => 'thandi@acme.example',
            'is_default' => true,
            'can_view_all_tickets' => true,
            'user_id' => $this->contactUser->id,
        ]);
    }

    private function save(array $contact): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.customers.update', $this->customer), [
                'type' => 'company',
                'name' => 'Acme Inc',
                'contacts' => [$contact + ['is_default' => true, 'can_view_all_tickets' => true]],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
    }

    public function test_saving_a_customer_keeps_its_contacts_user_links(): void
    {
        $this->save(['name' => 'Thandi M', 'email' => 'Thandi@Acme.example']);

        $contact = $this->customer->contacts()->sole();

        $this->assertSame('Thandi M', $contact->name);
        $this->assertSame($this->contactUser->id, $contact->user_id);
    }

    public function test_changing_a_contacts_email_drops_the_old_users_link(): void
    {
        $this->save(['name' => 'Thandi', 'email' => 'someone.else@acme.example']);

        $this->assertNull($this->customer->contacts()->sole()->user_id);
    }

    public function test_contact_can_still_log_in_after_the_customer_is_saved(): void
    {
        $this->save(['name' => 'Thandi', 'email' => 'thandi@acme.example']);

        auth()->logout();

        $this->post(route('login'), ['email' => 'thandi@acme.example', 'password' => 'password'])
            ->assertRedirect();

        $this->assertAuthenticatedAs($this->contactUser);
        $this->assertSame($this->contactUser->id, $this->customer->contacts()->sole()->user_id);
    }
}
