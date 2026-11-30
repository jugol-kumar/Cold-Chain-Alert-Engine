<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\ResolvedTenantMiddleware;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function () {

    Route::post('/tenants', [TenantController::class, 'store'])->middleware('throttle:5,1');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');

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
        });
    });
});
