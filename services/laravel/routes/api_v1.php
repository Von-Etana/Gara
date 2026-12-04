<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DeliveryController;
use App\Http\Controllers\Api\V1\DispatchController;
use App\Http\Controllers\Api\V1\EngagementController;
use App\Http\Controllers\Api\V1\MapsController;
use App\Http\Controllers\Api\V1\OrdersController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/otp/request', [AuthController::class, 'requestOtp'])->middleware('throttle:15,1');
    Route::post('/auth/otp/verify', [AuthController::class, 'verifyOtp'])->middleware('throttle:20,1');
    Route::post('/auth/refresh', [AuthController::class, 'refresh'])->middleware('throttle:30,1');

    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::get('/auth/profile', [AuthController::class, 'profile']);
    Route::patch('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::post('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::get('/auth/sessions', [AuthController::class, 'sessions']);
    Route::post('/auth/sessions/{id}/revoke', [AuthController::class, 'revokeSession']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::get('/maps/autocomplete', [MapsController::class, 'autocomplete']);
    Route::post('/maps/reverse-geocode', [MapsController::class, 'reverseGeocode']);
    Route::post('/maps/route', [MapsController::class, 'route']);

    Route::post('/payments/webhook/{provider}', [EngagementController::class, 'paymentWebhook']);

    Route::middleware('idempotency')->group(function () {
        Route::get('/orders', [OrdersController::class, 'index']);
        Route::post('/orders/quotes', [OrdersController::class, 'createQuote']);
        Route::get('/orders/{id}', [OrdersController::class, 'show']);
        Route::post('/orders/{id}/confirm', [OrdersController::class, 'confirm']);
        Route::post('/orders/{id}/transitions', [OrdersController::class, 'transitionOrder']);
        Route::post('/orders/{id}/location', [DispatchController::class, 'recordLocation']);
        Route::post('/orders/{id}/dispatch', [DispatchController::class, 'dispatchOrder']);
        Route::post('/orders/{id}/rate', [EngagementController::class, 'rateOrder']);
        Route::post('/orders/{id}/sos', [EngagementController::class, 'triggerSos']);
        Route::get('/orders/{id}/package', [DeliveryController::class, 'package']);
        Route::post('/orders/{id}/package/proof', [DeliveryController::class, 'proof']);
        Route::post('/orders/{id}/package/exception', [DeliveryController::class, 'exception']);
        Route::post('/orders/{id}/package/batch', [DeliveryController::class, 'batch']);

        Route::post('/partners/presence', [DispatchController::class, 'updatePresence']);
        Route::post('/dispatch/offers/{offerId}/respond', [DispatchController::class, 'respondOffer']);

        Route::post('/payments/initialize', [EngagementController::class, 'initializePayment']);
        Route::get('/wallet', [EngagementController::class, 'wallet']);
        Route::post('/wallet/topup', [EngagementController::class, 'topUpWallet']);
        Route::get('/partners/payouts', [EngagementController::class, 'partnerPayouts']);
        Route::put('/partners/payout-account', [EngagementController::class, 'savePayoutAccount']);
        Route::post('/partners/withdrawals', [EngagementController::class, 'requestWithdrawal']);

        Route::post('/notifications/device-token', [EngagementController::class, 'registerPushToken']);
        Route::get('/notifications', [EngagementController::class, 'notifications']);

        Route::get('/deliveries/manifest', [DeliveryController::class, 'manifest']);
        Route::get('/orders/{id}/package', [DeliveryController::class, 'showPackage']);
        Route::post('/orders/{id}/package/batch', [DeliveryController::class, 'batchOrder']);
        Route::post('/orders/{id}/package/proof', [DeliveryController::class, 'submitProof']);
        Route::post('/orders/{id}/package/exception', [DeliveryController::class, 'reportException']);
    });
});
