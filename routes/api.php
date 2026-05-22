<?php

use App\Http\Controllers\Api\TelegramWebhookController;
use App\Http\Controllers\Api\PaymentCallbackController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Telegram Webhook route (secured with secret token verification and rate limiting)
Route::post('/telegram/webhook', [TelegramWebhookController::class, 'handle'])
    ->middleware('throttle:telegram-webhook')
    ->name('api.telegram.webhook');

// Secure Bank Payment Webhook callback (receives notifications of successful ABA KHQR scans)
Route::post('/payments/callback', [PaymentCallbackController::class, 'handleCallback'])
    ->name('api.payments.callback');
