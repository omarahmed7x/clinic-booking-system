<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Prescription;
use App\Models\PrescriptionDelivery;
use App\Models\PrescriptionRequest;
use App\Models\Setting;
use App\Support\Audit;
use App\Support\Prescriptions;
use App\Support\WhatsApp;
use Illuminate\Http\Request;

/**
 * مكتب الروشتات للاستقبال: حالة الروشتة بس (من غير محتوى) + إرسال تعليمات الاستلام + طلب من الدكتور.
 * الاستقبال عمره ما بيشوف محتوى الروشتة (قرار الوثيقة 6.2).
 */
class PrescriptionDeskController extends Controller
{
    public const PER_BOOKING_24H = 3;

    public const PER_STAFF_HOUR = 30;

    private function deskAppointment(Request $request, Appointment $appointment): Appointment
    {
        $user = $request->user();
        abort_if($user->isDoctor() || ! $user->isStaff(), 403);
        abort_unless(Appointment::visibleTo($user)->whereKey($appointment->id)->exists(), 404);

        return $appointment->load('doctor');
    }

    public function show(Request $request, Appointment $appointment)
    {
        $a = $this->deskAppointment($request, $appointment);
        $latest = Prescription::latestFor($a->id);
        $published = Prescription::publishedFor($a->id);

        return view('admin.prescription-desk', [
            'a' => $a,
            'published' => $published ? ['version' => $published->version, 'at' => $published->published_at] : null,
            'inPrep' => $latest && ! $latest->isPublished(),
            'pendingRequest' => PrescriptionRequest::where('appointment_id', $a->id)->where('status', 'pending')->first(),
            'recent' => PrescriptionRequest::where('appointment_id', $a->id)->latest('id')->limit(5)->get(),
            'canDeliver' => Prescriptions::canDeliver($request->user()),
            'canRequest' => Prescriptions::canRequest($request->user()),
            'deliveries' => PrescriptionDelivery::where('appointment_id', $a->id)->where('created_at', '>=', now()->subDay())->count(),
        ]);
    }

    /** إرسال تعليمات الاستلام: تحقق (كود + عنصر تاني) → رابط wa.me على الرقم المسجّل بس. */
    public function deliver(Request $request, Appointment $appointment)
    {
        $a = $this->deskAppointment($request, $appointment);
        $user = $request->user();
        abort_unless(Prescriptions::canDeliver($user), 403);

        $data = $request->validate([
            'code' => 'required|string|max:20',
            'name' => 'nullable|string|max:120',
            'phone4' => 'nullable|digits:4',
        ], ['code.required' => 'اكتب كود الحجز اللي المتصل قاله.']);

        $published = Prescription::publishedFor($a->id);
        if (! $published) {
            return back()->withErrors(['deliver' => 'مفيش روشتة منشورة للحجز ده.']);
        }

        // الحدود: 3 للحجز كل 24 ساعة، و30 لكل موظف كل ساعة (التجاوز بيتسجل ويحتاج المدير)
        $perBooking = PrescriptionDelivery::where('appointment_id', $a->id)->where('created_at', '>=', now()->subDay())->count();
        $perStaff = PrescriptionDelivery::where('sent_by', $user->id)->where('created_at', '>=', now()->subHour())->count();
        if ($perBooking >= self::PER_BOOKING_24H || $perStaff >= self::PER_STAFF_HOUR) {
            Audit::log('prescription.delivery_blocked', $a, $user, $a->code);

            return back()->withErrors(['deliver' => 'وصلت للحد الأقصى للإرسال. كلّم المدير.']);
        }

        // الموظف بيقر إنه تحقق؛ والنظام بيقارن اللي اتكتب بالمسجّل ويسجّل صح/غلط بس
        $verified = [
            'code' => strtoupper(trim($data['code'])) === $a->code,
            'name' => filled($data['name'] ?? null) && $this->same($data['name'], $a->patient_name),
            'phone4' => filled($data['phone4'] ?? null) && $data['phone4'] === substr(preg_replace('/\D+/', '', (string) $a->patient_phone), -4),
        ];
        if (! $verified['code'] || ! ($verified['name'] || $verified['phone4'])) {
            Audit::log('prescription.delivery_blocked', $a, $user, $a->code.' (verification)');

            return back()->withInput()->withErrors(['deliver' => 'التحقق ما كملش: لازم كود الحجز + (الاسم أو آخر 4 أرقام) يطابقوا اللي في الحجز.']);
        }

        PrescriptionDelivery::create([
            'appointment_id' => $a->id,
            'prescription_id' => $published->id,
            'sent_by' => $user->id,
            'channel' => 'whatsapp_manual',
            'verified' => $verified,
        ]);
        Audit::log('prescription.delivery_sent', $a, $user, $a->code);

        // الرابط على الرقم المسجّل في الحجز مش أي رقم يتكتب. الرسالة من غير أي معلومة طبية ومن غير رابط صورة.
        $clinic = Setting::get('clinic_name', config('clinic.name'));
        $link = route('booking.track.meds', ['code' => $a->code]);
        $msg = "أهلًا {$a->patient_name}، دي تعليمات استلام الروشتة الخاصة بحجزك رقم {$a->code} في {$clinic}. افتح الرابط واكتب رقم موبايلك المسجل عندنا لعرضها: {$link}. ماتشاركش الرابط مع حد.";

        return redirect()->route('admin.appointments.rx-desk', $a)
            ->with('ok', 'اتسجّل التحقق. دوس زرار واتساب وابعت الرسالة بإيدك.')
            ->with('wa_url', WhatsApp::chatUrl($a, $msg));
    }

