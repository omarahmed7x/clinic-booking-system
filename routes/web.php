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

// ---------- Public site ----------
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/book/slots', [BookingController::class, 'slots'])->middleware('throttle:60,1,t12')->name('booking.slots');
// v53: check the previous examination code for a re-examination (returns the original doctor only, no contact details)
Route::get('/book/reexam', [BookingController::class, 'reexamCheck'])->middleware('throttle:20,1,t157')->name('booking.reexam');

// Guest booking tracking (by code or mobile), rate limited against guessing
Route::get('/privacy', function () {
    return view('privacy', ['policy' => Setting::get('privacy_policy', '')]);
})->name('privacy');
Route::get('/track', [TrackController::class, 'form'])->name('booking.track');
Route::post('/track', [TrackController::class, 'lookup'])->middleware('throttle:6,1,t128')->name('booking.track.lookup');
Route::get('/track/medications', [TrackController::class, 'medicationsForm'])->middleware('prescriptions:read')->name('booking.track.meds');
Route::post('/track/medications', [TrackController::class, 'medicationsLookup'])->middleware(['prescriptions:read', 'throttle:6,1,t130'])->name('booking.track.meds.lookup');
// Prescription image for a guest: a temporary signed link created after the code and mobile check
Route::get('/track/medications/attachment/{appointment}', [TrackController::class, 'medicationAttachment'])->middleware(['prescriptions:read', 'signed', 'throttle:30,1,t135'])->name('booking.track.meds.attachment');

// Booking is open to everyone: a guest (no account) or a registered patient
Route::get('/book', [BookingController::class, 'create'])->name('booking.create');
Route::post('/book', [BookingController::class, 'store'])->middleware('throttle:10,1,t16')->name('booking.store');
Route::get('/book/otp', [BookingController::class, 'otpForm'])->name('booking.otp.form');
Route::post('/book/otp', [BookingController::class, 'otpVerify'])->middleware('throttle:10,1,t131')->name('booking.otp.verify');
Route::post('/book/otp/resend', [BookingController::class, 'otpResend'])->middleware('throttle:6,1,t132')->name('booking.otp.resend');
Route::get('/book/thanks/{code}', [BookingController::class, 'thanks'])->middleware('signed')->name('booking.thanks');

// Every doctor (including those hidden from the home page)
Route::get('/doctors/{doctor}', [HomeController::class, 'doctor'])->whereNumber('doctor')->name('doctors.show');
Route::get('/robots.txt', function () {
    $body = "User-agent: *\nDisallow: /admin\nDisallow: /track\nDisallow: /account\nDisallow: /book/thanks\nDisallow: /media/\n\nSitemap: ".url('/sitemap.xml')."\n";

    return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
})->name('robots');
Route::get('/sitemap.xml', [HomeController::class, 'sitemap'])->name('sitemap');

// Uploaded images (avatar / logo), served by a route instead of a symlink
Route::get('/media/avatar/{user}', [MediaController::class, 'avatar'])->middleware('throttle:120,1,t24')->name('media.avatar');
Route::get('/media/logo', [MediaController::class, 'logo'])->middleware('throttle:120,1,t25')->name('media.logo');
// Availability of each doctor's days on the booking page (doctor leave, clinic closed, full)
Route::get('/book/days', [BookingController::class, 'days'])->middleware('throttle:60,1,t27')->name('booking.days');

// ---------- Patient accounts (register / sign in / forgot password) ----------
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

// ---------- Patient (must be signed in) ----------
Route::middleware('patient')->group(function () {
    Route::get('/appointment/{code}', [BookingController::class, 'show'])->name('booking.show');

    Route::prefix('account')->name('account.')->group(function () {
        Route::get('/', [Account\AccountController::class, 'index'])->name('index');
        Route::patch('appointments/{appointment}/cancel', [Account\AccountController::class, 'cancel'])->name('cancel');
        Route::get('appointments/{appointment}/reschedule', [Account\AccountController::class, 'rescheduleForm'])->name('reschedule.form');
        Route::put('appointments/{appointment}/reschedule', [Account\AccountController::class, 'rescheduleUpdate'])->middleware('throttle:10,1,t51')->name('reschedule.update');
        Route::get('history', [Account\AccountController::class, 'history'])->name('history');
        Route::get('appointments/{appointment}/prescription', [Account\AccountController::class, 'prescription'])->middleware('prescriptions:read')->name('prescription');
        Route::get('appointments/{appointment}/prescription/attachment', [Account\AccountController::class, 'prescriptionAttachment'])->middleware('prescriptions:read')->name('prescription.attachment');
        Route::get('notifications', [Account\AccountController::class, 'notifications'])->name('notifications');
        Route::get('profile', [Account\AccountController::class, 'profile'])->name('profile');
        Route::patch('profile', [Account\AccountController::class, 'updateProfile'])->name('profile.update');
        Route::put('password', [Account\AccountController::class, 'updatePassword'])->middleware('throttle:6,1,t56')->name('password.update');
    });
});

