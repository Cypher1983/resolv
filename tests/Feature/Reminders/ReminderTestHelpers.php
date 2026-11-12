<?php

namespace Tests\Feature\Reminders;

use App\Models\BusinessHour;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Spatie\Permission\Models\Role;

trait ReminderTestHelpers
{
    /**
     * Fix the time on a Monday and run the SLA clock 24/7 unless a test needs business hours.
     */
    protected function setUpReminderClock(string $now = '2026-11-16 12:00'): void
    {
        BusinessHour::query()->update(['is_open' => true, 'opens_at' => '00:00', 'closes_at' => '24:00']);
        $this->travelTo(CarbonImmutable::parse($now, 'Africa/Johannesburg'));
    }

    protected function userWithRole(string $role, array $attributes = []): User
    {
        Role::findOrCreate($role, 'web');

        $user = User::factory()->create(array_merge(['role' => $role], $attributes));
        $user->syncRoles([$role]);

        return $user;
    }

    /**
     * @param  array<int, User>  $members
     * @param  array<int, User>  $leads
     */
    protected function teamWith(array $members = [], array $leads = []): Team
    {
        $team = Team::create(['name' => 'Team '.uniqid(), 'color' => '#2563EB']);

        foreach ($members as $member) {
            $team->users()->attach($member->id, ['is_lead' => false]);
        }

        foreach ($leads as $lead) {
            $team->users()->attach($lead->id, ['is_lead' => true]);
        }

        return $team;
    }

    /**
     * Create a ticket, then force its state (e.g. created_at in the past) without observers.
     */
    protected function ticket(array $attributes = []): Ticket
    {
        $ticket = Ticket::create([
            'subject' => $attributes['subject'] ?? 'Printer on fire',
            'description' => 'Please help',
            'priority' => $attributes['priority'] ?? 'medium',
            'status' => 'open',
            'guest_name' => 'Guest',
            'guest_email' => 'guest@example.com',
        ]);

        $ticket->forceFill(collect($attributes)->except(['subject', 'priority'])->all())->saveQuietly();

        return $ticket->fresh();
    }

    protected function daysAgo(int|float $days): CarbonImmutable
    {
        return CarbonImmutable::now()->subMinutes((int) round($days * 1440));
    }
}
