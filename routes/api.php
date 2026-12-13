<?php

use App\Http\Controllers\Api\ApplicationSummaryController;
use App\Http\Controllers\Api\FeedbackController;
use App\Http\Controllers\Api\TicketActivityController;
use App\Http\Controllers\Api\TicketController;
use App\Http\Controllers\Api\TicketEventController;
use Illuminate\Support\Facades\Route;

/*
| External API, served under /api. Version 1 endpoints authenticate with an
| API key (see App\Http\Middleware\AuthenticateApiKey).
*/

Route::prefix('v1')->name('api.v1.')->middleware(['api.key', 'throttle:ticket-api'])->group(function () {
    Route::post('tickets', [TicketController::class, 'store'])->name('tickets.store');
});

// Integration endpoints: integration keys only, each route behind its scope.
Route::prefix('v1')->name('api.v1.')->middleware(['api.key', 'throttle:integration-api'])->group(function () {
    Route::get('tickets', [TicketController::class, 'index'])
        ->middleware('api.scope:tickets:read')
        ->name('tickets.index');
    Route::get('tickets/{reference}', [TicketController::class, 'show'])
        ->middleware('api.scope:tickets:read')
        ->name('tickets.show');
    Route::patch('tickets/{reference}', [TicketController::class, 'update'])
        ->middleware('api.scope:tickets:manage')
        ->name('tickets.update');
    Route::post('tickets/{reference}/events', [TicketEventController::class, 'store'])
        ->middleware('api.scope:tickets:write')
        ->name('tickets.events.store');
    Route::get('applications/summary', ApplicationSummaryController::class)
        ->middleware('api.scope:summary:read')
        ->name('applications.summary');
    Route::get('feedback', FeedbackController::class)
        ->middleware('api.scope:feedback:read')
        ->name('feedback.index');
    Route::get('ticket-activity', TicketActivityController::class)
        ->middleware('api.scope:tickets:read')
        ->name('ticket-activity.index');
});