// ---------- Clinic staff area ----------
// This prefix is the only way into the staff area: anyone who opens it sees the staff login,
// and no public page links to it or mentions it.
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [Admin\AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'login'])->middleware('throttle:20,1,t65');

    // Two-factor step: after the correct password and before the full session
    Route::get('two-factor', [Admin\TwoFactorController::class, 'challenge'])->name('2fa.challenge');
    Route::post('two-factor', [Admin\TwoFactorController::class, 'verify'])->middleware('throttle:10,1,t69')->name('2fa.verify');

    // Every staff role: secretary, doctor, manager and clinic owner
    Route::middleware('staff')->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('password', [Admin\AuthController::class, 'passwordForm'])->name('password');
        // Profile photo: only the owner changes their own from here; everyone else's is set from the staff page
        Route::put('avatar', [Admin\AuthController::class, 'avatarUpdate'])->middleware(['throttle:10,1,t76', 'owner'])->name('avatar.update');
        Route::delete('avatar', [Admin\AuthController::class, 'avatarDelete'])->middleware('owner')->name('avatar.delete');
        Route::get('calendar', [Admin\CalendarController::class, 'index'])->name('calendar');
        Route::get('notifications', [Admin\NotificationController::class, 'index'])->name('notifications.index');
        Route::get('notifications/{id}/open', [Admin\NotificationController::class, 'open'])->name('notifications.open');
        Route::post('notifications/read-all', [Admin\NotificationController::class, 'readAll'])->middleware('throttle:30,1,t94')->name('notifications.read-all');
        // Booking from reception: secretary, manager or owner only. Doctors are refused (403)
        Route::get('bookings/create', [Admin\ReceptionBookingController::class, 'create'])->middleware('role:owner,admin,secretary')->name('bookings.create');
        Route::post('bookings', [Admin\ReceptionBookingController::class, 'store'])->middleware(['role:owner,admin,secretary', 'throttle:20,1,t93'])->name('bookings.store');
        Route::patch('appointments/{appointment}/staff-notes', [Admin\DashboardController::class, 'staffNotes'])->name('appointments.staff-notes');
        // Prescription: the doctor (on their own appointments) or the owner read-only depending on settings. The detailed check is in the controller
        // Rx-2: prescription desk for reception (status only) plus doctor requests
        Route::get('appointments/{appointment}/rx-desk', [Admin\PrescriptionDeskController::class, 'show'])->middleware(['prescriptions:read', 'throttle:60,1,t141'])->name('appointments.rx-desk');
        Route::post('appointments/{appointment}/rx-desk/deliver', [Admin\PrescriptionDeskController::class, 'deliver'])->middleware(['prescriptions:read', 'throttle:20,1,t142'])->name('appointments.rx-desk.deliver');
        Route::post('appointments/{appointment}/rx-desk/request', [Admin\PrescriptionDeskController::class, 'requestRx'])->middleware(['prescriptions:write', 'throttle:10,1,t143'])->name('appointments.rx-desk.request');
        // v49: the prescription uses the patient page layout. The decision is in the controller (owner, doctor or reception depending on settings)
        Route::get('appointments/{appointment}/rx-view', [Admin\PrescriptionViewController::class, 'show'])->middleware(['prescriptions:read', 'throttle:60,1,t156'])->name('appointments.rx-view');
        Route::post('rx-requests/{rxRequest}/cancel', [Admin\PrescriptionDeskController::class, 'cancelRequest'])->middleware('throttle:20,1,t144')->name('rx-requests.cancel');
        Route::get('appointments/{appointment}/prescription', [Admin\PrescriptionController::class, 'edit'])->middleware('prescriptions:read')->name('appointments.prescription');
        Route::post('appointments/{appointment}/prescription', [Admin\PrescriptionController::class, 'store'])->middleware(['prescriptions:write', 'throttle:20,1,t129'])->name('appointments.prescription.store');
        // Handwritten prescription image: upload and scan for the doctor, view for whoever may see the prescription
        Route::post('appointments/{appointment}/prescription/attachment', [Admin\PrescriptionController::class, 'uploadAttachment'])->middleware(['prescriptions:write', 'throttle:10,1,t133'])->name('appointments.prescription.attachment.upload');
        Route::delete('appointments/{appointment}/prescription/attachment', [Admin\PrescriptionController::class, 'deleteAttachment'])->middleware(['prescriptions:write', 'throttle:10,1,t134'])->name('appointments.prescription.attachment.delete');
        Route::get('appointments/{appointment}/prescription/attachment', [Admin\PrescriptionController::class, 'attachment'])->middleware('prescriptions:read')->name('appointments.prescription.attachment');
        Route::get('appointments/{appointment}/slip', [Admin\DashboardController::class, 'slip'])->name('appointments.slip');
        Route::put('password', [Admin\AuthController::class, 'passwordUpdate'])->middleware('throttle:6,1,t79')->name('password.update');

        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('export', [Admin\DashboardController::class, 'export'])->middleware('throttle:10,1,t82')->name('export');
        Route::get('appointments/{appointment}', [Admin\DashboardController::class, 'show'])->name('appointments.show');
        Route::get('appointments/{appointment}/panel/{panel}', [Admin\DashboardController::class, 'panel'])->where('panel', 'details|reschedule')->middleware('throttle:120,1,t140')->name('appointments.panel');
        Route::patch('appointments/{appointment}/close-case', [Admin\DashboardController::class, 'closeCase'])->middleware('throttle:20,1,t153')->name('appointments.close-case');
        Route::patch('appointments/{appointment}/{action}', [Admin\DashboardController::class, 'transition'])
            ->where('action', 'confirm|reject|cancel|complete|no-show')->name('appointments.transition');
        Route::get('appointments/{appointment}/reschedule', [Admin\RescheduleController::class, 'form'])->name('appointments.reschedule.form');
        Route::put('appointments/{appointment}/reschedule', [Admin\RescheduleController::class, 'update'])->middleware('throttle:10,1,t87')->name('appointments.reschedule.update');

        // Doctor schedule: manager or owner for any doctor, a doctor for themselves only (checked in the controller)
        Route::get('doctors/{doctor}/schedule', [Admin\ScheduleController::class, 'show'])->name('schedule.show');
        Route::put('doctors/{doctor}/hours', [Admin\ScheduleController::class, 'updateHours'])->middleware('throttle:30,1,t151')->name('schedule.hours.update');
        Route::put('doctors/{doctor}/schedule-lock', [Admin\ScheduleController::class, 'toggleLock'])->middleware('throttle:20,1,t152')->name('schedule.lock');
        Route::put('doctors/{doctor}/leaves/{leave}', [Admin\ScheduleController::class, 'updateLeave'])->middleware('throttle:30,1,t154')->name('schedule.leaves.update');
        Route::post('doctors/{doctor}/breaks', [Admin\ScheduleController::class, 'addBreak'])->name('schedule.breaks.add');
        Route::delete('doctors/{doctor}/breaks/{break}', [Admin\ScheduleController::class, 'deleteBreak'])->name('schedule.breaks.delete');
        Route::post('doctors/{doctor}/leaves', [Admin\ScheduleController::class, 'addLeave'])->name('schedule.leaves.add');
        Route::delete('doctors/{doctor}/leaves/{leave}', [Admin\ScheduleController::class, 'deleteLeave'])->name('schedule.leaves.delete');
        Route::post('doctors/{doctor}/exceptions', [Admin\ScheduleController::class, 'addException'])->name('schedule.exceptions.add');
        Route::delete('doctors/{doctor}/exceptions/{exception}', [Admin\ScheduleController::class, 'deleteException'])->name('schedule.exceptions.delete');

        // Two-factor: set up, enable and disable
        Route::get('security/two-factor', [Admin\TwoFactorController::class, 'show'])->name('2fa');
        Route::post('security/two-factor/enable', [Admin\TwoFactorController::class, 'enable'])->middleware('throttle:10,1,t101')->name('2fa.enable');
        Route::post('security/two-factor/recovery', [Admin\TwoFactorController::class, 'regenerate'])->middleware('throttle:5,1,t137')->name('2fa.recovery');
        Route::post('security/two-factor/disable', [Admin\TwoFactorController::class, 'disable'])->middleware('throttle:10,1,t102')->name('2fa.disable');

        // Manager or clinic owner
        Route::middleware('role:owner,admin')->group(function () {
            Route::resource('doctors', Admin\DoctorController::class)->except('show');
            Route::resource('services', Admin\ServiceController::class)->except('show');
            Route::resource('specialties', Admin\SpecialtyController::class)->except('show');
            Route::patch('doctors/{doctor}/toggle-bookings', [Admin\DoctorController::class, 'toggleBookings'])->name('doctors.toggle-bookings');
            Route::patch('doctors/{doctor}/toggle-prescribe', [Admin\DoctorController::class, 'togglePrescribe'])->middleware('throttle:20,1,t147')->name('doctors.toggle-prescribe');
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

        // Clinic owner only
        Route::middleware('owner')->group(function () {
            Route::put('staff/{staff}/avatar', [Admin\StaffController::class, 'avatarUpdate'])->middleware('throttle:10,1,t122')->name('staff.avatar.update');
            Route::delete('staff/{staff}/avatar', [Admin\StaffController::class, 'avatarDelete'])->name('staff.avatar.delete');
            Route::delete('appointments/{appointment}', [Admin\DashboardController::class, 'destroy'])->name('appointments.destroy');
            // v36: the registry, clinic owner only
            Route::get('registry', [Admin\RegistryController::class, 'index'])->name('registry');
            Route::patch('registry/appointments/{appointment}/restore', [Admin\RegistryController::class, 'restore'])
                ->middleware('throttle:10,1,t155')->withTrashed()->name('registry.restore');
            Route::post('settings/prescriptions', [Admin\SettingsController::class, 'prescriptionsMode'])->middleware('throttle:10,1,t139')->name('settings.prescriptions');
        });
    });
});
