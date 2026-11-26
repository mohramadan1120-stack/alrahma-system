<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CommissionController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartureCenterController;
use App\Http\Controllers\DestinationController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PublicEvaluationController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TripController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect()->route('dashboard'));

// Visitors only
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});

// Public evaluation page: the secret token in the URL is the only access control
Route::get('/evaluate/{token}', [PublicEvaluationController::class, 'show'])->name('evaluations.public.show');
Route::post('/evaluate/{token}', [PublicEvaluationController::class, 'submit'])
    ->middleware('throttle:10,1')
    ->name('evaluations.public.submit');

// Signed-in users whose account is still active
Route::middleware(['auth', EnsureUserIsActive::class])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Master data
    Route::resource('destinations', DestinationController::class)->except('show');
    Route::resource('departure-centers', DepartureCenterController::class)->except('show');
    Route::resource('customers', CustomerController::class)->except('show');

    // Trips
    Route::resource('trips', TripController::class)->except(['show', 'destroy']);
    Route::post('trips/{trip}/close', [TripController::class, 'close'])->name('trips.close');

    // Bookings, payments and commissions
    Route::resource('bookings', BookingController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('bookings/{booking}/payments', [PaymentController::class, 'store'])->name('bookings.payments.store');
    Route::post('bookings/{booking}/evaluation', [EvaluationController::class, 'store'])->name('bookings.evaluation.store');
    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('commissions', [CommissionController::class, 'index'])->name('commissions.index');

    // Quotes and evaluations
    Route::resource('quotes', QuoteController::class)->only(['index', 'create', 'store']);
    Route::post('quotes/{quote}/convert', [QuoteController::class, 'convert'])->name('quotes.convert');
    Route::get('evaluations', [EvaluationController::class, 'index'])->name('evaluations.index');

    // Reports
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');

    // Administration
    Route::resource('users', UserController::class)->except(['show', 'destroy']);
    Route::post('users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
    Route::get('settings', [SettingController::class, 'edit'])->name('settings.index');
    Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
});
