<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CheckpointController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FaceController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| BantayPass Pass Desk routes
|--------------------------------------------------------------------------
| Everything except the sign-in page sits behind the "auth" middleware.
| Admin-only areas also pass the "can:admin" gate (AppServiceProvider).
*/

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Record Sale + Sales History (all staff)
    Route::resource('sales', SaleController::class)->only(['index', 'create', 'store', 'show']);

    // Visitors: all staff may list, view (masked) and register
    Route::resource('customers', CustomerController::class)->only(['index', 'create', 'store', 'show']);

    // Lobby checkpoint
    Route::prefix('checkpoint')->name('checkpoint.')->group(function () {
        Route::get('/', [CheckpointController::class, 'index'])->name('index');
        Route::post('/verify', [CheckpointController::class, 'verify'])->middleware('throttle:30,1')->name('verify');
        Route::get('/result', [CheckpointController::class, 'result'])->name('result');
        Route::post('/check-in', [CheckpointController::class, 'checkIn'])->name('check-in');
        Route::post('/passes/{pass}/check-out', [CheckpointController::class, 'checkOut'])->name('check-out');
        Route::post('/passes/{pass}/revoke', [CheckpointController::class, 'revoke'])->name('revoke');
        Route::get('/passes/{pass}/face', [FaceController::class, 'verifyCreate'])->name('face');
        Route::post('/passes/{pass}/face', [FaceController::class, 'verifyStore'])->middleware('throttle:20,1')->name('face.verify');
    });

    // Opt-in face enrollment (consent recorded)
    Route::get('/customers/{customer}/face', [FaceController::class, 'enrollCreate'])->name('face.enroll');
    Route::post('/customers/{customer}/face', [FaceController::class, 'enrollStore'])->middleware('throttle:20,1')->name('face.enroll.store');
    Route::delete('/customers/{customer}/face', [FaceController::class, 'destroy'])->name('face.destroy');

    // Admin (property manager) only
    Route::middleware('can:admin')->group(function () {
        Route::resource('customers', CustomerController::class)->only(['edit', 'update', 'destroy']);

        Route::resource('products', ProductController::class)->except(['show']);
        Route::patch('/products/{product}/restore', [ProductController::class, 'restore'])->name('products.restore');

        Route::resource('users', UserController::class)->except(['show']);

        Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit.index');
        Route::post('/audit-log/verify', [AuditLogController::class, 'verify'])->name('audit.verify');
        Route::get('/audit-log/checkpoint', [AuditLogController::class, 'checkpoint'])->name('audit.checkpoint');
    });
});
