<?php

namespace Tests\Feature\Sla;

use App\Jobs\RecalculateOpenTicketSla;
use App\Models\BusinessHour;
use App\Models\Holiday;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SlaSettingsAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        Bus::fake();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->admin->syncRoles(['admin']);
    }

    private function week(array $overrides = []): array
    {
        return collect(range(0, 6))->map(fn (int $weekday) => array_merge([
            'weekday' => $weekday,
            'is_open' => $weekday >= 1 && $weekday <= 5,
            'opens_at' => '08:00',
            'closes_at' => '16:30',
        ], $overrides[$weekday] ?? []))->all();
    }

    private function saveSettings(array $hours, string $timezone = 'Africa/Johannesburg')
    {
        return $this->actingAs($this->admin)->put(route('admin.sla-settings.update'), [
            'timezone' => $timezone,
            'hours' => $hours,
        ]);
    }

    public function test_admin_sees_hours_timezone_and_holidays(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.sla-settings.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/SlaSettings/Index')
                ->has('hours', 7)
                ->where('timezone', 'Africa/Johannesburg')
                ->has('holidays', 14));
    }

    public function test_agents_cannot_view_or_change_settings(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $agent->syncRoles(['agent']);

        $this->actingAs($agent)->get(route('admin.sla-settings.index'))->assertForbidden();
        $this->actingAs($agent)->put(route('admin.sla-settings.update'), ['timezone' => 'UTC', 'hours' => $this->week()])->assertForbidden();
        $this->actingAs($agent)->post(route('admin.holidays.store'), ['date' => '2027-01-02', 'name' => 'Extra', 'repeats_annually' => false])->assertForbidden();
    }

    public function test_admin_can_change_hours_and_timezone(): void
    {
        $this->saveSettings($this->week([
            6 => ['is_open' => true, 'opens_at' => '09:00', 'closes_at' => '12:00'],
            1 => ['opens_at' => '07:30', 'closes_at' => '24:00'],
        ]), 'UTC')->assertSessionHasNoErrors();

        $saturday = BusinessHour::where('weekday', 6)->first();
        $this->assertTrue($saturday->is_open);
        $this->assertSame('09:00', $saturday->opens_at);
        $this->assertSame('24:00', BusinessHour::where('weekday', 1)->value('closes_at'));
        $this->assertSame('UTC', Setting::get('sla.timezone'));
        Bus::assertDispatchedAfterResponse(RecalculateOpenTicketSla::class);
    }

    public function test_closed_days_drop_their_times(): void
    {
        $this->saveSettings($this->week([3 => ['is_open' => false]]))->assertSessionHasNoErrors();

        $wednesday = BusinessHour::where('weekday', 3)->first();
        $this->assertFalse($wednesday->is_open);
        $this->assertNull($wednesday->opens_at);
    }

    public function test_closing_must_be_after_opening(): void
    {
        $this->saveSettings($this->week([2 => ['opens_at' => '17:00', 'closes_at' => '09:00']]))
            ->assertSessionHasErrors('hours.2.closes_at');

        Bus::assertNotDispatchedAfterResponse(RecalculateOpenTicketSla::class);
    }

    public function test_times_and_timezone_are_validated(): void
    {
        $this->saveSettings($this->week([1 => ['opens_at' => '8am']]), 'Mars/Olympus')
            ->assertSessionHasErrors(['hours.1.opens_at', 'timezone']);
    }

    public function test_all_seven_days_are_required(): void
    {
        $this->saveSettings(array_slice($this->week(), 0, 5))->assertSessionHasErrors('hours');
    }

    public function test_admin_can_add_edit_and_remove_holidays(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.holidays.store'), ['date' => '2027-01-04', 'name' => 'Company shutdown', 'repeats_annually' => false])
            ->assertSessionHasNoErrors();

        $holiday = Holiday::where('name', 'Company shutdown')->sole();

        $this->actingAs($this->admin)
            ->patch(route('admin.holidays.update', $holiday), ['date' => '2027-01-05', 'name' => 'Shutdown day', 'repeats_annually' => true])
            ->assertSessionHasNoErrors();

        $holiday->refresh();
        $this->assertSame('2027-01-05', $holiday->date->toDateString());
        $this->assertTrue($holiday->repeats_annually);

        $this->actingAs($this->admin)->delete(route('admin.holidays.destroy', $holiday))->assertSessionHasNoErrors();

        $this->assertModelMissing($holiday);
        Bus::assertDispatchedAfterResponseTimes(RecalculateOpenTicketSla::class, 3);
    }

    public function test_holidays_need_a_date_and_name(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.holidays.store'), ['date' => 'not a date', 'name' => '', 'repeats_annually' => false])
            ->assertSessionHasErrors(['date', 'name']);
    }
}
