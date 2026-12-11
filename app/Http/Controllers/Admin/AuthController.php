<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LoginThrottle;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

/** Clinic staff sign-in (secretary / clinic owner) with a username and a password. */
class AuthController extends Controller
{
    private const THROTTLE_SCOPE = 'staff';

    public function showLogin()
    {
        if (Auth::guard('staff')->check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    /** An HMAC fingerprint of the last IP the staff member signed in from. If it changes after the first sign-in an alert is written to the activity log. The IP itself is never stored. */
    public static function trackLogin($user, Request $request): void
    {
        $hash = hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'));
        if ($user->last_login_ip_hash && ! hash_equals($user->last_login_ip_hash, $hash)) {
            Audit::log('staff.login_new_ip', $user, $user);
        }
        $user->forceFill(['last_login_ip_hash' => $hash, 'last_login_at' => now()])->save();
    }

    public function login(Request $request, LoginThrottle $throttle)
    {
        $credentials = $request->validate([
            'username' => 'required|string|max:50',
            'password' => 'required|string',
        ], [
            'username.required' => 'اكتب اسم المستخدم',
            'password.required' => 'اكتب كلمة السر',
        ]);

        $key = $credentials['username'].'|'.$request->ip();

        // Lock repeated attempts
        if ($locked = $throttle->lockedFor(self::THROTTLE_SCOPE, $key)) {
            return back()->withErrors(['username' => LoginThrottle::lockedMessage($locked)])->onlyInput('username');
        }

        $ok = Auth::guard('staff')->attempt([
            'username' => $credentials['username'],
            'password' => $credentials['password'],
        ], $request->boolean('remember'));

        // Staff sign-in only: anything else (a patient, a disabled account) is refused
        if ($ok && (! Auth::guard('staff')->user()->isStaff() || ! Auth::guard('staff')->user()->is_active)) {
            Auth::guard('staff')->logout();
            $ok = false;
        }

        if ($ok && Auth::guard('staff')->user()->hasTwoFactor()) {
            // The password is right but the account has two-factor on: leave the guard and wait for the code
            $uid = Auth::guard('staff')->id();
            Auth::guard('staff')->logout();
            $throttle->clear(self::THROTTLE_SCOPE, $key);
            $request->session()->regenerate();
            $request->session()->put('2fa_pending', ['id' => $uid, 'remember' => $request->boolean('remember'), 'expires' => time() + 300]);

            return redirect()->route('admin.2fa.challenge');
        }

        if ($ok) {
            $throttle->clear(self::THROTTLE_SCOPE, $key);
            $request->session()->regenerate();
            Audit::log('staff.login', Auth::guard('staff')->user(), Auth::guard('staff')->user());
            self::trackLogin(Auth::guard('staff')->user(), $request);

            return redirect()->intended(route('admin.dashboard'));
        }

        // Record the username only if it looks like a username (not a password typed into the wrong field)
        $label = preg_match(StaffController::USERNAME_REGEX, $credentials['username']) ? strtolower($credentials['username']) : '(غير صالح)';
        Audit::log('staff.login_failed', null, null, $label);

        if ($locked = $throttle->hit(self::THROTTLE_SCOPE, $key)) {
            Audit::log('staff.login_locked', null, null, $label);

            return back()->withErrors(['username' => LoginThrottle::lockedMessage($locked)])->onlyInput('username');
        }

        return back()->withErrors(['username' => 'اسم المستخدم أو كلمة السر غلط'])->onlyInput('username');
    }

    public function logout(Request $request)
    {
        Audit::log('staff.logout');
        Auth::guard('staff')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    public function passwordForm()
    {
        return view('admin.password');
    }

    /** Upload or change the profile photo of the signed-in staff member (it shows in the panel, and on the site for a doctor) */
    public function avatarUpdate(Request $request)
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=100,min_height=100,max_width=4000,max_height=4000'],
        ], [
            'avatar.required' => 'اختار صورة الأول.',
            'avatar.image' => 'الملف لازم يكون صورة.',
            'avatar.mimes' => 'الصيغ المسموحة: JPG أو PNG أو WebP.',
            'avatar.max' => 'حجم الصورة لازم يكون أقل من 2 ميجا.',
            'avatar.dimensions' => 'أبعاد الصورة مش مناسبة (من 100×100 لـ 4000×4000).',
        ]);

        $user = $request->user();
        $old = $user->avatar_path;
        // A private disk (not public): the image is served by the media route, so no symlink is needed at all
        $path = $request->file('avatar')->store('avatars', 'local');
        $user->forceFill(['avatar_path' => $path])->save();
        if ($old) {
            Storage::disk('local')->delete($old);
        }
        Audit::log('staff.avatar', $user);

        return back()->with('ok', 'تم تحديث صورتك الشخصية');
    }

    /** Delete the profile photo */
    public function avatarDelete(Request $request)
    {
        $user = $request->user();
        if ($user->avatar_path) {
            Storage::disk('local')->delete($user->avatar_path);
            $user->forceFill(['avatar_path' => null])->save();
        }

        return back()->with('ok', 'تم حذف الصورة');
    }

    public function passwordUpdate(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required',
            'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
        ], [
            'current_password.required' => 'اكتب كلمة السر الحالية',
            'password.confirmed' => 'كلمتين السر مش متطابقين',
        ]);

        $user = Auth::guard('staff')->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'كلمة السر الحالية غلط']);
        }
        $user->update(['password' => $data['password']]);
        Auth::guard('staff')->logoutOtherDevices($data['password']);

        Audit::log('staff.password_changed', $user);

        return back()->with('ok', 'تم تغيير كلمة السر.');
    }
}
