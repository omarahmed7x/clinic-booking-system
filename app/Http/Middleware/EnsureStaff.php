<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * بيسمح لموظفي العيادة بس (سكرتير / صاحب عيادة) على حارس staff المستقل.
 * مريض مسجّل دخوله في الموقع أو زائر بيشوف صفحة دخول الموظفين،
 * ومفيش أي طريقة يوصل بيها للوحة.
 */
class EnsureStaff
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::guard('staff')->user();

        if (! $user || ! $user->is_active || ! $user->isStaff()) {
            if ($user) {
                Auth::guard('staff')->logout();
            }

            return redirect()->route('admin.login');
        }

        // جوا الإدارة، auth()->user() يقصد موظف العيادة
        Auth::shouldUse('staff');

        return $next($request);
    }
}
