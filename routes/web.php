<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

// ---------- الموقع العام ----------
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/book', [BookingController::class, 'create'])->name('booking.create');
Route::get('/book/slots', [BookingController::class, 'slots'])->name('booking.slots');
Route::post('/book', [BookingController::class, 'store'])->middleware('throttle:10,1')->name('booking.store');
Route::get('/appointment/{code}', [BookingController::class, 'show'])->name('booking.show');

// ---------- لوحة التحكم ----------
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [Admin\AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('admin')->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::patch('appointments/{appointment}/confirm', [Admin\DashboardController::class, 'confirm'])->name('appointments.confirm');
        Route::patch('appointments/{appointment}/cancel', [Admin\DashboardController::class, 'cancel'])->name('appointments.cancel');
        Route::delete('appointments/{appointment}', [Admin\DashboardController::class, 'destroy'])->name('appointments.destroy');
        Route::resource('doctors', Admin\DoctorController::class)->except('show');
        Route::resource('services', Admin\ServiceController::class)->except('show');
    });
});
