<?php

namespace App\Http\Middleware;

use App\Models\Appointment;
use App\Support\Audit;
use App\Support\Prescriptions;
use Closure;
use Illuminate\Http\Request;

/** The prescriptions module guard: prescriptions:read or prescriptions:write. It asks App\Support\Prescriptions only. */
class EnsurePrescriptions
{
    public function handle(Request $request, Closure $next, string $need = 'read')
    {
        $ok = $need === 'write' ? Prescriptions::canWrite($request->user('staff')) : Prescriptions::canRead();
        if ($ok) {
            return $next($request);
        }

        $staff = $request->is('admin/*');
        if ($staff && $need === 'write') {
            $a = $request->route('appointment');
            Audit::log('prescription.write_blocked', $a instanceof Appointment ? $a : null, null, Prescriptions::mode());
        }
        $msg = $staff
            ? 'وحدة الروشتات '.($need === 'write' && Prescriptions::mode() === 'frozen' ? 'مجمّدة (قراءة فقط)' : 'متوقفة').' دلوقتي. تواصل مع صاحب العيادة.'
            : 'خدمة الروشتات الإلكترونية متوقفة مؤقتًا. تواصل مع العيادة.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $msg], 503, ['Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex']);
        }

        return response()->view('errors.prescriptions-off', ['message' => $msg, 'staff' => $staff], 503)
            ->header('Cache-Control', 'no-store')->header('X-Robots-Tag', 'noindex');
    }
}
