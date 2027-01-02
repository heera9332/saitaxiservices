<?php

use App\Http\Controllers\Api\Admin\AuthController;
use App\Http\Controllers\Api\Admin\BookingController;
use App\Http\Controllers\Api\Admin\CarController;
use App\Http\Controllers\Api\Admin\CategoryController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\GlobalSettingsController;
use App\Http\Controllers\Api\Admin\MediaController;
use App\Http\Controllers\Api\Admin\OrderController;
use App\Http\Controllers\Api\Admin\PaymentSettingsController;
use App\Http\Controllers\Api\Admin\PostController;
use App\Http\Controllers\Api\Admin\ThemeSettingsController;
use App\Http\Controllers\Api\Admin\TourManagementController;
use App\Http\Controllers\Api\Admin\TourPackageController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\CheckoutController as PublicCheckoutController;
use App\Http\Controllers\Api\PasswordController;
use App\Http\Controllers\Api\PublicController;
use Illuminate\Support\Facades\Route;

Route::prefix('public')->name('api.public.')->group(function (): void {
    Route::post('/signup', [AuthController::class, 'signup'])->middleware('throttle:5,1,signup')->name('signup');
    Route::post('/forgot-password', [PasswordController::class, 'forgot'])->middleware('throttle:5,1')->name('password.email');
    Route::post('/reset-password', [PasswordController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
    Route::get('/config', [PublicController::class, 'config'])->name('config');
    Route::post('/bookings', [PublicController::class, 'storeBooking'])->name('bookings.store');
    Route::get('/bookings/{bookingNo}', [PublicController::class, 'trackBooking'])->name('bookings.track');
    Route::post('/checkout', [PublicCheckoutController::class, 'store'])->middleware('throttle:20,1')->name('checkout.store');
    Route::post('/checkout/razorpay/verify', [PublicCheckoutController::class, 'verifyRazorpay'])->middleware('throttle:20,1')->name('checkout.razorpay.verify');
    Route::post('/checkout/razorpay/fail', [PublicCheckoutController::class, 'failRazorpay'])->middleware('throttle:20,1')->name('checkout.razorpay.fail');
    Route::post('/webhooks/razorpay', [PublicCheckoutController::class, 'razorpayWebhook'])->name('webhooks.razorpay');
});

Route::prefix('admin')->name('api.admin.')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login'])->name('login');

    Route::middleware(['auth:sanctum', 'staff'])->group(function (): void {
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/bookings/options', [BookingController::class, 'options'])->name('bookings.options');
        Route::apiResource('bookings', BookingController::class);
        Route::apiResource('orders', OrderController::class)->except(['store']);
        Route::post('/orders/{order}/notes', [OrderController::class, 'storeNote'])->name('orders.notes.store');
        Route::apiResource('media', MediaController::class)->parameters(['media' => 'media']);
        Route::apiResource('users', UserController::class)->middleware('can:manage-users');
        Route::apiResource('cars', CarController::class);
        Route::apiResource('tour-packages', TourPackageController::class);
        Route::apiResource('tour-management', TourManagementController::class);
        Route::apiResource('categories', CategoryController::class);
        Route::apiResource('posts', PostController::class);

        Route::get('/settings/global', [GlobalSettingsController::class, 'show'])->name('global.show');
        Route::put('/settings/global', [GlobalSettingsController::class, 'update'])->name('global.update');

        Route::get('/settings/payments', [PaymentSettingsController::class, 'show'])->name('payments.show');
        Route::put('/settings/payments', [PaymentSettingsController::class, 'update'])->name('payments.update');

        Route::get('/settings/theme', [ThemeSettingsController::class, 'show'])->name('theme.show');
        Route::put('/settings/theme/{scope}', [ThemeSettingsController::class, 'update'])->name('theme.update');
        Route::post('/settings/theme/{scope}/reset', [ThemeSettingsController::class, 'reset'])->name('theme.reset');
    });
});
