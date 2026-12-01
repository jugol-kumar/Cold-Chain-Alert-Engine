<?php

use App\Http\Controllers\AlertRuleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SensorController;
use App\Http\Controllers\SensorReadingController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WebhookDeliveryController;
use App\Http\Controllers\WebhookEndpointController;
use App\Http\Middleware\AuthenticateSensorKey;
use App\Http\Middleware\ResolvedTenantMiddleware;
use App\Models\Alert;
use App\Models\AlertRule;
use App\Models\Sensor;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    Route::middleware('throttle:5,1')->group(function () {
        Route::post('/tenants', [TenantController::class, 'store']);
        Route::post('login', [AuthController::class, 'login']);
    });

    Route::post('/readings', [SensorReadingController::class, 'store'])->middleware(['throttle:readings', AuthenticateSensorKey::class]);

    Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {

        Route::get('/user', fn(Request $request) => $request->user());
        Route::post('logout', [AuthController::class, 'logout']);

        Route::middleware(ResolvedTenantMiddleware::class)->group(function () {
            Route::get('/tenants', [TenantController::class, 'index'])->can('viewAny', Tenant::class);
            Route::get('/tenants/{tenant}', [TenantController::class, 'show'])->whereNumber('tenant')->can('view', 'tenant');
            Route::patch('/tenants/{tenant}', [TenantController::class, 'update'])->whereNumber('tenant')->can('update', 'tenant');
            Route::delete('/tenants/{tenant}', [TenantController::class, 'destroy'])->whereNumber('tenant')->can('delete', 'tenant');

            Route::get('/users', [UserController::class, 'index'])->can('viewAny', User::class);
            ROute::post('/users', [UserController::class, 'store'])->can('create', User::class);
            Route::get('/users/{user}', [UserController::class, 'show'])->can('view', 'user');
            Route::patch('/users/{user}', [UserController::class, 'update'])->can('update', 'user');
            Route::delete('/users/{user}', [UserController::class, 'destroy'])->can('delete', 'user');

            Route::get('/sensors', [SensorController::class, 'index'])->can('viewAny', Sensor::class);
            Route::post('/sensors', [SensorController::class, 'store'])->can('create', Sensor::class);
            Route::get('/sensors/{sensor}', [SensorController::class, 'show'])->can('view', 'sensor');
            Route::patch('/sensors/{sensor}', [SensorController::class, 'update'])->can('update', 'sensor');
            Route::delete('/sensors/{sensor}', [SensorController::class, 'destroy'])->can('delete', 'sensor');

            Route::get('/alert-rules', [AlertRuleController::class, 'index'])->can('viewAny', AlertRule::class);
            Route::post('/alert-rules', [AlertRuleController::class, 'store'])->can('create', AlertRule::class);
            Route::get('/alert-rules/{alertRule}', [AlertRuleController::class, 'show'])->can('view', 'alertRule');
            Route::patch('/alert-rules/{alertRule}', [AlertRuleController::class, 'update'])->can('update', 'alertRule');
            Route::delete('/alert-rules/{alertRule}', [AlertRuleController::class, 'destroy'])->can('delete', 'alertRule');

            Route::get('/webhook-endpoints', [WebhookEndpointController::class, 'index'])->can('viewAny', WebhookEndpoint::class);
            Route::post('/webhook-endpoints', [WebhookEndpointController::class, 'store'])->can('create', WebhookEndpoint::class);
            Route::get('/webhook-endpoints/{webhookEndpoint}', [WebhookEndpointController::class, 'show'])->can('view', 'webhookEndpoint');
            Route::patch('/webhook-endpoints/{webhookEndpoint}', [WebhookEndpointController::class, 'update'])->can('update', 'webhookEndpoint');
            Route::delete('/webhook-endpoints/{webhookEndpoint}', [WebhookEndpointController::class, 'destroy'])->can('delete', 'webhookEndpoint');

            Route::post('/webhook-deliveries/{webhookDelivery}/resend', [WebhookDeliveryController::class, 'resend'])->can('resend', 'webhookDelivery');

            Route::get('/alerts', [ReportController::class, 'alerts'])->can('viewAny', Alert::class);
            Route::get('/sensor-status', [ReportController::class, 'sensorStatus'])->can('viewAny', Sensor::class);
            Route::get('/sensors/{sensor}/readings', [ReportController::class, 'readings'])->can('view', 'sensor');
            Route::get('/webhook-delivery-logs', [ReportController::class, 'deliveryLogs'])->can('viewAny', WebhookDelivery::class);
        });
    });
});
