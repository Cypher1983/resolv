<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\RecalculateOpenTicketSla;
use App\Models\Holiday;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HolidayController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        Holiday::create($this->validated($request));

        RecalculateOpenTicketSla::dispatchAfterResponse();

        return back()->with('success', 'Holiday added.');
    }

    public function update(Request $request, Holiday $holiday): RedirectResponse
    {
        $holiday->update($this->validated($request));

        RecalculateOpenTicketSla::dispatchAfterResponse();

        return back()->with('success', 'Holiday updated.');
    }

    public function destroy(Holiday $holiday): RedirectResponse
    {
        $holiday->delete();

        RecalculateOpenTicketSla::dispatchAfterResponse();

        return back()->with('success', 'Holiday removed.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'date' => ['required', 'date'],
            'name' => ['required', 'string', 'max:255'],
            'repeats_annually' => ['required', 'boolean'],
        ]);
    }
}
