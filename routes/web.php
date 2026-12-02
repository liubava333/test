<?php

use App\Http\Controllers\CheckoutController;
use Illuminate\Support\Facades\Route;

Route::get('{any}', function () {
    return view('welcome');
})->where('any', '.*');


//Route::middleware(['auth:sanctum'])->group(function () {
//    Route::get('/success', [CheckoutController::class, 'success'])->name('payment.success');
//    Route::get('/cancel', function () {
//        return redirect()->route('/')->with('error', 'Оплату скасовано.');
//    })->name('payment.cancel');
//});
//Route::middleware(['auth', 'verified'])->group(function () {
//    Route::get('/api/stripe/session-status/{sessionId}', [CheckoutController::class, 'getSessionStatus']);
//});
