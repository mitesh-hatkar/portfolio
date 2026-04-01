<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — Scholarly Services Platform
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->middleware('auth:sanctum')->group(function () {

    // Orders
    Route::get('/orders', [App\Http\Controllers\OrderController::class, 'index']);
    Route::post('/orders', [App\Http\Controllers\OrderController::class, 'store']);
    Route::get('/orders/{orderRef}', [App\Http\Controllers\OrderController::class, 'show']);
    Route::post('/orders/{orderRef}/addons', [App\Http\Controllers\OrderController::class, 'addAddons']);
    Route::post('/orders/{orderRef}/submit', [App\Http\Controllers\OrderController::class, 'submit']);

    // Payments
    Route::post('/payments/initiate', [App\Http\Controllers\PaymentController::class, 'initiate']);
    Route::post('/payments/{id}/capture', [App\Http\Controllers\PaymentController::class, 'capture']);
    Route::post('/payments/{id}/refund', [App\Http\Controllers\PaymentController::class, 'refund']);

    // Partners & Sub-Partners
    Route::get('/partners/{partnerId}/subpartners', [App\Http\Controllers\SubPartnerController::class, 'index']);
    Route::post('/partners/{partnerId}/subpartners', [App\Http\Controllers\SubPartnerController::class, 'store']);
    Route::patch('/partners/{partnerId}/subpartners/{subId}/promote', [App\Http\Controllers\SubPartnerController::class, 'promote']);

    // KYC
    Route::post('/kyc/submit', [App\Http\Controllers\KycController::class, 'submit']);
    Route::get('/kyc/{userId}/status', [App\Http\Controllers\KycController::class, 'status']);

    // Add-ons Catalog
    Route::get('/addons/{partnerId}', [App\Http\Controllers\AddonController::class, 'catalog']);
});
