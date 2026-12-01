<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** صفحات صاحب العيادة بس (الحسابات، الأطباء، الخدمات). السكرتير بياخد 403. */
class EnsureOwner
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()?->isOwner()) {
            abort(403, 'الصفحة دي لصاحب العيادة فقط');
        }

        return $next($request);
    }
}
