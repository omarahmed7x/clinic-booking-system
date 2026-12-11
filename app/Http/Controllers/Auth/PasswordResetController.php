<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class PasswordResetController extends Controller
{
    public function request()
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        try {
            Password::sendResetLink($request->only('email'));
        } catch (\Throwable $e) {
            // A wrong mail configuration is not revealed to the visitor; it is written to storage/logs
            Log::error('Password reset mail failed: '.$e->getMessage());
        }

        // Always the same reply, so nobody learns who is registered and who is not
        return back()->with('ok', 'لو الإيميل ده مسجّل عندنا، هتوصلك رسالة فيها رابط تغيير كلمة السر خلال دقايق.');
    }

    public function form(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ], ['password.confirmed' => 'كلمتين السر مش متطابقين']);

        $status = Password::reset($data, function ($user, $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('ok', 'تم تغيير كلمة السر. سجّل دخولك بالجديدة.');
        }

        return back()->withErrors(['email' => 'الرابط ده منتهي أو غلط. اطلب رابط جديد.'])->onlyInput('email');
    }
}
