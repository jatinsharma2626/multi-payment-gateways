<?php

use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::match(['GET', 'POST'], '/payment/return/{gateway}', [PaymentController::class, 'paymentReturn'])
    ->name('payment.return');

Route::post('/webhooks/payments/{gateway}', [PaymentController::class, 'webhook'])
    ->name('payment.webhook');
