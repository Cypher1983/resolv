<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\TestingMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin-only: testing mode sends all mail to the test recipients and keeps
 * in-app notifications from real users.
 */
class TestingSettingsController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Testing/Index', [
            'enabled' => TestingMode::enabled(),
            'recipients' => TestingMode::recipients(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
            'recipients' => ['present', 'array', 'max:20', 'required_if_accepted:enabled'],
            'recipients.*' => ['required', 'email', 'max:255', 'distinct:ignore_case'],
        ], [
            'recipients.required_if_accepted' => 'Add at least one test email address before turning testing mode on.',
        ]);

        $wasEnabled = TestingMode::enabled();

        TestingMode::save($validated['enabled'], $validated['recipients']);

        if ($wasEnabled !== (bool) $validated['enabled']) {
            activity('testing-mode')
                ->causedBy($request->user())
                ->withProperties(['recipients' => TestingMode::recipients()])
                ->log($validated['enabled'] ? 'Testing mode turned on' : 'Testing mode turned off');
        }

        return back()->with('success', $validated['enabled']
            ? 'Testing mode is on. Emails go only to the test addresses.'
            : 'Testing settings saved. Testing mode is off.');
    }
}
