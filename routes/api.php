<?php

use App\Http\Controllers\Api\V1\IntegrationController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Controllers\Api\V1\WebhookEndpointController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json([
    'status'  => 'ok',
    'version' => 'v1',
    'time'    => now()->toIso8601String(),
]));

Route::prefix('v1')->middleware(['throttle:api', 'force.json'])->group(function () {

    // Auth
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/user', fn (Request $request) => $request->user());
    });

    // Orders
    Route::prefix('orders')->group(function () {
        Route::get('/', [OrderController::class, 'index']);
        Route::post('/', [OrderController::class, 'store']);
        Route::get('/{order}', [OrderController::class, 'show']);
        Route::put('/{order}/status', [OrderController::class, 'updateStatus']);
    });

    // Webhook Endpoints
    Route::prefix('webhooks')->group(function () {
        Route::get('/', [WebhookEndpointController::class, 'index']);
        Route::post('/', [WebhookEndpointController::class, 'store']);
        Route::get('/{webhookEndpoint}', [WebhookEndpointController::class, 'show']);
        Route::put('/{webhookEndpoint}', [WebhookEndpointController::class, 'update']);
        Route::delete('/{webhookEndpoint}', [WebhookEndpointController::class, 'destroy']);
        Route::get('/{webhookEndpoint}/deliveries', [WebhookEndpointController::class, 'deliveries']);
        Route::post('/deliveries/{delivery}/retry', [WebhookEndpointController::class, 'retry']);
    });

    // Search
    Route::get('/search', [SearchController::class, 'orders']);

    // Integrations
    Route::prefix('integrations')->group(function () {
        Route::get('/logs', [IntegrationController::class, 'logs']);
        Route::post('/erp/orders/{order}/sync', [IntegrationController::class, 'erpSyncOrder']);
        Route::get('/erp/products', [IntegrationController::class, 'erpProducts']);
        Route::post('/shopify/import', [IntegrationController::class, 'shopifyImport']);
        Route::post('/stripe/orders/{order}/payment-intent', [IntegrationController::class, 'stripeCreateIntent']);
    });

    // Stripe webhook (no auth — Stripe calls this)
    Route::post('/stripe/webhook', [IntegrationController::class, 'stripeWebhook'])
        ->withoutMiddleware(['throttle:api']);
});
