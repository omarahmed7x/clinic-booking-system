<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // الإدارة بس (owner / secretary). المرضى ما بيدخلوش من هنا.
        $ok = Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'));
        if ($ok && ! Auth::user()->isStaff()) {
            Auth::logout();
            $ok = false;
        }

        if ($ok) {
            $request->session()->regenerate();

            return redirect()->intended(route('admin.dashboard'));
        }

        return back()->withErrors(['email' => 'الإيميل أو كلمة السر غلط'])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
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

        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'كلمة السر الحالية غلط']);
        }
        $user->update(['password' => $data['password']]);
        Auth::logoutOtherDevices($data['password']);

        return back()->with('ok', 'تم تغيير كلمة السر.');
    }
}
