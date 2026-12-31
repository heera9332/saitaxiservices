<?php

use App\Http\Controllers\Api\Admin\AuthController;
use App\Http\Controllers\Api\Admin\BookingController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\DriverController;
use App\Http\Controllers\Api\Admin\ThemeSettingsController;
use App\Http\Controllers\Api\Admin\VehicleTypeController;
use App\Http\Controllers\Api\PublicController;
use Illuminate\Support\Facades\Route;

Route::prefix('public')->name('api.public.')->group(function (): void {
    Route::get('/config', [PublicController::class, 'config'])->name('config');
    Route::post('/bookings', [PublicController::class, 'storeBooking'])->name('bookings.store');
    Route::get('/bookings/{bookingCode}', [PublicController::class, 'trackBooking'])->name('bookings.track');
});

Route::prefix('admin')->name('api.admin.')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login'])->name('login');

    Route::middleware(['auth:sanctum', 'staff'])->group(function (): void {
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::apiResource('bookings', BookingController::class);
        Route::apiResource('drivers', DriverController::class);
        Route::apiResource('vehicle-types', VehicleTypeController::class);

        Route::get('/settings/theme', [ThemeSettingsController::class, 'show'])->name('theme.show');
        Route::put('/settings/theme/{scope}', [ThemeSettingsController::class, 'update'])->name('theme.update');
        Route::post('/settings/theme/{scope}/reset', [ThemeSettingsController::class, 'reset'])->name('theme.reset');
    });
});
