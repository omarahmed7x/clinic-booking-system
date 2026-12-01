<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\RegisterController;
use App\Models\Appointment;
use App\Models\Prescription;
use App\Support\Audit;
use App\Support\PhoneHash;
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

    public function medicationsForm()
    {
        return view('track-medications');
    }

    /**
     * روشتة المريض: كود الحجز + رقم الموبايل (الاتنين مع بعض — الكود لوحده مش كفاية لبيانات طبية).
     * رسالة خطأ واحدة موحدة، no-store، وكل عرض بيتسجل في سجل النشاط.
     */
    public function medicationsLookup(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|min:4|max:20',
            'phone' => ['required', 'regex:'.RegisterController::PHONE_REGEX],
        ], [
            'code.required' => 'اكتب كود الحجز.',
            'phone.required' => 'اكتب رقم الموبايل اللي اتحجز بيه.',
            'phone.regex' => 'اكتب رقم موبايل مصري صحيح (مثال: 01012345678)',
        ]);

        $appointment = Appointment::with(['doctor:id,name'])
            ->where('code', strtoupper(trim($data['code'])))
            ->where('patient_phone_hmac', PhoneHash::hash(RegisterController::normalizePhone($data['phone'])))
            ->first();

        if (! $appointment) {
            // رسالة واحدة عامة: مايكشفش الكود صح والموبايل غلط ولا العكس
            return back()->withInput()->withErrors(['track' => 'مفيش حجز مطابق للبيانات دي. اتأكد من الكود والرقم وحاول تاني.']);
        }

        $prescription = Prescription::publishedFor($appointment->id)?->load('items');
        Audit::log('prescription.viewed', $appointment, null, $appointment->code.' (guest track)');

        return response()
            ->view('track-medications', ['a' => $appointment, 'p' => $prescription])
            ->header('Cache-Control', 'no-store');
    }
}
