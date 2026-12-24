<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\CommunicationManagementController;
use App\Http\Controllers\Admin\EventManagementController;
use App\Http\Controllers\Admin\PaymentManagementController;
use App\Http\Controllers\Admin\RegistrationManagementController;
use App\Http\Controllers\Admin\TicketManagementController;
use App\Http\Controllers\AttendeeTicketController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HostEventController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PlannerController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketTransferController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public experience
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
Route::get('/events/{event}/register', [RegistrationController::class, 'create'])->name('registrations.create');
Route::post('/events/{event}/register', [RegistrationController::class, 'store'])->middleware('throttle:20,1')->name('registrations.store');
Route::get('/registrations/{registration}/confirmation', [RegistrationController::class, 'confirmation'])->name('registrations.confirmation');
Route::post('/registrations/{registration}/resend', [RegistrationController::class, 'resend'])->middleware('throttle:5,1')->name('registrations.resend');

Route::get('/tickets/{token}', [TicketController::class, 'show'])->name('tickets.show');
Route::get('/tickets/{token}/print', [TicketController::class, 'print'])->name('tickets.print');
Route::get('/tickets/{token}/download.pdf', [TicketController::class, 'downloadPdf'])->middleware('throttle:30,1')->name('tickets.download.pdf');
Route::get('/tickets/{token}/download.svg', [TicketController::class, 'downloadSvg'])->middleware('throttle:30,1')->name('tickets.download.svg');
Route::post('/tickets/{token}/claim', [TicketTransferController::class, 'claim'])->middleware('auth')->name('tickets.claim');
Route::post('/tickets/{token}/transfer', [TicketTransferController::class, 'transfer'])->middleware('throttle:10,1')->name('tickets.transfer');

Route::get('/payments/callback', [PaymentController::class, 'callback'])->middleware('throttle:30,1')->name('payments.callback');
Route::post('/payments/webhook', [PaymentController::class, 'webhook'])->name('payments.webhook');
Route::post('/payments/{payment}/retry', [PaymentController::class, 'retry'])->middleware('throttle:10,1')->name('payments.retry');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [AuthController::class, 'create'])->name('register');
    Route::post('/register', [AuthController::class, 'store'])->middleware('throttle:5,1');
    Route::get('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/login', [AuthController::class, 'authenticate'])->middleware('throttle:5,1');
    Route::get('/forgot-password', [AuthController::class, 'forgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'resetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'updatePassword'])->middleware('throttle:5,1')->name('password.update');
});

Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->middleware(['guest','throttle:10,1'])->name('auth.google');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->middleware(['guest','throttle:10,1'])->name('auth.google.callback');

Route::view('/privacy', 'legal.privacy')->name('privacy');
Route::view('/terms', 'legal.terms')->name('terms');

