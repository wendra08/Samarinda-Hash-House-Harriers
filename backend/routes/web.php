<?php

use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\FinanceController;
use App\Http\Controllers\Admin\GalleryAlbumController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\MembershipController;
use App\Http\Controllers\Admin\MembershipPlanController;
use App\Http\Controllers\Admin\MerchandiseController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OrganizationController;
use App\Http\Controllers\Admin\ParticipantController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\SponsorApplicationController;
use App\Http\Controllers\Admin\SponsorContributionController;
use App\Http\Controllers\Admin\SponsorController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/public/major-events/{id}/entries', function (int $id) {
    $event = app(\App\Services\MajorEventService::class)->findPublic($id);
    return response()->view('public.major-event-entries', compact('event'))->header('Cache-Control', 'no-store');
})->whereNumber('id');

Route::get('/', function () {
    if (Auth::check()) {
        return redirect('/admin/dashboard');
    }

    return redirect('/login');
});

Route::middleware(['auth'])->group(function () {

    Route::prefix('admin')->name('admin.')->group(function () {

        Route::middleware([RoleMiddleware::class.':admin_full_access,bendahara,sponsor'])->group(function () {
            Route::get('/sponsor-applications', [SponsorApplicationController::class,'index'])->name('sponsor-applications.index');
            Route::get('/sponsor-applications/{id}', [SponsorApplicationController::class,'show'])->whereNumber('id')->name('sponsor-applications.show');
            Route::get('/sponsor-applications/{id}/proof', [SponsorApplicationController::class,'proof'])->whereNumber('id')->name('sponsor-applications.proof');
            Route::post('/sponsor-applications/{id}/review', [SponsorApplicationController::class,'review'])->whereNumber('id')->name('sponsor-applications.review');
            Route::post('/sponsor-applications/{id}/approve', [SponsorApplicationController::class,'approve'])->whereNumber('id')->name('sponsor-applications.approve');
            Route::post('/sponsor-applications/{id}/reject', [SponsorApplicationController::class,'reject'])->whereNumber('id')->name('sponsor-applications.reject');

            Route::get('/sponsor-contributions', [SponsorContributionController::class,'index'])->name('sponsor-contributions.index');
            Route::post('/sponsor-contributions', [SponsorContributionController::class,'store'])->name('sponsor-contributions.store');
            Route::post('/sponsor-contributions/{id}/void', [SponsorContributionController::class,'void'])->whereNumber('id')->name('sponsor-contributions.void');

            Route::post('/rewards/contributions', [\App\Http\Controllers\Admin\RewardController::class,'store'])->name('rewards.contributions');
            Route::post('/rewards/contributions/{id}/void', [\App\Http\Controllers\Admin\RewardController::class,'void'])->name('rewards.void');
        });
        Route::get('/rewards', [\App\Http\Controllers\Admin\RewardController::class,'index'])->name('rewards.index')->middleware(RoleMiddleware::class.':admin_full_access,bendahara,sponsor,admin_member');
        Route::put('/rewards/settings', [\App\Http\Controllers\Admin\RewardController::class,'settings'])->name('rewards.settings')->middleware(RoleMiddleware::class.':admin_full_access,bendahara');

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard')->middleware(RoleMiddleware::class.':admin_full_access,admin_laman,admin_member,admin_bnh,organizer,bendahara,merchandise,gallery,sponsor');

        Route::prefix('notifications')->name('notifications.')->group(function () {
            Route::get('/', [NotificationController::class, 'index'])->name('index');
            Route::get('/unread-count', [NotificationController::class, 'unreadCount'])->name('unread-count');
            Route::post('/{id}/read', [NotificationController::class, 'markAsRead'])->name('read');
            Route::post('/read-all', [NotificationController::class, 'markAllAsRead'])->name('read-all');
        });

        Route::middleware([RoleMiddleware::class.':admin_full_access'])->group(function () {
            Route::resource('users', UserController::class);
            Route::put('/users/{id}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
        });

        Route::middleware([RoleMiddleware::class.':admin_full_access,bendahara,admin_member'])->prefix('membership-plans')->name('membership-plans.')->group(function () {
            Route::get('/', [MembershipPlanController::class, 'index'])->name('index');
            Route::post('/', [MembershipPlanController::class, 'store'])->name('store');
            Route::put('/{id}', [MembershipPlanController::class, 'update'])->name('update');
            Route::delete('/{id}', [MembershipPlanController::class, 'destroy'])->name('destroy');
        });

        Route::middleware([RoleMiddleware::class.':admin_full_access,admin_member'])->group(function () {
            Route::resource('participants', ParticipantController::class);
        });

        Route::get('/major-registrations', [\App\Http\Controllers\Admin\MajorRegistrationController::class, 'index'])
            ->name('major-registrations.index')->middleware(RoleMiddleware::class.':admin_full_access,admin_member,organizer,bendahara');

        Route::middleware([RoleMiddleware::class.':admin_full_access,admin_member,bendahara'])->group(function () {
            Route::get('/finances/members', [FinanceController::class, 'members'])->name('finances.members');
            Route::get('/memberships', [MembershipController::class, 'index'])->name('memberships.index');
            Route::get('/memberships/create', [MembershipController::class, 'create'])->name('memberships.create');
            Route::post('/memberships', [MembershipController::class, 'store'])->name('memberships.store');
            Route::post('/memberships/{id}/cancel', [MembershipController::class, 'cancel'])->name('memberships.cancel');
        });

        Route::middleware([RoleMiddleware::class.':admin_full_access,organizer'])->group(function () {
            Route::resource('events', EventController::class);
            Route::put('/events/{id}/publish', [EventController::class, 'publish'])->name('events.publish');
            Route::post('/events/{id}/cancel', [EventController::class, 'cancel'])->name('events.cancel');
        });

        Route::middleware([RoleMiddleware::class.':admin_full_access,admin_laman,gallery'])->group(function () {
            Route::resource('galleries', GalleryController::class);
            Route::resource('gallery-albums', GalleryAlbumController::class);
        });

        Route::middleware([RoleMiddleware::class.':admin_full_access,admin_laman'])->group(function () {
            Route::resource('categories', CategoryController::class);
            Route::resource('organization', OrganizationController::class);
        });

        Route::middleware([RoleMiddleware::class.':admin_full_access,admin_laman,sponsor'])->group(function () {
            Route::resource('sponsors', SponsorController::class);
        });

        Route::middleware([RoleMiddleware::class.':admin_full_access,admin_laman,merchandise'])->group(function () {
            Route::resource('merchandise', MerchandiseController::class);
        });

        Route::middleware([RoleMiddleware::class.':admin_full_access,bendahara'])->group(function () {
            Route::get('/finances', [FinanceController::class, 'index'])->name('finances.index');
            Route::get('/finances/export', [FinanceController::class, 'exportExcel'])->name('finances.export');
            Route::get('/finances/major-events', [FinanceController::class, 'majorEvents'])->name('finances.major-events');
            Route::get('/finances/major-events/payments', [FinanceController::class, 'majorEventPayments'])->name('finances.major-events.payments');
            Route::get('/finances/major-events/export', [FinanceController::class, 'exportMajorEventsExcel'])->name('finances.major-events.export');
            Route::get('/finances/expenses', [FinanceController::class, 'expenses'])->name('expenses.index');
            Route::post('/finances/expenses', [FinanceController::class, 'storeExpense'])->name('expenses.store');
            Route::delete('/finances/expenses/{id}', [FinanceController::class, 'destroyExpense'])->name('expenses.destroy');

            Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
            Route::get('/payments/export', [PaymentController::class, 'export'])->name('payments.export');
            Route::get('/payments/{id}', [PaymentController::class, 'show'])->name('payments.show');
            Route::put('/payments/{id}/confirm', [PaymentController::class, 'confirm'])->name('payments.confirm');
            Route::put('/payments/{id}/reject', [PaymentController::class, 'reject'])->name('payments.reject');
            Route::put('/payments/{id}/refund', [PaymentController::class, 'refund'])->name('payments.refund');
        });

        Route::middleware([RoleMiddleware::class.':admin_full_access,admin_laman,admin_member,organizer'])->group(function () {
            Route::get('/attendance/event/{eventId}', [AttendanceController::class, 'byEvent'])->name('attendance.by-event');
            Route::get('/attendance/report', [AttendanceController::class, 'report'])->name('attendance.report');
            Route::get('/attendance/scan', [AttendanceController::class, 'scan'])->name('attendance.scan');
            Route::post('/attendance/scan', [AttendanceController::class, 'processScan'])->name('attendance.scan.process');
            Route::post('/attendance/scan/ots-member', [AttendanceController::class, 'otsMemberCheckIn'])->name('attendance.scan.ots-member');
            Route::post('/attendance/event-participant/{id}/generate-qr', [AttendanceController::class, 'generateQr'])->name('attendance.generate-qr');
            Route::post('/attendance/{id}/invalidate', [AttendanceController::class, 'invalidate'])->name('attendance.invalidate');
        });
    });
});

require __DIR__.'/auth.php';