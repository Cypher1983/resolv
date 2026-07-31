<?php

use App\Http\Controllers\Admin\ApplicationController;
use App\Http\Controllers\Admin\AutomationController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\PriorityController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketReplyController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request): \Inertia\Response|RedirectResponse {
    if ($request->user()) {
        return redirect()->route('dashboard');
    }

    return \Inertia\Inertia::render('Welcome', [
        'categories' => \App\Models\Category::orderBy('name')->get(['id', 'name', 'color', 'description']),
    ]);
})->name('home');

Route::post('/guest/tickets', [TicketController::class, 'storeGuest'])->name('guest.tickets.store');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Tickets
    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::get('/tickets/{ticket}/attachments/{attachment}', [TicketController::class, 'downloadAttachment'])->name('tickets.attachments.download');
    Route::patch('/tickets/{ticket}', [TicketController::class, 'update'])->name('tickets.update');
    Route::delete('/tickets/{ticket}', [TicketController::class, 'destroy'])->name('tickets.destroy');
    Route::patch('/tickets/{ticket}/status', [TicketController::class, 'updateStatus'])->name('tickets.status');
    Route::patch('/tickets/{ticket}/assign', [TicketController::class, 'assign'])->name('tickets.assign');
    Route::post('/tickets/{ticket}/replies', [TicketReplyController::class, 'store'])->name('tickets.replies.store');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Admin routes
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)->except(['create', 'edit', 'show']);
        Route::resource('teams', TeamController::class)->except(['create', 'edit', 'show']);
        Route::resource('categories', CategoryController::class)->except(['create', 'edit', 'show']);
        Route::resource('customers', CustomerController::class)->except(['create', 'edit', 'show']);
        Route::get('priorities', [PriorityController::class, 'index'])->name('priorities.index');
        Route::post('priorities', [PriorityController::class, 'store'])->name('priorities.store');
        Route::patch('priorities/{priority}', [PriorityController::class, 'update'])->name('priorities.update');
        Route::delete('priorities/{priority}', [PriorityController::class, 'destroy'])->name('priorities.destroy');
        Route::resource('applications', ApplicationController::class)->except(['create', 'edit', 'show']);
        Route::resource('automations', AutomationController::class)->except(['create', 'edit', 'show']);
    });
});

require __DIR__ . '/auth.php';
