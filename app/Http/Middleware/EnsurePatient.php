<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** The patient has to be signed in and the account active. Clinic staff have their own panel. */
class EnsurePatient
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::guard('web')->user();
        if (! $user) {
            return redirect()->guest(route('login'))->with('info', 'سجّل دخولك الأول عشان تكمل.');
        }
        if ($user->isStaff()) {
            return redirect()->route('admin.dashboard');
        }
        if (! $user->is_active) {
            Auth::guard('web')->logout();

            return redirect()->route('login')->withErrors(['email' => 'الحساب ده موقوف. كلّم العيادة.']);
        }

        return $next($request);
    }
}
