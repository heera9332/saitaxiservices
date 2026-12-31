<?php

use App\Http\Controllers\WebsiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WebsiteController::class, 'index'])->name('home');

Route::get('/admin/{any?}', [WebsiteController::class, 'admin'])
    ->where('any', '.*')
    ->name('admin');
