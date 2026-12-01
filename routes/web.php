<?php

use App\Http\Controllers\Account;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

// ---------- الموقع العام ----------
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/book/slots', [BookingController::class, 'slots'])->middleware('throttle:60,1')->name('booking.slots');

// الحجز متاح للكل: زائر (بدون حساب) أو مريض مسجّل
Route::get('/book', [BookingController::class, 'create'])->name('booking.create');
Route::post('/book', [BookingController::class, 'store'])->middleware('throttle:10,1')->name('booking.store');
Route::get('/book/thanks/{code}', [BookingController::class, 'thanks'])->middleware('signed')->name('booking.thanks');

// ---------- حسابات المرضى (تسجيل / دخول / نسيت كلمة السر) ----------
Route::middleware('guest:web')->group(function () {
    Route::get('register', [Auth\RegisterController::class, 'show'])->name('register');
    Route::post('register', [Auth\RegisterController::class, 'store'])->middleware('throttle:10,1');
    Route::get('login', [Auth\LoginController::class, 'show'])->name('login');
    Route::post('login', [Auth\LoginController::class, 'store'])->middleware('throttle:20,1');

    Route::get('forgot-password', [Auth\PasswordResetController::class, 'request'])->name('password.request');
    Route::post('forgot-password', [Auth\PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('reset-password/{token}', [Auth\PasswordResetController::class, 'form'])->name('password.reset');
    Route::post('reset-password', [Auth\PasswordResetController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
});
Route::post('logout', [Auth\LoginController::class, 'destroy'])->name('logout');

// ---------- المريض (لازم يكون مسجّل دخول) ----------
Route::middleware('patient')->group(function () {
    Route::get('/appointment/{code}', [BookingController::class, 'show'])->name('booking.show');

    Route::prefix('account')->name('account.')->group(function () {
        Route::get('/', [Account\AccountController::class, 'index'])->name('index');
        Route::patch('appointments/{appointment}/cancel', [Account\AccountController::class, 'cancel'])->name('cancel');
        Route::get('history', [Account\AccountController::class, 'history'])->name('history');
        Route::get('notifications', [Account\AccountController::class, 'notifications'])->name('notifications');
        Route::get('profile', [Account\AccountController::class, 'profile'])->name('profile');
        Route::patch('profile', [Account\AccountController::class, 'updateProfile'])->name('profile.update');
        Route::put('password', [Account\AccountController::class, 'updatePassword'])->middleware('throttle:6,1')->name('password.update');
    });
});

// ---------- بوابة موظفي العيادة ----------
// العنوان ده هو الباب الوحيد للإدارة: أي حد يفتحه يشوف صفحة دخول الموظفين،
// ومفيش أي رابط أو ذكر له في صفحات الموقع العامة.
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [Admin\AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'login'])->middleware('throttle:20,1');

    // سكرتير + صاحب العيادة
    Route::middleware('staff')->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('password', [Admin\AuthController::class, 'passwordForm'])->name('password');
        Route::put('password', [Admin\AuthController::class, 'passwordUpdate'])->middleware('throttle:6,1')->name('password.update');

        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('export', [Admin\DashboardController::class, 'export'])->middleware('throttle:10,1')->name('export');
        Route::patch('appointments/{appointment}/{action}', [Admin\DashboardController::class, 'transition'])
            ->where('action', 'confirm|reject|cancel|complete|no-show')->name('appointments.transition');

        // صاحب العيادة بس
        Route::middleware('owner')->group(function () {
            Route::delete('appointments/{appointment}', [Admin\DashboardController::class, 'destroy'])->name('appointments.destroy');
            Route::resource('doctors', Admin\DoctorController::class)->except('show');
            Route::resource('services', Admin\ServiceController::class)->except('show');
            Route::get('activity', [Admin\ActivityController::class, 'index'])->name('activity');
            Route::patch('staff/{staff}/toggle', [Admin\StaffController::class, 'toggle'])->name('staff.toggle');
            Route::resource('staff', Admin\StaffController::class)->except('show');
        });
    });
});
