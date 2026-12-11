<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Clinic owner pages only (staff, doctors, services). A secretary gets a 403. */
class EnsureOwner
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::guard('staff')->user()?->isOwner()) {
            abort(403, 'الصفحة دي لصاحب العيادة فقط');
        }

        return $next($request);
    }
}
