<?php

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\WebsiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WebsiteController::class, 'index'])->name('home');
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::get('/checkout/order-received/{orderNumber}', [CheckoutController::class, 'received'])->name('checkout.received');

Route::redirect('/admin/sigin', '/admin/signin');
Route::redirect('/admin/singup', '/admin/signup');
Route::get('/admin/signin', [WebsiteController::class, 'admin'])->name('login');
Route::get('/admin/signup', [WebsiteController::class, 'admin'])->name('register');
Route::get('/admin/forgot-password', [WebsiteController::class, 'admin'])->name('password.request');
Route::get('/admin/reset-password', [WebsiteController::class, 'admin'])->name('password.reset');

Route::get('/admin/{any?}', [WebsiteController::class, 'admin'])
    ->where('any', '.*')
    ->name('admin');

Route::get('/post/{slug}', [WebsiteController::class, 'post'])->name('posts.show');
Route::get('/{slug}', [WebsiteController::class, 'post'])->where('slug', '[a-zA-Z0-9_-]+')->name('content.show');
