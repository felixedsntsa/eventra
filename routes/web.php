<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EventModerationController as AdminEventModerationController;
use App\Http\Controllers\Admin\UserModerationController as AdminUserModerationController;
use App\Http\Controllers\Attendee\TicketController as AttendeeTicketController;
use App\Http\Controllers\Organizer\DashboardController as OrganizerDashboardController;
use App\Http\Controllers\Organizer\EventAnalyticsController as OrganizerEventAnalyticsController;
use App\Http\Controllers\Organizer\EventCheckInController as OrganizerEventCheckInController;
use App\Http\Controllers\Organizer\EventController as OrganizerEventController;
use App\Http\Controllers\Organizer\EventParticipantController as OrganizerEventParticipantController;
use App\Http\Controllers\Organizer\EventStaffController as OrganizerEventStaffController;
use App\Http\Controllers\Organizer\OnboardingController;
use App\Http\Controllers\Organizer\ProfileController;
use App\Http\Controllers\Public\EventController as PublicEventController;
use App\Http\Controllers\Public\RegistrationController as PublicRegistrationController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Home'))->name('home');

Route::get('/events', [PublicEventController::class, 'index'])->name('events.index');
Route::get('/events/{event:slug}', [PublicEventController::class, 'show'])->name('events.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/events/{event:slug}/register', [PublicRegistrationController::class, 'store'])
        ->middleware('throttle:event-registration')
        ->name('events.register');

    Route::get('/my/tickets', [AttendeeTicketController::class, 'index'])->name('tickets.index');
    Route::get('/my/tickets/{ticket:public_reference}', [AttendeeTicketController::class, 'show'])->name('tickets.show');
});

Route::middleware(['auth', 'verified'])
    ->prefix('organizer')
    ->name('organizer.')
    ->group(function () {
        Route::get('/', OrganizerDashboardController::class)->name('dashboard');
        Route::get('/onboarding', [OnboardingController::class, 'create'])->name('onboarding');
        Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');
        Route::get('/profile/{organizerProfile}/edit', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile/{organizerProfile}', [ProfileController::class, 'update'])->name('profile.update');

        Route::post('/events', [OrganizerEventController::class, 'store'])->name('events.store');
        Route::get('/events', [OrganizerEventController::class, 'index'])->name('events.index');
        Route::get('/events/create', [OrganizerEventController::class, 'create'])->name('events.create');
        Route::get('/events/{event}/edit', [OrganizerEventController::class, 'edit'])->name('events.edit');
        Route::put('/events/{event}', [OrganizerEventController::class, 'update'])->name('events.update');
        Route::post('/events/{event}/publish', [OrganizerEventController::class, 'publish'])->name('events.publish');
        Route::post('/events/{event}/cancel', [OrganizerEventController::class, 'cancel'])->name('events.cancel');

        Route::get('/events/{event}/analytics', OrganizerEventAnalyticsController::class)
            ->name('events.analytics');

        Route::get('/events/{event}/participants', [OrganizerEventParticipantController::class, 'index'])
            ->name('events.participants.index');
        Route::get('/events/{event}/participants/export', [OrganizerEventParticipantController::class, 'export'])
            ->name('events.participants.export');

        Route::get('/events/{event}/staff', [OrganizerEventStaffController::class, 'index'])->name('events.staff.index');
        Route::post('/events/{event}/staff', [OrganizerEventStaffController::class, 'store'])->name('events.staff.store');
        Route::delete('/events/{event}/staff/{eventStaff}', [OrganizerEventStaffController::class, 'destroy'])->name('events.staff.destroy');

        Route::get('/events/{event}/check-in', [OrganizerEventCheckInController::class, 'index'])->name('events.check-in.index');
        Route::post('/events/{event}/check-in', [OrganizerEventCheckInController::class, 'store'])
            ->middleware('throttle:60,1')
            ->name('events.check-in.store');
    });

Route::middleware(['auth', 'verified', 'can:access-platform-admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');

        Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::get('/categories/create', [AdminCategoryController::class, 'create'])->name('categories.create');
        Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{category}/edit', [AdminCategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');

        Route::get('/events', [AdminEventModerationController::class, 'index'])->name('events.index');
        Route::post('/events/{event}/cancel', [AdminEventModerationController::class, 'cancel'])->name('events.cancel');

        Route::get('/users', [AdminUserModerationController::class, 'index'])->name('users.index');
        Route::post('/users/{user}/suspend', [AdminUserModerationController::class, 'suspend'])->name('users.suspend');
        Route::post('/users/{user}/reinstate', [AdminUserModerationController::class, 'reinstate'])->name('users.reinstate');
    });
