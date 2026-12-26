<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ImageController;
use App\Http\Controllers\OrdersController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportParseController;
use App\Http\Controllers\StripeWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

//Route::middleware('auth:sanctum')->get('/user', [AuthController::class, 'me']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/reports/generate', [ReportController::class, 'generate']);
    Route::get('/reports/{id}/download', [ReportController::class, 'download']);
});

Route::middleware(['auth:sanctum', 'can:access-dashboard'])->group(function () {
    Route::post('/parseData', [ReportParseController::class, 'parseData']);
    Route::get('/reports-parse/{id}', [ReportParseController::class, 'checkParseStatus']);
});

Route::get('/images', [ImageController::class, 'index']);

Route::post('/upload-images', [ImageController::class, 'upload']);
Route::put('/images/{id}', [ImageController::class, 'update']);
//Route::post('/images/{id}', [ImageController::class, 'update']);
Route::delete('/images/{id}', [ImageController::class, 'destroy']);


Route::get('/orders', [OrdersController::class, 'index']);

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{product}', [ProductController::class, 'show']);

Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('/create-checkout-session', [CheckoutController::class, 'createSession']);
    Route::get('/stripe/session-status/{sessionId}', [CheckoutController::class, 'getSessionStatus']);
});

Route::post('/stripe/webhook', [StripeWebhookController::class, 'handleWebhook']);
