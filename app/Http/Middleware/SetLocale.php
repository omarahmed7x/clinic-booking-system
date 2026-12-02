<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

/** لغة الواجهة العامة: ar (الأساسي) أو en من الجلسة. الإدارة عربي دايمًا. */
class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = $request->session()->get('locale');
        App::setLocale($locale === 'en' && ! $request->is('admin*') ? 'en' : 'ar');

        return $next($request);
    }
}
