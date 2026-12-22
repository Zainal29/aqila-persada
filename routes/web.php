<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\PaymentProofController;
use App\Http\Controllers\Webhooks\XenditWebhookController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::livewire('/pesan', 'pages::booking.create')->name('booking.create');

Route::livewire('/tagihan/{invoice}', 'pages::payment.show')
    ->middleware('auth')
    ->name('payment.show');

Route::get('/tagihan/bukti/{proof}', [PaymentProofController::class, 'show'])
    ->middleware('auth')
    ->name('payment.proof.show');

Route::post('/webhooks/xendit', XenditWebhookController::class)
    ->name('webhooks.xendit');

Route::middleware('guest')->group(function () {
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
