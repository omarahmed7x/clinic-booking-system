<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LoginThrottle;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** دخول موظفي العيادة (سكرتير / صاحب عيادة) باسم مستخدم + كلمة سر. */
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

        // قفل المحاولات المتكررة
        if ($locked = $throttle->lockedFor(self::THROTTLE_SCOPE, $key)) {
            return back()->withErrors(['username' => LoginThrottle::lockedMessage($locked)])->onlyInput('username');
        }

        $ok = Auth::guard('staff')->attempt([
            'username' => $credentials['username'],
            'password' => $credentials['password'],
        ], $request->boolean('remember'));

        // دخول الموظفين بس: أي حاجة تانية (مريض، حساب موقوف) بتترفض
        if ($ok && (! Auth::guard('staff')->user()->isStaff() || ! Auth::guard('staff')->user()->is_active)) {
            Auth::guard('staff')->logout();
            $ok = false;
        }

        if ($ok && Auth::guard('staff')->user()->hasTwoFactor()) {
            // كلمة السر صح لكن الحساب عليه تحقق بخطوتين: نطلع من الحارس ونستنى الكود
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

            return redirect()->intended(route('admin.dashboard'));
        }

        // نسجّل اسم المستخدم بس لو شكله اسم مستخدم (مش كلمة سر اتكتبت غلط في الخانة)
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

    public function passwordUpdate(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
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
