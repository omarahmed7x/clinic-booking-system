<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\RegisterController;
use App\Models\Appointment;
use App\Models\Prescription;
use App\Support\Audit;
use App\Support\Media;
use App\Support\PhoneHash;
use App\Support\PrescriptionAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;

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

    public function medicationsForm(Request $request)
    {
        // الرابط بيعبّي الكود بس (من غير أي بيانات طبية)
        $code = preg_replace('/[^A-Za-z0-9]/', '', (string) $request->query('code', ''));

        return view('track-medications', ['prefillCode' => strtoupper(substr($code, 0, 20))]);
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

        // قفل مستقل لكل كود حجز: 10 محاولات فاشلة في الساعة (الوثيقة 9.3)
        $lockKey = 'meds-fail:'.sha1(strtoupper(trim($data['code'])));
        if (RateLimiter::tooManyAttempts($lockKey, 10)) {
            return back()->withInput()->withErrors(['track' => 'محاولات كتير. جرّب بعد شوية أو كلّم العيادة.']);
        }

        $appointment = Appointment::with(['doctor:id,name'])
            ->where('code', strtoupper(trim($data['code'])))
            ->where('patient_phone_hmac', PhoneHash::hash(RegisterController::normalizePhone($data['phone'])))
            ->first();

        if (! $appointment) {
            RateLimiter::hit($lockKey, 3600);

            // رسالة واحدة عامة: مايكشفش الكود صح والموبايل غلط ولا العكس
            return back()->withInput()->withErrors(['track' => 'مفيش حجز مطابق للبيانات دي. اتأكد من الكود والرقم وحاول تاني.']);
        }

        $prescription = Prescription::publishedFor($appointment->id)?->load('items');
        if ($prescription) { // بنسجل العرض بس لما روشتة اتعرضت فعلًا
            Audit::log('prescription.viewed', $appointment, null, $appointment->code.' (guest track)');
        }

        // صورة الروشتة المرفوعة بتتاح للضيف برابط موقّع مؤقت (10 دقايق) — الكود + الموبايل هم اللي وصلوه هنا
        $attachmentUrl = $prescription?->hasAttachment()
            ? URL::temporarySignedRoute('booking.track.meds.attachment', now()->addMinutes(10), ['appointment' => $appointment->id])
            : null;

        return response()
            ->view('track-medications', ['a' => $appointment, 'p' => $prescription, 'attachmentUrl' => $attachmentUrl, 'attachmentDims' => Media::dims($prescription?->attachment_path)])
            ->header('Cache-Control', 'no-store');
    }

    /** صورة الروشتة المنشورة للضيف — رابط موقّع بس (بيتولد بعد تحقق الكود + الموبايل) */
    public function medicationAttachment(Appointment $appointment)
    {
        $p = Prescription::publishedFor($appointment->id);
        $file = $p ? PrescriptionAttachment::fetch($p) : null;
        abort_unless((bool) $file, 404);

        return response($file[0], 200, [
            'Content-Type' => $file[1],
            'Content-Disposition' => 'inline; filename="prescription.jpg"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
