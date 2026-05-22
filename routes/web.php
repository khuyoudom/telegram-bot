<?php

use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Admin Dashboard Routes
Route::prefix('admin')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
    Route::post('/users/{id}/toggle-status', [DashboardController::class, 'toggleUserStatus'])->name('admin.users.toggle');
    Route::post('/payments/{id}/verify', [DashboardController::class, 'verifyPayment'])->name('admin.payments.verify');
    Route::post('/services/{id}/update', [DashboardController::class, 'updateService'])->name('admin.services.update');
});
