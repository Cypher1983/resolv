<?php

use App\Http\Controllers\Admin\ApiKeyController;
use App\Http\Controllers\Admin\ApplicationController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\CustomerMonthlyReportController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\PriorityController;
use App\Http\Controllers\Admin\ReminderSettingsController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SlaSettingsController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\Admin\TestingSettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketFeedbackController;
use App\Http\Controllers\TicketReplyController;
use App\Http\Controllers\TicketTrackController;
use App\Http\Controllers\TrackTicketController;
use App\Models\Application;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

Route::get('/', function (Request $request): Response|RedirectResponse {
    if ($request->user()) {
        return redirect()->route('dashboard');
    }

    return Inertia::render('Welcome', [
        'categories' => Category::orderBy('name')->get(['id', 'name', 'color', 'description']),
        'applications' => Application::where('is_active', true)->orderBy('name')->get(['id', 'name']),
    ]);
})->name('home');

Route::post('/guest/tickets', [TicketController::class, 'storeGuest'])->name('guest.tickets.store');

Route::get('/track', [TrackTicketController::class, 'create'])->name('track.create');
Route::post('/track', [TrackTicketController::class, 'lookup'])->name('track.lookup');
Route::post('/track/resend', [TrackTicketController::class, 'resend'])->name('track.resend');

Route::inertia('/help', 'Help/Index')->name('help');

Route::middleware('signed')->group(function () {
    Route::get('/tickets/{ticket}/submitted', [TicketController::class, 'guestSubmitted'])->name('guest.tickets.submitted');
    Route::get('/tickets/{ticket}/feedback', [TicketFeedbackController::class, 'show'])->name('tickets.feedback.show');
    Route::post('/tickets/{ticket}/feedback', [TicketFeedbackController::class, 'store'])->name('tickets.feedback.store');
    Route::get('/tickets/{ticket}/track', [TicketTrackController::class, 'show'])->name('tickets.track.show');
    Route::post('/tickets/{ticket}/track/replies', [TicketReplyController::class, 'storeGuest'])->name('tickets.track.replies.store');
    Route::get('/tickets/{ticket}/track/attachments/{attachment}', [TicketTrackController::class, 'downloadAttachment'])->name('tickets.track.attachments.download');
});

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
    Route::post('/tickets/{ticket}/customer', [TicketController::class, 'linkCustomer'])->name('tickets.customer.link')->middleware('permission:tickets.link-customer');
    Route::delete('/tickets/{ticket}/customer', [TicketController::class, 'unlinkCustomer'])->name('tickets.customer.unlink')->middleware('permission:tickets.link-customer');

    // Reports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index')->middleware('permission:reports.view');
    Route::get('/reports/export/{section}', [ReportController::class, 'export'])->name('reports.export')->middleware('permission:reports.view');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/availability', [ProfileController::class, 'updateAvailability'])->name('profile.availability');
    Route::patch('/profile/theme', [ProfileController::class, 'updateTheme'])->name('profile.theme');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Admin routes
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)->except(['create', 'edit', 'show'])
            ->middlewareFor('index', 'permission:users.view')
            ->middlewareFor('store', 'permission:users.create')
            ->middlewareFor('update', 'permission:users.update')
            ->middlewareFor('destroy', 'permission:users.delete');

        Route::resource('teams', TeamController::class)->except(['create', 'edit', 'show'])
            ->middlewareFor('index', 'permission:teams.view')
            ->middlewareFor('store', 'permission:teams.create')
            ->middlewareFor('update', 'permission:teams.update')
            ->middlewareFor('destroy', 'permission:teams.delete');

        Route::resource('categories', CategoryController::class)->except(['create', 'edit', 'show'])
            ->middlewareFor('index', 'permission:categories.view')
            ->middlewareFor('store', 'permission:categories.create')
            ->middlewareFor('update', 'permission:categories.update')
            ->middlewareFor('destroy', 'permission:categories.delete');

        Route::resource('customers', CustomerController::class)->except(['create', 'edit', 'show'])
            ->middlewareFor('index', 'permission:customers.view')
            ->middlewareFor('store', 'permission:customers.create')
            ->middlewareFor('update', 'permission:customers.update')
            ->middlewareFor('destroy', 'permission:customers.delete');

        Route::get('customers/{customer}/monthly-report', [CustomerMonthlyReportController::class, 'preview'])->name('customers.monthly-report.preview')->middleware('permission:customers.view');
        Route::post('customers/{customer}/monthly-report', [CustomerMonthlyReportController::class, 'send'])->name('customers.monthly-report.send')->middleware('permission:customers.update');

        Route::get('priorities', [PriorityController::class, 'index'])->name('priorities.index')->middleware('permission:priorities.view');
        Route::post('priorities', [PriorityController::class, 'store'])->name('priorities.store')->middleware('permission:priorities.create');
        Route::patch('priorities/{priority}', [PriorityController::class, 'update'])->name('priorities.update')->middleware('permission:priorities.update');
        Route::delete('priorities/{priority}', [PriorityController::class, 'destroy'])->name('priorities.destroy')->middleware('permission:priorities.delete');

        Route::resource('applications', ApplicationController::class)->except(['create', 'edit', 'show'])
            ->middlewareFor('index', 'permission:applications.view')
            ->middlewareFor('store', 'permission:applications.create')
            ->middlewareFor('update', 'permission:applications.update')
            ->middlewareFor('destroy', 'permission:applications.delete');

        Route::resource('api-keys', ApiKeyController::class)->except(['create', 'edit', 'show'])
            ->middlewareFor('index', 'permission:api-keys.view')
            ->middlewareFor('store', 'permission:api-keys.create')
            ->middlewareFor('update', 'permission:api-keys.update')
            ->middlewareFor('destroy', 'permission:api-keys.delete');
        Route::post('api-keys/{api_key}/revoke', [ApiKeyController::class, 'revoke'])->name('api-keys.revoke')->middleware('permission:api-keys.update');

        Route::get('sla-settings', [SlaSettingsController::class, 'index'])->name('sla-settings.index')->middleware('permission:sla-settings.view');
        Route::put('sla-settings', [SlaSettingsController::class, 'update'])->name('sla-settings.update')->middleware('permission:sla-settings.update');
        Route::put('reminder-settings', [ReminderSettingsController::class, 'update'])->name('reminder-settings.update')->middleware('permission:sla-settings.update');
        Route::post('holidays', [HolidayController::class, 'store'])->name('holidays.store')->middleware('permission:sla-settings.update');
        Route::patch('holidays/{holiday}', [HolidayController::class, 'update'])->name('holidays.update')->middleware('permission:sla-settings.update');
        Route::delete('holidays/{holiday}', [HolidayController::class, 'destroy'])->name('holidays.destroy')->middleware('permission:sla-settings.update');

        Route::get('roles', [RoleController::class, 'index'])->name('roles.index')->middleware('permission:roles.view');
        Route::patch('roles/{role}', [RoleController::class, 'update'])->name('roles.update')->middleware('permission:roles.update');

        // Admins only, by role: the Roles page cannot grant this to anyone else.
        Route::middleware('role:admin')->group(function () {
            Route::get('testing', [TestingSettingsController::class, 'index'])->name('testing.index');
            Route::put('testing', [TestingSettingsController::class, 'update'])->name('testing.update');
            Route::get('ui-kit', fn () => \Inertia\Inertia::render('Admin/UiKit/Index'))->name('ui-kit');
        });
    });
});

require __DIR__.'/auth.php';
