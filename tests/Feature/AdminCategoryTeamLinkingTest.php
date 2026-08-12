<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminCategoryTeamLinkingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    public function test_admin_can_create_a_category_linked_to_a_team(): void
    {
        Role::findOrCreate('admin', 'web');

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);
        $admin->syncRoles(['admin']);

        $team = Team::create([
            'name' => 'Billing',
            'color' => '#2563EB',
            'description' => 'Handles billing issues.',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Invoices',
            'description' => 'Invoice and payment support.',
            'color' => '#0EA5E9',
            'team_id' => $team->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('categories', [
            'name' => 'Invoices',
            'team_id' => $team->id,
        ]);
    }

    public function test_deleting_a_team_unlinks_related_categories(): void
    {
        Role::findOrCreate('admin', 'web');

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);
        $admin->syncRoles(['admin']);

        $team = Team::create([
            'name' => 'Technical Support',
            'color' => '#16A34A',
            'description' => 'Handles technical issues.',
        ]);

        $category = Category::create([
            'name' => 'Integrations',
            'description' => 'Third-party integrations.',
            'color' => '#22C55E',
            'team_id' => $team->id,
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.teams.destroy', $team));

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'team_id' => null,
        ]);
    }
}
