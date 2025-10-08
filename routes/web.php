<?php

use App\Http\Controllers\PaymentController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;
use Livewire\Volt\Volt;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::post('/items/{item}/payment', [PaymentController::class, 'createTransaction'])->name('payment.create');
Route::get('/transactions/{transactionId}', [PaymentController::class, 'getTransaction'])->name('payment.show');
Route::get('/transactions', [PaymentController::class, 'listTransactions'])->name('payment.list');

Route::post('/webhooks/bml', [WebhookController::class, 'handle'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->name('webhooks.bml');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Volt::route('settings/profile', 'settings.profile')->name('profile.edit');
    Volt::route('settings/password', 'settings.password')->name('password.edit');
    Volt::route('settings/appearance', 'settings.appearance')->name('appearance.edit');

    Volt::route('settings/two-factor', 'settings.two-factor')
        ->middleware(
            when(
                Features::canManageTwoFactorAuthentication()
                    && Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword'),
                ['password.confirm'],
                [],
            ),
        )
        ->name('two-factor.show');

    // BML Items routes
    Volt::route('/items', 'items.index')->name('items.index');
    Volt::route('/items/{item}', 'items.show')->name('items.show');

    // BML Payments routes
    Volt::route('/payments', 'payments.index')->name('payments.index');
    Volt::route('/payments/{payment}', 'payments.show')->name('payments.show');
});

require __DIR__.'/auth.php';