/*
|--------------------------------------------------------------------------
| Attendee area
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/my/tickets', [AttendeeTicketController::class, 'index'])->name('attendee.tickets');
    Route::get('/my/tickets/{token}', [AttendeeTicketController::class, 'show'])->name('attendee.tickets.show');
    Route::get('/host/events/create', [HostEventController::class, 'create'])->name('host.events.create');
    Route::post('/host/events', [HostEventController::class, 'store'])->name('host.events.store');
    Route::get('/host/events', [HostEventController::class, 'index'])->name('host.events.index');
    Route::get('/host/events/{event}/edit', [HostEventController::class, 'edit'])->name('host.events.edit');
    Route::put('/host/events/{event}', [HostEventController::class, 'update'])->name('host.events.update');

    Route::get('/planner', [PlannerController::class, 'index'])->name('planner.index');
    Route::get('/planner/create', [PlannerController::class, 'create'])->name('planner.create');
    Route::post('/planner', [PlannerController::class, 'store'])->middleware('throttle:5,1')->name('planner.store');
    Route::get('/planner/{plan}', [PlannerController::class, 'show'])->name('planner.show');
    Route::post('/planner/{plan}/regenerate', [PlannerController::class, 'regenerate'])->middleware('throttle:5,1')->name('planner.regenerate');
    Route::post('/planner/{plan}/convert', [PlannerController::class, 'convertToEvent'])->name('planner.convert');
    Route::post('/planner/{plan}/tasks', [PlannerController::class, 'addTask'])->name('planner.tasks.add');
    Route::post('/planner/{plan}/tasks/{task}/toggle', [PlannerController::class, 'toggleTask'])->name('planner.tasks.toggle');
    Route::post('/planner/{plan}/budget', [PlannerController::class, 'addBudgetItem'])->name('planner.budget.add');
    Route::post('/planner/{plan}/vendors', [PlannerController::class, 'addVendor'])->name('planner.vendors.add');
});

/*
|--------------------------------------------------------------------------
| Admin area
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin,organizer'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', [AnalyticsController::class, 'index'])->name('dashboard');

        Route::resource('events', EventManagementController::class)->except('show');
        Route::patch('events/{event}/status', [EventManagementController::class, 'setStatus'])->name('events.status');
        Route::get('events/{event}/analytics', [AnalyticsController::class, 'event'])->name('events.analytics');

        Route::get('registrations', [RegistrationManagementController::class, 'index'])->name('registrations.index');
        Route::get('registrations/{registration}', [RegistrationManagementController::class, 'show'])->name('registrations.show');
        Route::patch('registrations/{registration}/status', [RegistrationManagementController::class, 'updateStatus'])->name('registrations.status');

        Route::get('tickets', [TicketManagementController::class, 'index'])->name('tickets.index');
        Route::get('check-in', [TicketManagementController::class, 'checkinIndex'])->name('tickets.checkin.index');

        Route::get('events/{event}/check-in', [TicketManagementController::class, 'checkin'])->name('tickets.checkin');
        Route::post('events/{event}/check-in', [TicketManagementController::class, 'process'])->middleware('throttle:120,1')->name('tickets.checkin.process');
        Route::get('events/{event}/check-in/verify', [TicketManagementController::class, 'verify'])->middleware('throttle:120,1')->name('tickets.checkin.verify');

        Route::get('payments', [PaymentManagementController::class, 'index'])->name('payments.index');
        Route::get('payments/{payment}', [PaymentManagementController::class, 'show'])->name('payments.show');
        Route::post('payments/{payment}/reverify', [PaymentManagementController::class, 'reverify'])->name('payments.reverify');

        Route::get('communications', [CommunicationManagementController::class, 'index'])->name('communications.index');
        Route::get('communications/compose', [CommunicationManagementController::class, 'create'])->name('communications.compose');
        Route::post('communications', [CommunicationManagementController::class, 'store'])->name('communications.store');

        Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    });

/* Soirra gaps: discovery, offline check-in, wallet/calendar, organizer growth, money movement */
use App\Http\Controllers\GapController;
Route::get('/discover',[GapController::class,'discover'])->name('discover');
Route::post('/events/{event}/save',[GapController::class,'saveEvent'])->middleware('auth')->name('events.save');
Route::get('/tickets/{token}/calendar.ics',[GapController::class,'calendar'])->name('tickets.calendar');
Route::get('/tickets/{token}/wallet',[GapController::class,'wallet'])->name('tickets.wallet');
Route::post('/payments/crypto/webhook',[GapController::class,'cryptoWebhook'])->middleware('throttle:60,1')->name('payments.crypto.webhook');
Route::middleware('auth')->group(function(){
 Route::get('/organizer/growth',[GapController::class,'organizer'])->name('organizer.growth');
 Route::post('/organizer/events/{event}/tiers',[GapController::class,'storeTier'])->name('organizer.tiers');
 Route::post('/organizer/events/{event}/promos',[GapController::class,'storePromo'])->name('organizer.promos');
 Route::post('/organizer/events/{event}/questions',[GapController::class,'storeQuestion'])->name('organizer.questions');
 Route::post('/organizer/events/{event}/upsells',[GapController::class,'storeUpsell'])->name('organizer.upsells');
 Route::post('/organizer/registrations/{registration}/approve',[GapController::class,'approve'])->name('organizer.approve');
 Route::post('/organizer/registrations/{registration}/reject',[GapController::class,'reject'])->name('organizer.reject');
 Route::post('/organizer/integrations',[GapController::class,'storeIntegration'])->name('organizer.integrations');
 Route::post('/organizer/payouts',[GapController::class,'requestPayout'])->name('organizer.payouts');
 Route::post('/organizer/payments/{payment}/refund',[GapController::class,'refund'])->name('organizer.refund');
 Route::post('/events/{event}/service-request',[GapController::class,'serviceRequest'])->name('events.service-request');
 Route::post('/payments/{payment}/crypto',[GapController::class,'crypto'])->name('payments.crypto');
 Route::get('/admin/events/{event}/check-in/offline',[GapController::class,'offlinePage'])->name('admin.tickets.checkin.offline');
 Route::post('/admin/events/{event}/check-in/devices',[GapController::class,'registerDevice'])->name('admin.tickets.checkin.devices');
});
Route::get('/admin/events/{event}/check-in/manifest',[GapController::class,'manifest'])->name('admin.tickets.checkin.manifest');
Route::post('/admin/events/{event}/check-in/sync',[GapController::class,'sync'])->middleware('throttle:120,1')->name('admin.tickets.checkin.sync');
Route::get('/events/{event}/seats',[GapController::class,'seatMap'])->name('events.seats');
Route::get('/events/{event}/seats.json',[GapController::class,'seatMapJson'])->name('events.seats.json');
Route::post('/events/{event}/seats/hold',[GapController::class,'holdSeats'])->middleware('throttle:30,1')->name('events.seats.hold');
Route::post('/organizer/events/{event}/tables',[GapController::class,'generateTables'])->middleware('auth')->name('organizer.tables');
