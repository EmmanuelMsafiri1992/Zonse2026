<?php

use App\Http\Controllers\Api\Mobile\AuthController as MobileAuthController;
use App\Http\Controllers\Api\V1\AppointmentController;
use App\Http\Controllers\Api\V1\ContactController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MobileController;
use App\Http\Controllers\Api\V1\RecordController;
use App\Http\Controllers\Api\V1\TaskController;
use App\Http\Controllers\Api\V1\TicketController;
use Illuminate\Support\Facades\Route;

// Mobile app authentication — public endpoints to exchange credentials for a workspace token.
Route::prefix('mobile')->name('api.mobile.')->middleware('throttle:api')->group(function () {
    Route::post('workspaces', [MobileAuthController::class, 'workspaces'])->name('workspaces');
    Route::post('token', [MobileAuthController::class, 'token'])->name('token');
    Route::delete('token', [MobileAuthController::class, 'logout'])->middleware('auth:sanctum')->name('logout');
});

// The Android and iOS apps sign in with an email and password and get a token for one workspace.
// Their bootstrap stays open on a lapsed plan so the app can say so; everything else goes through the routes below.
Route::prefix('v1/mobile')->name('api.v1.mobile.')->group(function () {
    Route::post('login', [MobileController::class, 'login'])->middleware('throttle:login')->name('login');
    Route::middleware(['auth:sanctum', 'api.workspace', 'throttle:api'])->group(function () {
        Route::get('bootstrap', [MobileController::class, 'bootstrap'])->name('bootstrap');
        Route::post('workspace', [MobileController::class, 'switchWorkspace'])->name('workspace');
        Route::post('logout', [MobileController::class, 'logout'])->name('logout');
    });
});

// Version 1. Keys are made under Settings > API & webhooks; "read" keys may only use GET.
// A workspace whose plan has lapsed gets 402 on everything but "me", the same as the web app.
Route::prefix('v1')->name('api.v1.')->middleware(['auth:sanctum', 'api.workspace', 'subscribed', 'throttle:api'])->group(function () {
    Route::middleware('abilities:read')->group(function () {
        Route::get('me', MeController::class)->name('me');

        Route::middleware('module:contacts')->group(function () {
            Route::apiResource('contacts', ContactController::class)->only(['index', 'show']);
            Route::apiResource('contacts', ContactController::class)->only(['store', 'update', 'destroy'])->middleware('abilities:write');
        });

        Route::middleware('module:tasks')->group(function () {
            Route::apiResource('tasks', TaskController::class)->only(['index', 'show']);
            Route::apiResource('tasks', TaskController::class)->only(['store', 'update', 'destroy'])->middleware('abilities:write');
        });

        Route::middleware('module:helpdesk')->group(function () {
            Route::apiResource('tickets', TicketController::class)->only(['index', 'show']);
            Route::apiResource('tickets', TicketController::class)->only(['store', 'update'])->middleware('abilities:write');
        });

        Route::middleware('module:invoicing')->group(function () {
            Route::get('payments', [InvoiceController::class, 'payments'])->name('payments.index');
            Route::apiResource('invoices', InvoiceController::class)->only(['index', 'show']);
        });

        Route::middleware('module:appointments')->group(function () {
            Route::apiResource('appointments', AppointmentController::class)->only(['index', 'show']);
        });

        Route::prefix('apps/{blueprint}/{entity}')->middleware('blueprint')->name('apps.records.')->group(function () {
            Route::get('/', [RecordController::class, 'index'])->name('index');
            Route::get('/{record}', [RecordController::class, 'show'])->whereNumber('record')->name('show');
            Route::middleware('abilities:write')->group(function () {
                Route::post('/', [RecordController::class, 'store'])->name('store');
                Route::match(['put', 'patch'], '/{record}', [RecordController::class, 'update'])->whereNumber('record')->name('update');
                Route::delete('/{record}', [RecordController::class, 'destroy'])->whereNumber('record')->name('destroy');
            });
        });
    });
});
