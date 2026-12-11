<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public const PHONE_REGEX = '/^(\+?20|0)?1[0125][0-9]{8}$/';

    public function show()
    {
        return view('auth.register');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|min:3|max:100',
            'email' => 'required|email:rfc|max:150|unique:users,email',
            'phone' => ['required', 'regex:'.self::PHONE_REGEX],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'privacy' => ['accepted'],
        ], [
            'privacy.accepted' => 'لازم توافق على سياسة الخصوصية والشروط قبل إنشاء الحساب.',
            'email.unique' => 'الإيميل ده مسجّل قبل كده. جرّب تسجّل دخول.',
            'phone.regex' => 'اكتب رقم موبايل مصري صحيح (مثال: 01012345678)',
            'password.confirmed' => 'كلمتين السر مش متطابقين',
        ]);

        // The role is set here in code: public registration creates a patient only
        $user = User::createWithRole([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'phone' => self::normalizePhone($data['phone']),
            'password' => $data['password'],
        ], User::PATIENT);

        $user->forceFill(['privacy_consented_at' => now()])->save();
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('account.index'))->with('ok', 'أهلًا بيك! تم إنشاء حسابك.');
    }

    public static function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (str_starts_with($phone, '20')) {
            $phone = '0'.substr($phone, 2);
        }

        return str_starts_with($phone, '0') ? $phone : '0'.$phone;
    }
}
