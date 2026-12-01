<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** صفحات صاحب العيادة بس (الموظفين، الأطباء، الخدمات). السكرتير بياخد 403. */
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
