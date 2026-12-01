<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** role:owner,admin = الأدوار المسموحة على حارس staff. غير كده 403. */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = Auth::guard('staff')->user();
        if (! $user || ! in_array($user->role, $roles, true)) {
            abort(403, 'مش مسموحلك تفتح الصفحة دي');
        }

        return $next($request);
    }
}
