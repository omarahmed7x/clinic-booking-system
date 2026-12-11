<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\LoginThrottle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Patient sign-in on the public site. Clinic staff have their own area. */
class LoginController extends Controller
{
    private const THROTTLE_SCOPE = 'patient';

    public function show()
    {
        return view('auth.login');
    }

    public function store(Request $request, LoginThrottle $throttle)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $key = $credentials['email'].'|'.$request->ip();

        if ($locked = $throttle->lockedFor(self::THROTTLE_SCOPE, $key)) {
            return back()->withErrors(['email' => LoginThrottle::lockedMessage($locked)])->onlyInput('email');
        }

        if (Auth::guard('web')->attempt($credentials + ['is_active' => true], $request->boolean('remember'))
            && Auth::guard('web')->user()->isPatient()) {
            $throttle->clear(self::THROTTLE_SCOPE, $key);
            $request->session()->regenerate();

            return redirect()->intended(route('account.index'));
        }
        Auth::guard('web')->logout();

        if ($locked = $throttle->hit(self::THROTTLE_SCOPE, $key)) {
            return back()->withErrors(['email' => LoginThrottle::lockedMessage($locked)])->onlyInput('email');
        }

        return back()->withErrors(['email' => 'الإيميل أو كلمة السر غلط'])->onlyInput('email');
    }

    public function destroy(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
