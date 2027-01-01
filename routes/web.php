<?php

use App\Http\Controllers\WebsiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WebsiteController::class, 'index'])->name('home');

Route::get('/admin/forgot-password', [WebsiteController::class, 'admin'])->name('password.request');
Route::get('/admin/reset-password', [WebsiteController::class, 'admin'])->name('password.reset');

Route::get('/admin/{any?}', [WebsiteController::class, 'admin'])
    ->where('any', '.*')
    ->name('admin');
