<?php

namespace Tests\Feature\Routing;

use App\Models\Application;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Team;
use App\Models\Ticket;
use App\Services\TicketRouter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResolveTeamTest extends TestCase
{
    use RefreshDatabase;

    private Team $appTeam;

    private Team $categoryTeam;

    private Team $customerTeam;

    protected function setUp(): void
    {
        parent::setUp();

        $this->appTeam = Team::create(['name' => 'Application Team', 'color' => '#2563EB']);
        $this->categoryTeam = Team::create(['name' => 'Category Team', 'color' => '#16A34A']);
        $this->customerTeam = Team::create(['name' => 'Customer Team', 'color' => '#DC2626']);
    }

    private function resolve(array $attributes): ?Team
    {
        $ticket = Ticket::create(array_merge([
            'subject' => 'Routing test',
            'description' => 'Which team owns this?',
            'priority' => 'medium',
            'status' => 'open',
        ], $attributes));

        return app(TicketRouter::class)->resolveTeam($ticket);
    }

    private function application(?Team $team): Application
    {
        return Application::create(['name' => 'CRM', 'slug' => 'crm', 'is_active' => true, 'team_id' => $team?->id]);
    }

    private function category(?Team $team): Category
    {
        return Category::create(['name' => 'Bug', 'color' => '#DC2626', 'team_id' => $team?->id]);
    }

    private function customer(Team ...$teams): Customer
    {
        $customer = Customer::create(['type' => 'company', 'name' => 'Acme', 'is_active' => true]);
        $customer->teams()->attach(collect($teams)->pluck('id'));

        return $customer;
    }

    public function test_application_team_takes_precedence(): void
    {
        $team = $this->resolve([
            'application_id' => $this->application($this->appTeam)->id,
            'category_id' => $this->category($this->categoryTeam)->id,
            'customer_id' => $this->customer($this->customerTeam)->id,
        ]);

        $this->assertTrue($team->is($this->appTeam));
    }

    public function test_category_team_is_used_when_the_application_has_no_team(): void
    {
        $team = $this->resolve([
            'application_id' => $this->application(null)->id,
            'category_id' => $this->category($this->categoryTeam)->id,
            'customer_id' => $this->customer($this->customerTeam)->id,
        ]);

        $this->assertTrue($team->is($this->categoryTeam));
    }

    public function test_customer_team_is_the_last_resort(): void
    {
        $team = $this->resolve([
            'category_id' => $this->category(null)->id,
            'customer_id' => $this->customer($this->customerTeam)->id,
        ]);

        $this->assertTrue($team->is($this->customerTeam));
    }

    public function test_the_lowest_id_team_wins_when_a_customer_has_several(): void
    {
        $team = $this->resolve([
            'customer_id' => $this->customer($this->customerTeam, $this->categoryTeam)->id,
        ]);

        $this->assertTrue($team->is($this->categoryTeam));
    }

    public function test_soft_deleted_teams_are_skipped(): void
    {
        $application = $this->application($this->appTeam);
        $category = $this->category($this->categoryTeam);
        $this->appTeam->delete();

        $team = $this->resolve(['application_id' => $application->id, 'category_id' => $category->id]);

        $this->assertTrue($team->is($this->categoryTeam));
    }

    public function test_no_team_is_resolved_without_any_links(): void
    {
        $this->assertNull($this->resolve([]));
    }
}
