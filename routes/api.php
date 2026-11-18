<?php

use App\Http\Controllers\Api\TicketController;
use Illuminate\Support\Facades\Route;

/*
| External API, served under /api. Version 1 endpoints authenticate with an
| application API key (see App\Http\Middleware\AuthenticateApiKey).
*/

Route::prefix('v1')->name('api.v1.')->middleware(['api.key', 'throttle:ticket-api'])->group(function () {
    Route::post('tickets', [TicketController::class, 'store'])->name('tickets.store');
});
