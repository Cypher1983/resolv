<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\RecalculateOpenTicketSla;
use App\Models\BusinessHour;
use App\Models\Holiday;
use App\Models\Setting;
use App\Services\ReminderSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SlaSettingsController extends Controller
{
    private const TIME = 'regex:/^(([01]\d|2[0-3]):[0-5]\d|24:00)$/';

    public function index(): Response
    {
        return Inertia::render('Admin/SlaSettings/Index', [
            'hours' => BusinessHour::orderBy('weekday')->get(['weekday', 'is_open', 'opens_at', 'closes_at']),
            'timezone' => Setting::get('sla.timezone', config('app.timezone')),
            'timezones' => \DateTimeZone::listIdentifiers(),
            'holidays' => Holiday::orderBy('date')->get(['id', 'date', 'name', 'repeats_annually']),
            'reminders' => ReminderSettings::all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'timezone' => ['required', 'timezone:all'],
            'hours' => ['required', 'array', 'size:7'],
            'hours.*.weekday' => ['required', 'integer', 'between:0,6', 'distinct'],
            'hours.*.is_open' => ['required', 'boolean'],
            'hours.*.opens_at' => ['nullable', 'required_if_accepted:hours.*.is_open', self::TIME],
            'hours.*.closes_at' => ['nullable', 'required_if_accepted:hours.*.is_open', self::TIME],
        ]);

        foreach ($validated['hours'] as $index => $day) {
            if ($day['is_open'] && $day['closes_at'] <= $day['opens_at']) {
                return back()->withErrors(["hours.{$index}.closes_at" => 'Closing time must be after opening time.']);
            }
        }

        foreach ($validated['hours'] as $day) {
            BusinessHour::updateOrCreate(['weekday' => $day['weekday']], [
                'is_open' => $day['is_open'],
                'opens_at' => $day['is_open'] ? $day['opens_at'] : null,
                'closes_at' => $day['is_open'] ? $day['closes_at'] : null,
            ]);
        }

        Setting::put('sla.timezone', $validated['timezone']);

        RecalculateOpenTicketSla::dispatchAfterResponse();

        return back()->with('success', 'Business hours saved. Open ticket deadlines are being recalculated.');
    }
}
