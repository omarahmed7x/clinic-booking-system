<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * It allows clinic staff only (secretary / clinic owner) on the separate staff guard.
 * A patient signed in to the site, or a guest, sees the staff sign-in page,
 * and there is no way through to the panel.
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

        // Inside the staff area, auth()->user() means the clinic staff member
        Auth::shouldUse('staff');

        return $next($request);
    }
}
