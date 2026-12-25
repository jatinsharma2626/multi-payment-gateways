<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentController;

Route::get('/checkout', [PaymentController::class, 'checkout'])
    ->name('payment.checkout');

Route::post('/payment/create', [PaymentController::class, 'createPayment'])
    ->name('payment.create');

Route::post('/payment/verify/{gateway}', [PaymentController::class, 'verifyPayment'])
    ->name('payment.verify');

Route::get('/payment/result/{receipt}', [PaymentController::class, 'result'])
    ->name('payment.result');
