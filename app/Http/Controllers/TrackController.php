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
 * Guest appointment tracking: by booking code only.
 * The owner's decision: searching by mobile number is not allowed, so nobody can type in someone else's number.
 * It shows as little data as possible: status, doctor, appointment and code. No names, notes or money.
 * Rate limited against guessing (throttle), and a generic no-such-booking message.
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
            // One generic message whether the code is wrong or does not exist
            return back()->withInput()->withErrors(['track' => 'مفيش حجز مطابق للكود ده. اتأكد منه وحاول تاني.']);
        }

        return view('track', ['results' => collect([$appointment])]);
    }

    public function medicationsForm(Request $request)
    {
        // The link fills in the code only (with no medical data)
        $code = preg_replace('/[^A-Za-z0-9]/', '', (string) $request->query('code', ''));

        return view('track-medications', ['prefillCode' => strtoupper(substr($code, 0, 20))]);
    }

    /**
     * The patient's prescription: the booking code plus the mobile number (both together; the code alone is not enough for medical data).
     * One unified error message, no-store, and every view is written to the activity log.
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

        // A separate lock per booking code: 10 failed attempts an hour (document 9.3)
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

            // One generic message: it never reveals whether the code is right and the mobile wrong, or the other way round
            return back()->withInput()->withErrors(['track' => 'مفيش حجز مطابق للبيانات دي. اتأكد من الكود والرقم وحاول تاني.']);
        }

        $prescription = Prescription::publishedFor($appointment->id)?->load('items');
        if ($prescription) { // The view is logged only when a prescription was actually shown
            Audit::log('prescription.viewed', $appointment, null, $appointment->code.' (guest track)');
        }

        // The uploaded prescription image is made available to the guest through a temporary signed link (10 minutes); the code and the mobile are what got them here
        $attachmentUrl = $prescription?->hasAttachment()
            ? URL::temporarySignedRoute('booking.track.meds.attachment', now()->addMinutes(10), ['appointment' => $appointment->id])
            : null;

        return response()
            ->view('track-medications', ['a' => $appointment, 'p' => $prescription, 'attachmentUrl' => $attachmentUrl, 'attachmentDims' => Media::dims($prescription?->attachment_path)])
            ->header('Cache-Control', 'no-store');
    }

    /** The published prescription image for a guest: a signed link only (generated after the code and mobile check) */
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
