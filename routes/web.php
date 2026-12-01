<?php

use App\Http\Controllers\Account;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\TrackController;
use App\Models\Setting;
use Illuminate\Support\Facades\Route;

// ---------- الموقع العام ----------
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/book/slots', [BookingController::class, 'slots'])->middleware('throttle:60,1,t12')->name('booking.slots');

// تتبع الحجز للزائر (بالكود أو بالموبايل) — محدود المحاولات ضد التخمين
Route::get('/privacy', function () {
    return view('privacy', ['policy' => Setting::get('privacy_policy', '')]);
})->name('privacy');
Route::get('/track', [TrackController::class, 'form'])->name('booking.track');
Route::post('/track', [TrackController::class, 'lookup'])->middleware('throttle:6,1,t128')->name('booking.track.lookup');
Route::get('/track/medications', [TrackController::class, 'medicationsForm'])->name('booking.track.meds');
Route::post('/track/medications', [TrackController::class, 'medicationsLookup'])->middleware('throttle:6,1,t130')->name('booking.track.meds.lookup');

// الحجز متاح للكل: زائر (بدون حساب) أو مريض مسجّل
Route::get('/book', [BookingController::class, 'create'])->name('booking.create');
Route::post('/book', [BookingController::class, 'store'])->middleware('throttle:10,1,t16')->name('booking.store');
Route::get('/book/otp', [BookingController::class, 'otpForm'])->name('booking.otp.form');
Route::post('/book/otp', [BookingController::class, 'otpVerify'])->middleware('throttle:10,1,t131')->name('booking.otp.verify');
Route::post('/book/otp/resend', [BookingController::class, 'otpResend'])->middleware('throttle:6,1,t132')->name('booking.otp.resend');
Route::get('/book/thanks/{code}', [BookingController::class, 'thanks'])->middleware('signed')->name('booking.thanks');
Route::post('/book/{code}/payment-proof', [BookingController::class, 'paymentProof'])->middleware('throttle:10,1,t18')->name('booking.proof');

// كل الأطباء (حتى المخفيين من الرئيسية)
Route::get('/doctors', [HomeController::class, 'doctors'])->name('doctors.all');

// صور مرفوعة (أفاتار/لوجو) — بتتقدم من روت، من غير symlink
Route::get('/media/avatar/{user}', [MediaController::class, 'avatar'])->middleware('throttle:120,1,t24')->name('media.avatar');
Route::get('/media/logo', [MediaController::class, 'logo'])->middleware('throttle:120,1,t25')->name('media.logo');
// حالة الأيام المتاحة لكل دكتور في صفحة الحجز (إجازة دكتور/عيادة مغلقة/مكتمل)
Route::get('/book/days', [BookingController::class, 'days'])->middleware('throttle:60,1,t27')->name('booking.days');

// ---------- حسابات المرضى (تسجيل / دخول / نسيت كلمة السر) ----------
Route::middleware('guest:web')->group(function () {
    Route::get('register', [Auth\RegisterController::class, 'show'])->name('register');
    Route::post('register', [Auth\RegisterController::class, 'store'])->middleware('throttle:10,1,t32');
    Route::get('login', [Auth\LoginController::class, 'show'])->name('login');
    Route::post('login', [Auth\LoginController::class, 'store'])->middleware('throttle:20,1,t34');

    Route::get('forgot-password', [Auth\PasswordResetController::class, 'request'])->name('password.request');
    Route::post('forgot-password', [Auth\PasswordResetController::class, 'email'])->middleware('throttle:5,1,t37')->name('password.email');
    Route::get('reset-password/{token}', [Auth\PasswordResetController::class, 'form'])->name('password.reset');
    Route::post('reset-password', [Auth\PasswordResetController::class, 'update'])->middleware('throttle:10,1,t39')->name('password.update');
});
Route::post('logout', [Auth\LoginController::class, 'destroy'])->name('logout');

// ---------- المريض (لازم يكون مسجّل دخول) ----------
Route::middleware('patient')->group(function () {
    Route::get('/appointment/{code}', [BookingController::class, 'show'])->name('booking.show');

    Route::prefix('account')->name('account.')->group(function () {
        Route::get('/', [Account\AccountController::class, 'index'])->name('index');
        Route::patch('appointments/{appointment}/cancel', [Account\AccountController::class, 'cancel'])->name('cancel');
        Route::get('appointments/{appointment}/reschedule', [Account\AccountController::class, 'rescheduleForm'])->name('reschedule.form');
        Route::put('appointments/{appointment}/reschedule', [Account\AccountController::class, 'rescheduleUpdate'])->middleware('throttle:10,1,t51')->name('reschedule.update');
        Route::get('history', [Account\AccountController::class, 'history'])->name('history');
        Route::get('appointments/{appointment}/prescription', [Account\AccountController::class, 'prescription'])->name('prescription');
        Route::get('notifications', [Account\AccountController::class, 'notifications'])->name('notifications');
        Route::get('profile', [Account\AccountController::class, 'profile'])->name('profile');
        Route::patch('profile', [Account\AccountController::class, 'updateProfile'])->name('profile.update');
        Route::put('password', [Account\AccountController::class, 'updatePassword'])->middleware('throttle:6,1,t56')->name('password.update');
    });
});

