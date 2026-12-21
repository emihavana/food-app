<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\MpesaController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

// Auth (students log in with their phone number)
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// M-Pesa calls this (public, secret token in the URL, CSRF-exempt in bootstrap/app.php)
Route::post('/mpesa/callback/{token}', [MpesaController::class, 'callback'])->name('mpesa.callback');

// Students
Route::middleware('auth')->group(function () {
    Route::get('/', [MenuController::class, 'index'])->name('menu');
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/retry', [OrderController::class, 'retry'])->name('orders.retry');
    Route::delete('/orders/failed', [OrderController::class, 'clearFailed'])->name('orders.clear-failed');
    Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
});

// Admin
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/orders');

    Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders');
    Route::post('orders/verify', [Admin\OrderController::class, 'verify'])->name('orders.verify');
    Route::delete('orders/clear', [Admin\OrderController::class, 'clear'])->name('orders.clear');

    Route::resource('foods', Admin\FoodController::class)->except('show');
    Route::patch('foods/{food}/toggle', [Admin\FoodController::class, 'toggle'])->name('foods.toggle');
});