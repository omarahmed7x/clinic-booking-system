<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use Illuminate\Http\Request;

/**
 * تتبع الحجز للزائر: بكود الحجز بس.
 * قرار صاحب العيادة: ممنوع البحث برقم الموبايل عشان محدش يكتب رقم حد تاني.
 * بيعرض أقل بيانات ممكنة: الحالة + الدكتور + الموعد + الكود. من غير أسماء ولا ملاحظات ولا فلوس.
 * محدود المحاولات ضد التخمين (throttle) ورسالة "مفيش حجز" عامة.
 */
class TrackController extends Controller
{
    public function form()
    {
        return view('track');
    }

    public function lookup(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|min:4|max:20',
        ], [
            'code.required' => 'اكتب كود الحجز.',
        ]);

        $appointment = Appointment::with(['doctor:id,name', 'service:id,name'])
            ->where('code', strtoupper(trim($data['code'])))->first();

        if (! $appointment) {
            // رسالة عامة واحدة سواء الكود غلط أو مش موجود
            return back()->withInput()->withErrors(['track' => 'مفيش حجز مطابق للكود ده. اتأكد منه وحاول تاني.']);
        }

        return view('track', ['results' => collect([$appointment])]);
    }
}
