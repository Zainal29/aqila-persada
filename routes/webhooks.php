<?php

use App\Http\Controllers\Webhooks\XenditWebhookController;
use App\Http\Middleware\VerifyXenditWebhookToken;
use Illuminate\Support\Facades\Route;

Route::post('/xendit', XenditWebhookController::class)
    ->middleware([VerifyXenditWebhookToken::class, 'throttle:xendit-webhook'])
    ->name('xendit');
