<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LoginThrottle;
use App\Support\Audit;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Two-factor (TOTP) for staff accounts. Optional per account, recommended for the clinic owner and manager. */
class TwoFactorController extends Controller
{
    private const SCOPE = 'staff2fa';

    public function show(Request $request)
    {
        $user = $request->user();
        $secret = null;
        if (! $user->hasTwoFactor()) {
            $secret = $request->session()->get('2fa_setup_secret') ?: tap(Totp::generateSecret(), fn ($s) => $request->session()->put('2fa_setup_secret', $s));
        }

        return view('admin.two-factor', [
            'enabled' => $user->hasTwoFactor(), 'secret' => $secret,
            'uri' => $secret ? Totp::uri($secret, $user->username, config('clinic.name')) : null,
            'recovery' => $request->session()->pull('2fa_new_recovery'),
            'remaining' => count(json_decode((string) $user->two_factor_recovery, true) ?: []),
        ]);
    }

    public function enable(Request $request)
    {
        $user = $request->user();
        $secret = $request->session()->get('2fa_setup_secret');
        $d = $request->validate(['code' => 'required|string|max:10']);
        if (! $secret || Totp::verify($secret, $d['code']) === null) {
            return back()->withErrors(['code' => 'الكود غلط. اتأكد إن ساعة الموبايل مظبوطة وجرّب تاني.']);
        }
        $codes = collect(range(1, 8))->map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)));
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery' => json_encode($codes->map(fn ($c) => Hash::make($c))->all()),
            'two_factor_confirmed_at' => now(),
            'two_factor_last_step' => Totp::verify($secret, $d['code']),
        ])->save();
        $request->session()->forget('2fa_setup_secret');
        $request->session()->put('2fa_new_recovery', $codes->all()); // It is shown once only
        Audit::log('staff.2fa_enabled', $user);

        return redirect()->route('admin.2fa');
    }

    public function disable(Request $request)
    {
        $user = $request->user();
        $d = $request->validate(['password' => 'required|string']);
        if (! Hash::check($d['password'], $user->password)) {
            return back()->withErrors(['password' => 'كلمة السر غلط']);
        }
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_step' => null])->save();
        Audit::log('staff.2fa_disabled', $user);

        return redirect()->route('admin.2fa')->with('ok', 'تم إيقاف التحقق بخطوتين');
    }

    public function regenerate(Request $request)
    {
        $user = $request->user();
        $d = $request->validate(['password' => 'required|string']);
        if (! $user->hasTwoFactor() || ! Hash::check($d['password'], $user->password)) {
            return back()->withErrors(['regen_password' => 'كلمة السر غلط']);
        }
        $codes = collect(range(1, 8))->map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)));
        $user->forceFill(['two_factor_recovery' => json_encode($codes->map(fn ($c) => Hash::make($c))->all())])->save();
        $request->session()->put('2fa_new_recovery', $codes->all());
        Audit::log('staff.2fa_recovery_regenerated', $user, $user);

        return redirect()->route('admin.2fa');
    }

    // ----- The verification step during sign-in -----

    public function challenge(Request $request)
    {
        if (! $request->session()->has('2fa_pending')) {
            return redirect()->route('admin.login');
        }

        return view('admin.two-factor-challenge');
    }

    public function verify(Request $request, LoginThrottle $throttle)
    {
        $pending = $request->session()->get('2fa_pending');
        if (! $pending || $pending['expires'] < time()) {
            $request->session()->forget('2fa_pending');

            return redirect()->route('admin.login')->withErrors(['username' => 'انتهت مهلة التحقق. سجّل دخولك تاني.']);
        }
        $d = $request->validate(['code' => 'required|string|max:20']);
        $key = $pending['id'].'|'.$request->ip();
        if ($locked = $throttle->lockedFor(self::SCOPE, $key)) {
            return back()->withErrors(['code' => LoginThrottle::lockedMessage($locked)]);
        }

        $user = User::find($pending['id']);
        $ok = false;
        if ($user && $user->is_active && $user->isStaff() && $user->hasTwoFactor()) {
            $step = Totp::verify($user->two_factor_secret, $d['code']);
            if ($step !== null && $step > (int) $user->two_factor_last_step) { // The same code cannot be used twice
                $user->forceFill(['two_factor_last_step' => $step])->save();
                $ok = true;
            } else {
                $ok = $this->useRecoveryCode($user, $d['code']);
            }
        }

        if (! $ok) {
            Audit::log('staff.2fa_failed', null, null, $user?->username);
            if ($locked = $throttle->hit(self::SCOPE, $key)) {
                return back()->withErrors(['code' => LoginThrottle::lockedMessage($locked)]);
            }

            return back()->withErrors(['code' => 'الكود غلط']);
        }

        $throttle->clear(self::SCOPE, $key);
        $request->session()->forget('2fa_pending');
        Auth::guard('staff')->login($user, (bool) $pending['remember']);
        $request->session()->regenerate();
        Audit::log('staff.login', $user, $user);
        AuthController::trackLogin($user, $request);

        return redirect()->intended(route('admin.dashboard'));
    }

    private function useRecoveryCode($user, string $input): bool
    {
        $input = Str::lower(trim($input));
        $hashes = json_decode((string) $user->two_factor_recovery, true) ?: [];
        foreach ($hashes as $i => $hash) {
            if (Hash::check($input, $hash)) {
                unset($hashes[$i]);
                $user->forceFill(['two_factor_recovery' => json_encode(array_values($hashes))])->save();
                Audit::log('staff.2fa_recovery_used', $user, $user);

                return true;
            }
        }

        return false;
    }
}
