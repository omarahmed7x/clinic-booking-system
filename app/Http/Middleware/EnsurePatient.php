<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** المريض لازم يكون مسجّل دخول وحسابه مفعّل. الإدارة ليها لوحتها. */
class EnsurePatient
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->guest(route('login'))->with('info', 'سجّل دخولك الأول عشان تكمل.');
        }
        if (! $user->isPatient()) {
            return redirect()->route('admin.dashboard');
        }
        if (! $user->is_active) {
            auth()->logout();

            return redirect()->route('login')->withErrors(['email' => 'الحساب ده موقوف. كلّم العيادة.']);
        }

        return $next($request);
    }
}
