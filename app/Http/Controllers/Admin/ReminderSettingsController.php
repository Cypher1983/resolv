<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReminderSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReminderSettingsController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $days = ['required', 'integer', 'between:0,365'];

        $validated = $request->validate([
            'agent_reminder_days' => $days,
            'customer_reminder_days' => $days,
            'escalate_ignored_reminder_days' => $days,
            'escalate_unassigned_hours' => ['required', 'integer', 'between:0,720'],
            'resolve_pending_days' => $days,
            'close_resolved_days' => $days,
        ]);

        ReminderSettings::save($validated);

        return back()->with('success', 'Reminder settings saved.');
    }
}
