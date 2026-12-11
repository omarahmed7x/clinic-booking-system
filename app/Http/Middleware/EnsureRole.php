<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** role:owner,admin means the roles allowed on the staff guard. Anything else is a 403. */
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
