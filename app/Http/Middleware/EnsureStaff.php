<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** بيسمح للسكرتير وصاحب العيادة بس. */
class EnsureStaff
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user || ! $user->is_active || ! $user->isStaff()) {
            return redirect()->route('admin.login');
        }

        return $next($request);
    }
}