// ---------- بوابة موظفي العيادة ----------
// العنوان ده هو الباب الوحيد للإدارة: أي حد يفتحه يشوف صفحة دخول الموظفين،
// ومفيش أي رابط أو ذكر له في صفحات الموقع العامة.
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [Admin\AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'login'])->middleware('throttle:20,1,t65');

    // خطوة التحقق بخطوتين: بعد كلمة السر الصح وقبل الدخول الكامل
    Route::get('two-factor', [Admin\TwoFactorController::class, 'challenge'])->name('2fa.challenge');
    Route::post('two-factor', [Admin\TwoFactorController::class, 'verify'])->middleware('throttle:10,1,t69')->name('2fa.verify');

    // كل الموظفين: سكرتير + دكتور + مدير + صاحب العيادة
    Route::middleware('staff')->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('password', [Admin\AuthController::class, 'passwordForm'])->name('password');
        // الصورة الشخصية: صاحب العيادة بس اللي يغيّر صورته لنفسه من هنا — الباقي صورهم من صفحة الموظفين
        Route::put('avatar', [Admin\AuthController::class, 'avatarUpdate'])->middleware(['throttle:10,1,t76', 'owner'])->name('avatar.update');
        Route::delete('avatar', [Admin\AuthController::class, 'avatarDelete'])->middleware('owner')->name('avatar.delete');
        Route::get('calendar', [Admin\CalendarController::class, 'index'])->name('calendar');
        Route::get('notifications', [Admin\NotificationController::class, 'index'])->name('notifications.index');
        Route::get('notifications/{id}/open', [Admin\NotificationController::class, 'open'])->name('notifications.open');
        Route::post('notifications/read-all', [Admin\NotificationController::class, 'readAll'])->middleware('throttle:30,1,t94')->name('notifications.read-all');
        // الحجز من الاستقبال: سكرتير/مدير/مالك بس — الدكتور ممنوع (403)
        Route::get('bookings/create', [Admin\ReceptionBookingController::class, 'create'])->middleware('role:owner,admin,secretary')->name('bookings.create');
        Route::post('bookings', [Admin\ReceptionBookingController::class, 'store'])->middleware(['role:owner,admin,secretary', 'throttle:20,1,t93'])->name('bookings.store');
        Route::patch('appointments/{appointment}/staff-notes', [Admin\DashboardController::class, 'staffNotes'])->name('appointments.staff-notes');
        // الروشتة: الدكتور (على حجوزاته) أو المالك عرض-فقط بالإعداد — الفحص التفصيلي جوه الكنترولر
        Route::get('appointments/{appointment}/prescription', [Admin\PrescriptionController::class, 'edit'])->name('appointments.prescription');
        Route::post('appointments/{appointment}/prescription', [Admin\PrescriptionController::class, 'store'])->middleware('throttle:20,1,t129')->name('appointments.prescription.store');
        Route::get('waitlist', [Admin\WaitlistController::class, 'index'])->name('waitlist.index');
        Route::post('waitlist', [Admin\WaitlistController::class, 'store'])->name('waitlist.store');
        Route::patch('waitlist/{entry}', [Admin\WaitlistController::class, 'update'])->name('waitlist.update');
        Route::delete('waitlist/{entry}', [Admin\WaitlistController::class, 'destroy'])->middleware('throttle:20,1,t127')->name('waitlist.destroy');
        Route::get('appointments/{appointment}/slip', [Admin\DashboardController::class, 'slip'])->name('appointments.slip');
        Route::get('appointments/{appointment}/receipt', [Admin\DashboardController::class, 'receipt'])->name('appointments.receipt');
        Route::put('password', [Admin\AuthController::class, 'passwordUpdate'])->middleware('throttle:6,1,t79')->name('password.update');

        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('export', [Admin\DashboardController::class, 'export'])->middleware('throttle:10,1,t82')->name('export');
        Route::get('appointments/{appointment}', [Admin\DashboardController::class, 'show'])->name('appointments.show');
        Route::patch('appointments/{appointment}/{action}', [Admin\DashboardController::class, 'transition'])
            ->where('action', 'confirm|reject|cancel|complete|no-show')->name('appointments.transition');
        Route::get('appointments/{appointment}/reschedule', [Admin\RescheduleController::class, 'form'])->name('appointments.reschedule.form');
        Route::put('appointments/{appointment}/reschedule', [Admin\RescheduleController::class, 'update'])->middleware('throttle:10,1,t87')->name('appointments.reschedule.update');
        Route::post('appointments/{appointment}/payments', [Admin\PaymentController::class, 'store'])->middleware('throttle:20,1,t88')->name('appointments.payments.store');

        // جدول الدكتور: المدير/المالك لأي دكتور، والدكتور لنفسه بس (الفحص جوه الكنترولر)
        Route::get('doctors/{doctor}/schedule', [Admin\ScheduleController::class, 'show'])->name('schedule.show');
        Route::post('doctors/{doctor}/breaks', [Admin\ScheduleController::class, 'addBreak'])->name('schedule.breaks.add');
        Route::delete('doctors/{doctor}/breaks/{break}', [Admin\ScheduleController::class, 'deleteBreak'])->name('schedule.breaks.delete');
        Route::post('doctors/{doctor}/leaves', [Admin\ScheduleController::class, 'addLeave'])->name('schedule.leaves.add');
        Route::delete('doctors/{doctor}/leaves/{leave}', [Admin\ScheduleController::class, 'deleteLeave'])->name('schedule.leaves.delete');
        Route::post('doctors/{doctor}/exceptions', [Admin\ScheduleController::class, 'addException'])->name('schedule.exceptions.add');
        Route::delete('doctors/{doctor}/exceptions/{exception}', [Admin\ScheduleController::class, 'deleteException'])->name('schedule.exceptions.delete');

        // التحقق بخطوتين: إعداد وتفعيل وتعطيل
        Route::get('security/two-factor', [Admin\TwoFactorController::class, 'show'])->name('2fa');
        Route::post('security/two-factor/enable', [Admin\TwoFactorController::class, 'enable'])->middleware('throttle:10,1,t101')->name('2fa.enable');
        Route::post('security/two-factor/disable', [Admin\TwoFactorController::class, 'disable'])->middleware('throttle:10,1,t102')->name('2fa.disable');

        // مدير أو صاحب العيادة
        Route::middleware('role:owner,admin')->group(function () {
            Route::resource('doctors', Admin\DoctorController::class)->except('show');
            Route::resource('services', Admin\ServiceController::class)->except('show');
            Route::resource('specialties', Admin\SpecialtyController::class)->except('show');
            Route::patch('doctors/{doctor}/toggle-bookings', [Admin\DoctorController::class, 'toggleBookings'])->name('doctors.toggle-bookings');
            Route::patch('staff/{staff}/toggle', [Admin\StaffController::class, 'toggle'])->name('staff.toggle');
            Route::post('staff/{staff}/reset-2fa', [Admin\StaffController::class, 'resetTwoFactor'])->name('staff.reset-2fa');
            Route::resource('staff', Admin\StaffController::class)->except('show');
            Route::get('settings', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
            Route::post('settings/logo', [Admin\SettingsController::class, 'logoUpdate'])->middleware('throttle:10,1,t114')->name('settings.logo');
            Route::delete('settings/logo', [Admin\SettingsController::class, 'logoDelete'])->name('settings.logo.delete');
            Route::get('reports', [Admin\ReportController::class, 'index'])->name('reports.index');
            Route::get('reports/export', [Admin\ReportController::class, 'export'])->middleware('throttle:10,1,t117')->name('reports.export');
        });

        // صاحب العيادة بس
        Route::middleware('owner')->group(function () {
            Route::put('staff/{staff}/avatar', [Admin\StaffController::class, 'avatarUpdate'])->middleware('throttle:10,1,t122')->name('staff.avatar.update');
            Route::delete('staff/{staff}/avatar', [Admin\StaffController::class, 'avatarDelete'])->name('staff.avatar.delete');
            Route::delete('appointments/{appointment}', [Admin\DashboardController::class, 'destroy'])->name('appointments.destroy');
            Route::get('backups', [Admin\BackupController::class, 'index'])->name('backups.index');
            Route::post('backups', [Admin\BackupController::class, 'store'])->middleware('throttle:6,1,t125')->name('backups.store');
            Route::get('backups/{filename}/download', [Admin\BackupController::class, 'download'])->name('backups.download');
            Route::post('backups/restore', [Admin\BackupController::class, 'restore'])->middleware('throttle:6,1,t126')->name('backups.restore');
            Route::delete('backups/{filename}', [Admin\BackupController::class, 'destroy'])->name('backups.destroy');
            Route::get('activity', [Admin\ActivityController::class, 'index'])->name('activity');
        });
    });
});
