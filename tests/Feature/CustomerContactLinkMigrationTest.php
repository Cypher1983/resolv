<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerContactLinkMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_releases_user_links_held_by_deleted_contacts_only(): void
    {
        $customer = Customer::create(['type' => 'company', 'name' => 'Acme Inc', 'is_active' => true]);

        $deleted = $customer->contacts()->create(['name' => 'Old', 'email' => 'old@acme.example', 'user_id' => User::factory()->create()->id]);
        $deleted->delete();
        $live = $customer->contacts()->create(['name' => 'Live', 'email' => 'live@acme.example', 'user_id' => User::factory()->create()->id]);

        $migration = require database_path('migrations/2026_12_04_000000_clear_user_links_on_deleted_customer_contacts.php');
        $migration->up();

        $this->assertNull($deleted->fresh()->user_id);
        $this->assertNotNull($live->fresh()->user_id);
    }
}
