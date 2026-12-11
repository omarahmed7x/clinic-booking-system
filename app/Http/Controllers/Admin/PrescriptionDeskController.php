<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Prescription;
use App\Models\PrescriptionDelivery;
use App\Models\PrescriptionRequest;
use App\Models\Setting;
use App\Notifications\PrescriptionRequestedForDoctor;
use App\Support\Audit;
use App\Support\Prescriptions;
use App\Support\WhatsApp;
use Illuminate\Http\Request;

/**
 * The prescription desk for reception: the prescription status only (no content), sending collection instructions, and requesting one from the doctor.
 * Reception never sees what is inside a prescription (document decision 6.2).
 */
class PrescriptionDeskController extends Controller
{
    public const PER_BOOKING_24H = 3;

    public const PER_STAFF_HOUR = 30;

    private function deskAppointment(Request $request, Appointment $appointment): Appointment
    {
        $user = $request->user();
        abort_if($user->isDoctor() || ! $user->isStaff(), 403);
        // v52: the prescription desk was removed for reception without the content permission. A 403 from the server, not an empty page
        abort_unless(Prescriptions::canSeeContent($user), 403);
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

    /** Sending collection instructions: a check (the code plus a second item), then a wa.me link to the recorded number only. */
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

        // The limits: 3 per appointment every 24 hours, and 30 per staff member every hour (an overrun is logged and needs the manager)
        $perBooking = PrescriptionDelivery::where('appointment_id', $a->id)->where('created_at', '>=', now()->subDay())->count();
        $perStaff = PrescriptionDelivery::where('sent_by', $user->id)->where('created_at', '>=', now()->subHour())->count();
        if ($perBooking >= self::PER_BOOKING_24H || $perStaff >= self::PER_STAFF_HOUR) {
            Audit::log('prescription.delivery_blocked', $a, $user, $a->code);

            return back()->withErrors(['deliver' => 'وصلت للحد الأقصى للإرسال. كلّم المدير.']);
        }

        // The staff member records that they checked; the system compares what was typed with what is on file and logs right or wrong only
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

        // The link goes to the number recorded on the appointment, never a number typed in. The message carries no medical information and no image link.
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

        // No inbox for the doctor: the request reaches them as a bell notification and they write the prescription from the appointment page
        if ($doctorUser = $a->doctor?->account) {
            try {
                $doctorUser->notify(new PrescriptionRequestedForDoctor($a, PrescriptionRequest::REASONS[$data['reason_code']] ?? ''));
            } catch (\Throwable $e) {
                report($e);
            }
        }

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

    private function same(string $a, string $b): bool
    {
        $n = fn (string $s) => mb_strtolower(preg_replace('/\s+/u', ' ', trim($s)));

        return $n($a) === $n($b);
    }
}