    public function requestRx(Request $request, Appointment $appointment)
    {
        $a = $this->deskAppointment($request, $appointment);
        $user = $request->user();
        abort_unless(Prescriptions::canRequest($user), 403);
        $data = $request->validate([
            'reason_code' => 'required|in:'.implode(',', array_keys(PrescriptionRequest::REASONS)),
            'note' => 'nullable|string|max:200',
        ]);
        if (Prescription::publishedFor($a->id)) {
            return back()->withErrors(['request' => 'في روشتة منشورة فعلًا. ابعت تعليمات الاستلام.']);
        }
        if (PrescriptionRequest::where('appointment_id', $a->id)->where('status', 'pending')->exists()) {
            return back()->withErrors(['request' => 'في طلب مفتوح فعلًا للدكتور.']);
        }
        PrescriptionRequest::create([
            'appointment_id' => $a->id,
            'doctor_id' => $a->doctor_id,
            'requested_by' => $user->id,
            'status' => 'pending',
            'reason_code' => $data['reason_code'],
            'note' => $data['note'] ?? null,
        ]);
        Audit::log('prescription.requested', $a, $user, $a->code);

        return back()->with('ok', 'اتبعت الطلب للدكتور.');
    }

    public function cancelRequest(Request $request, PrescriptionRequest $rxRequest)
    {
        $user = $request->user();
        abort_if($user->isDoctor() || ! $user->isStaff(), 403);
        abort_unless($rxRequest->status === 'pending', 404);
        $rxRequest->update(['status' => 'cancelled', 'resolved_by' => $user->id, 'resolved_at' => now()]);
        Audit::log('prescription.request_cancelled', $rxRequest->appointment, $user, $rxRequest->appointment->code);

        return back()->with('ok', 'اتلغى الطلب.');
    }

    /** صندوق طلبات الاستقبال للدكتور (طلباته هو بس). */
    public function inbox(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isDoctor() && $user->doctorProfile, 403);
        $rows = PrescriptionRequest::with('appointment')->where('doctor_id', $user->doctorProfile->id)
            ->orderByRaw("case when status='pending' then 0 else 1 end")->latest('id')->limit(50)->get();

        return view('admin.rx-requests', ['rows' => $rows]);
    }

    public function decline(Request $request, PrescriptionRequest $rxRequest)
    {
        $user = $request->user();
        abort_unless($user->isDoctor() && $user->doctorProfile && $rxRequest->doctor_id === $user->doctorProfile->id, 404);
        abort_unless($rxRequest->status === 'pending', 404);
        $data = $request->validate(['decline_code' => 'required|in:'.implode(',', array_keys(PrescriptionRequest::DECLINES))]);
        $rxRequest->update(['status' => 'declined', 'decline_code' => $data['decline_code'], 'resolved_by' => $user->id, 'resolved_at' => now()]);
        Audit::log('prescription.request_declined', $rxRequest->appointment, $user, $rxRequest->appointment->code);

        return back()->with('ok', 'اتسجّل الاعتذار.');
    }

    private function same(string $a, string $b): bool
    {
        $n = fn (string $s) => mb_strtolower(preg_replace('/\s+/u', ' ', trim($s)));

        return $n($a) === $n($b);
    }
}
