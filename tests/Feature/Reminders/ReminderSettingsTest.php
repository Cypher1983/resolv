<?php

namespace Tests\Feature\Reminders;

use App\Models\Setting;
use App\Notifications\TicketAgentReminder;
use App\Services\ReminderSettings;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReminderSettingsTest extends TestCase
{
    use RefreshDatabase, ReminderTestHelpers;

    private const VALUES = [
        'agent_reminder_days' => 2,
        'customer_reminder_days' => 3,
        'escalate_ignored_reminder_days' => 1,
        'escalate_unassigned_hours' => 6,
        'resolve_pending_days' => 10,
        'close_resolved_days' => 0,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->setUpReminderClock();
    }

    public function test_defaults_come_from_config(): void
    {
        $this->assertSame([
            'agent_reminder_days' => 1,
            'customer_reminder_days' => 1,
            'escalate_ignored_reminder_days' => 1,
            'escalate_unassigned_hours' => 4,
            'resolve_pending_days' => 7,
            'close_resolved_days' => 7,
        ], ReminderSettings::all());
    }

    public function test_admin_sees_the_settings_on_the_sla_settings_page(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->get(route('admin.sla-settings.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('reminders.agent_reminder_days', 1)
                ->where('reminders.escalate_unassigned_hours', 4));
    }

    public function test_admin_can_save_the_settings(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->put(route('admin.reminder-settings.update'), self::VALUES)
            ->assertSessionHasNoErrors();

        $this->assertSame(self::VALUES, ReminderSettings::all());
        $this->assertSame('6', Setting::get('tickets.escalation.unassigned_after_hours'));
    }

    public function test_values_must_be_whole_numbers_of_zero_or_more(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->put(route('admin.reminder-settings.update'), array_merge(self::VALUES, [
                'agent_reminder_days' => -1,
                'escalate_unassigned_hours' => 'soon',
            ]))
            ->assertSessionHasErrors(['agent_reminder_days', 'escalate_unassigned_hours']);
    }

    public function test_agents_cannot_change_the_settings(): void
    {
        $this->actingAs($this->userWithRole('agent'))
            ->put(route('admin.reminder-settings.update'), self::VALUES)
            ->assertForbidden();
    }

    public function test_the_reminder_command_uses_the_saved_threshold(): void
    {
        Notification::fake();
        $agent = $this->userWithRole('agent');
        $this->ticket(['assigned_to' => $agent->id, 'created_at' => $this->daysAgo(3)]);

        ReminderSettings::save(['agent_reminder_days' => 5]);
        $this->artisan('tickets:send-reminders')->assertSuccessful();
        Notification::assertNothingSent();

        ReminderSettings::save(['agent_reminder_days' => 2]);
        $this->artisan('tickets:send-reminders')->assertSuccessful();
        Notification::assertSentTo($agent, TicketAgentReminder::class);
    }

    public function test_a_threshold_of_zero_turns_the_reminder_off(): void
    {
        Notification::fake();
        $agent = $this->userWithRole('agent');
        $this->ticket(['assigned_to' => $agent->id, 'created_at' => $this->daysAgo(3)]);
        $this->ticket(['status' => 'pending', 'created_at' => $this->daysAgo(3)]);

        ReminderSettings::save(['agent_reminder_days' => 0, 'customer_reminder_days' => 0]);
        $this->artisan('tickets:send-reminders')->assertSuccessful();

        Notification::assertNothingSent();
    }
}
