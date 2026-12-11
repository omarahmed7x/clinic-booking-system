<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Specialty;
use App\Models\User;
use App\Models\WorkingHour;
use App\Notifications\NewAppointmentForStaff;
use App\Services\Messaging\StaffAlerts;
use App\Services\SlotService;
use App\Support\Audit;
use App\Support\BookingRules;
use App\Support\Otp;
use App\Support\PhoneHash;
use App\Support\Reexam;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    private const MAX_PENDING = 3;

    /** The booking page: open to everyone (a guest or a registered patient) */
    public function create(Request $request)
    {
        // A doctor who is not available for booking (paused temporarily or not active) has no booking page at all
        if ($request->filled('doctor') && ! Doctor::where('is_active', true)->where('accepting_bookings', true)->whereKey($request->integer('doctor'))->exists()) {
            return redirect()->route('booking.create')->with('info', 'الحجز مع الدكتور ده متوقف مؤقتًا. اختار دكتور تاني أو كلّم العيادة.');
        }

        $services = BookingRules::bookableServices();
        $doctors = Doctor::with(['account:id,avatar_path', 'specialties:id,name', 'services' => fn ($w) => $w->wherePivot('is_active', true)])
            ->where('is_active', true)->where('accepting_bookings', true)
            ->where('provider_type', '<>', Doctor::TYPE_UNIT)
            ->ordered()->get();

        // Each service's settings for the interface: are the specialty and the doctor required? Price, duration, specialties and providers
        $serviceConfig = [];
        foreach ($services as $s) {
            $serviceConfig[$s->id] = [
                'spec' => (bool) $s->requires_specialty,
                'doc' => (bool) $s->requires_doctor,
                'reexam' => (bool) $s->is_reexam,
                'price' => $s->price_set ? (int) $s->price : null,
                'state' => $s->price_set ? (((int) $s->price) > 0 ? 'paid' : 'free') : 'unset',
                'duration' => $s->duration_minutes ? (int) $s->duration_minutes : null,
                'specialties' => $s->specialties->pluck('id')->map(fn ($i) => (int) $i)->values()->all(),
                'providers' => $s->providers->pluck('id')->map(fn ($i) => (int) $i)->values()->all(),
            ];
        }

        return view('booking', [
            'user' => Auth::guard('web')->user(),
            'doctors' => $doctors,
            'specialties' => Specialty::activeList(),
            'services' => $services,
            'serviceConfig' => $serviceConfig,
            'selectedDoctor' => $request->integer('doctor'),
            'selectedService' => $request->integer('service'),
            // From the nearest appointment card: the day and the hour come pre-filled (only the format is checked; availability is confirmed at booking)
            'presetDate' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('date')) ? (string) $request->query('date') : null,
            'presetTime' => preg_match('/^\d{2}:\d{2}$/', (string) $request->query('time')) ? (string) $request->query('time') : null,
            'maxDate' => Carbon::today()->addDays(SlotService::MAX_DAYS_AHEAD)->toDateString(),
            'holidays' => Setting::holidays(),
            'closedWeekdays' => Setting::closedWeekdays(),
            'dayStates' => app(SlotService::class)->dayStates(null),
        ]);
    }

    /** JSON: the available slots for a provider on a given day (called by the JavaScript) */
    /** The state of the next 14 days (it changes with the selected doctor), item */
    public function days(Request $request, SlotService $slots)
    {
        $doctor = null;
        if ($request->filled('doctor_id')) {
            $doctor = Doctor::where('is_active', true)->where('accepting_bookings', true)->find($request->integer('doctor_id'));
        }

        // The service duration affects the available slots (v53)
        $duration = null;
        $serviceId = null;
        if ($doctor && $request->filled('service_id')) {
            $service = Service::with(['providers' => fn ($w) => $w->wherePivot('is_active', true)])->find($request->integer('service_id'));
            if ($service && $service->is_active) {
                $duration = $service->durationForProvider($doctor);
                $serviceId = $service->id;
            }
        }

        return response()->json([
            'days' => collect($slots->dayStates($doctor, 14, $duration, $serviceId))->map(fn ($d) => $d + [
                'day_name' => WorkingHour::DAYS[$d['day']],
                'num' => Carbon::parse($d['date'])->day,
                'month' => Carbon::parse($d['date'])->locale('ar')->isoFormat('MMM'),
            ])->values(),
        ]);
    }

    public function slots(Request $request, SlotService $slots)
    {
        $data = $request->validate([
            'doctor_id' => 'nullable|exists:doctors,id',
            'service_id' => 'nullable|exists:services,id',
            'specialty_id' => 'nullable|exists:specialties,id',
            'date' => 'required|date_format:Y-m-d',
        ]);

        $service = null;
        if (filled($data['service_id'] ?? null)) {
            $service = Service::with(['providers' => fn ($w) => $w->wherePivot('is_active', true)])->find((int) $data['service_id']);
            if ($service && (! $service->is_active || $service->isGroup())) {
                return response()->json(['slots' => []]);
            }
        }

        if (filled($data['doctor_id'] ?? null)) {
            $doctor = Doctor::where('is_active', true)->where('accepting_bookings', true)->find($data['doctor_id']);
            // The doctor has to offer the chosen service, otherwise there are no slots (no wrong options are shown)
            if (! $doctor || ($service && ! $doctor->offersService($service->id))) {
                return response()->json(['slots' => []]);
            }
        } elseif ($service && ! $service->requires_doctor) {
            // A service with no doctor: the slots are calculated on the clinic unit
            $doctor = BookingRules::unitProvider();
        } else {
            return response()->json(['slots' => []]);
        }

        $duration = $service ? $service->durationForProvider($doctor) : null;

        return response()->json([
            'slots' => collect($slots->available($doctor, $data['date'], null, $duration, $service?->id))
                ->map(fn ($t) => ['value' => $t, 'label' => Appointment::arTime($t)])
                ->values(),
        ]);
    }

    /**
     * JSON: checking the previous examination code for a re-examination (with no contact details in the reply).
     * It returns the original doctor so the patient is pointed to them instead of every doctor being shown.
     */
    public function reexamCheck(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:12',
            'phone' => 'nullable|string|max:20',
        ]);

        $user = Auth::guard('web')->user();
        $phone = filled($data['phone'] ?? null) ? RegisterController::normalizePhone((string) $data['phone']) : '';
        $result = Reexam::lookup((string) $data['code'], $user, $phone);

        $previous = $result['appointment'];

        return response()->json([
            'ok' => $result['ok'],
            'reason' => $result['reason'],
            'doctor_id' => $previous?->doctor_id,
            'doctor_name' => $previous?->doctor?->displayName(),
            'specialty_id' => $previous?->doctor?->specialty_id,
            'date' => $previous?->date?->toDateString(),
            'valid_until' => $previous ? Carbon::parse($previous->date)->addDays(Reexam::validityDays())->toDateString() : null,
        ]);
    }

    public function store(StoreBookingRequest $request, SlotService $slots)
    {
        $data = $request->validated();

        // Protection against fake guest bookings (it works even when OTP is off)
        $this->guardGuestBookings($request);

        $user = Auth::guard('web')->user();
        $phone = RegisterController::normalizePhone($data['patient_phone']);

        // Every rule for the service, specialty, doctor and re-examination is checked here on the server
        $ctx = BookingRules::prepare($data, $user);
        $doctor = $ctx['doctor'];

        // OTP for a guest when the feature is on: the booking is created after the mobile is confirmed with a code
        if (! $user && Otp::enabled()) {
            // The code goes by email when there is no real SMS provider, and the email is mandatory then
            if (Otp::channel() === 'email' && blank($data['patient_email'] ?? null)) {
                throw ValidationException::withMessages([
                    'patient_email' => 'اكتب إيميلك عشان الكود يوصلك عليه.',
                ]);
            }
            if (! Otp::sendAllowed($phone, (string) $request->ip())) {
                throw ValidationException::withMessages([
                    'patient_phone' => 'طلبات تأكيد كتير من الرقم ده أو من الشبكة دي. جرّب بعد شوية.',
                ]);
            }
            $request->session()->put('booking_otp_token', Otp::issue([
                'doctor_id' => $doctor->id,
                'service_id' => $data['service_id'] ?? null,
                'specialty_id' => $data['specialty_id'] ?? null,
                'previous_code' => $data['previous_code'] ?? null,
                'date' => $data['date'],
                'time' => $data['time'],
                'patient_name' => $data['patient_name'],
                'patient_phone' => $phone,
                'notes' => $data['notes'] ?? null,
                'patient_email' => $data['patient_email'] ?? null,
            ], $phone, (string) $request->ip(), $data['patient_email'] ?? null));

            return redirect()->route('booking.otp.form')
                ->with('ok', 'احتجنا نتأكد من موبايلك: اكتب الكود اللي وصلك عشان يتم الحجز.');
        }

        $appointment = $this->createAppointment($data, $ctx, $slots, $user, $phone, (bool) $user);

        return $this->afterBookingCreated($appointment, $user);
    }

    /**
     * Creating the appointment itself (from the form directly or after a successful OTP): capacity check, slot and notifications.
     *
     * @param  array{service:?Service, doctor:Doctor, specialty_id:?int, amount:?int, price_state:string, duration:int, previous:?Appointment}  $ctx
     */
    private function createAppointment(array $data, array $ctx, SlotService $slots, ?User $user, string $phone, bool $skipOtp): Appointment
    {
        $doctor = $ctx['doctor'];
        $service = $ctx['service'];
        $duration = max(5, (int) $ctx['duration']);

        // Protection against fake bookings: a maximum of 3 pending appointments
        // (for a registered patient by account, and for a guest by mobile number)
        $pendingQuery = Appointment::where('status', Appointment::PENDING)->whereDate('date', '>=', Carbon::today());
        $user
            ? $pendingQuery->where('user_id', $user->id)
            : $pendingQuery->where('patient_phone_hmac', PhoneHash::hash($phone));
        if ($pendingQuery->count() >= self::MAX_PENDING) {
            throw ValidationException::withMessages([
                'time' => 'عندك '.self::MAX_PENDING.' حجوزات لسه قيد الانتظار. استنى العيادة تأكدهم أو تواصل معاهم.',
            ]);
        }

        $appointment = DB::transaction(function () use ($data, $ctx, $doctor, $service, $duration, $slots, $user, $phone, $skipOtp) {
            if (! $slots->isAvailable($doctor, $data['date'], $data['time'], $duration, $service?->id)) {
                throw ValidationException::withMessages([
                    'time' => 'الميعاد ده اتحجز أو مش متاح، اختار ميعاد تاني.',
                ]);
            }

            $start = Carbon::createFromFormat('H:i', $data['time']);
            $end = $start->copy()->addMinutes($duration);

            // v53: overlap is prevented by the time range (the service duration can differ from one appointment to another)
            $overlapQuery = Appointment::where('doctor_id', $doctor->id)
                ->whereDate('date', $data['date'])
                ->whereNotIn('status', Appointment::FREES_SLOT)
                ->where('start_time', '<', $end->format('H:i:s'))
                ->where('end_time', '>', $start->format('H:i:s'));
            if ($doctor->isUnit()) {
                // The unit: a clash only within the same service, and other services run in parallel
                $overlapQuery->where('service_id', $service?->id);
            }
            $overlap = $overlapQuery->lockForUpdate()->exists();
            if ($overlap) {
                throw ValidationException::withMessages([
                    'time' => 'الميعاد ده بيتعارض مع حجز موجود، اختار ميعاد تاني.',
                ]);
            }

            try {
                return Appointment::create([
                    'code' => Appointment::makeCode(),
                    'user_id' => $user?->id, // A guest means no account
                    'doctor_id' => $doctor->id,
                    'service_id' => $service?->id,
                    'patient_name' => $data['patient_name'],
                    'patient_phone' => $phone,
                    'patient_email' => $user ? null : ($data['patient_email'] ?? null), // A registered patient is told on their account email
                    'notes' => $data['notes'] ?? null,
                    'amount_due' => (int) ($ctx['amount'] ?? 0),
                    // A historical copy taken at booking time: changing the service or the doctor later does not alter the old appointment
                    'service_name' => $service?->name,
                    'provider_name' => $doctor->name,
                    'specialty_name' => BookingRules::specialtyName($ctx['specialty_id'], $doctor),
                    'specialty_id' => $ctx['specialty_id'],
                    'duration_minutes' => $duration,
                    'price_state' => $ctx['price_state'],
                    'reexam_of_id' => $ctx['previous']?->id,
                    'payment_method' => 'cash',
                    'date' => $data['date'],
                    'start_time' => $start->format('H:i:s'),
                    'end_time' => $end->format('H:i:s'),
                    'status' => Appointment::PENDING,
                    'privacy_consented_at' => now(),
                    // A guest who passed the OTP has a confirmed mobile; a registered patient is confirmed by their account
                    'otp_verified_at' => ($skipOtp || ! Otp::enabled()) ? null : now(),
                    // The unique index here is the last line of defence against a double booking
                    'slot_key' => Appointment::slotKey($doctor->id, $data['date'], $data['time'], $doctor->isUnit() ? $service?->id : null),
                ]);
            } catch (QueryException $e) {
                throw ValidationException::withMessages([
                    'time' => 'حد تاني حجز الميعاد ده من لحظات، اختار ميعاد تاني.',
                ]);
            }
        });

        DB::table('appointment_status_logs')->insert([
            'appointment_id' => $appointment->id, 'from_status' => null, 'to_status' => Appointment::PENDING,
            'actor_type' => $user ? 'patient' : 'guest', 'actor_id' => $user?->id, 'created_at' => now(),
        ]);

        return $appointment;
    }

    /** After the appointment is created: notify the staff and redirect to the confirmation page */
    private function afterBookingCreated(Appointment $appointment, ?User $user)
    {
        // An internal notification to staff about the new appointment (database only). A failure does not stop the booking.
        try {
            $recipients = User::whereIn('role', [User::OWNER, User::ADMIN, User::SECRETARY])->get();
            Notification::send($recipients->filter()->unique('id'), new NewAppointmentForStaff($appointment->load('doctor')));
        } catch (\Throwable $e) {
            Log::warning('Staff new-appointment notification failed: '.$e->getMessage());
        }

        // A Telegram alert for staff (optional), without the patient's name or mobile
        StaffAlerts::newBooking($appointment);

        // A registered patient sees the appointment from their account, and a guest gets a confirmation page through a signed link (valid for 48 hours)
        if ($user) {
            return redirect()->route('booking.show', $appointment->code);
        }

        return redirect()->to(URL::temporarySignedRoute('booking.thanks', now()->addHours(48), ['code' => $appointment->code]));
    }

    /** The OTP entry page (guests only, and only while the feature is on) */
    public function otpForm(Request $request)
    {
        abort_unless(Otp::enabled() && $request->session()->has('booking_otp_token'), 404);

        return view('booking-otp');
    }

    /** Checking the code and completing the booking */
    public function otpVerify(Request $request, SlotService $slots)
    {
        abort_unless(Otp::enabled(), 404);
        $data = $request->validate(['code' => 'required|digits:6'], ['code.required' => 'اكتب الكود اللي وصلك.', 'code.digits' => 'الكود 6 أرقام.']);
        $token = (string) $request->session()->get('booking_otp_token', '');
        abort_unless($token !== '', 404);

        if (! Otp::verify($token, $data['code'])) {
            return back()->withErrors(['code' => 'الكود غلط أو منتهي الصلاحية. عندك محاولات محدودة وبعدها لازم تطلب كود جديد.']);
        }
        $payload = Otp::pullPayload($token);
        abort_unless(is_array($payload), 404);
        $request->session()->forget('booking_otp_token');
        Audit::log('otp.verified', null, null, '***'.substr((string) ($payload['patient_phone'] ?? ''), -4));

        // The same booking rules apply again when completing (nothing held from the earlier step is trusted without a check)
        $ctx = BookingRules::prepare($payload, null);
        $appointment = $this->createAppointment($payload, $ctx, $slots, null, $payload['patient_phone'], false);

        return $this->afterBookingCreated($appointment, null);
    }

    /** Resending a new code (with the same sending limits) */
    public function otpResend(Request $request)
    {
        abort_unless(Otp::enabled(), 404);
        $token = (string) $request->session()->get('booking_otp_token', '');
        $entry = $token !== '' ? Otp::entry($token) : null;
        abort_unless((bool) $entry, 404);

        if (! Otp::sendAllowed($entry['phone'], (string) $request->ip())) {
            return back()->withErrors(['code' => 'طلبات كتير في وقت قصير. استنى شوية وجرب تاني.']);
        }
        $payload = decrypt($entry['payload']);
        $request->session()->put('booking_otp_token', Otp::issue($payload, $entry['phone'], (string) $request->ip(), $payload['patient_email'] ?? null));

        return back()->with('ok', 'اتبعت كود جديد.');
    }

    /** The registered patient's appointment page: they see their own appointments only */
    public function show(Request $request, string $code)
    {
        $appointment = Appointment::with(['doctor', 'service'])
            ->where('user_id', Auth::guard('web')->id())
            ->where('code', strtoupper($code))->firstOrFail();

        return view('confirmation', [
            'appointment' => $appointment,
            'whatsappUrl' => $this->whatsappUrl($appointment),
            'isGuest' => false,
        ]);
    }

    /** The guest confirmation page: through a signed link (signed middleware) so nobody can guess booking codes */
    public function thanks(string $code)
    {
        $appointment = Appointment::with(['doctor', 'service'])
            ->where('code', strtoupper($code))->firstOrFail();

        return view('confirmation', [
            'appointment' => $appointment,
            'whatsappUrl' => $this->whatsappUrl($appointment),
            'isGuest' => true,
        ]);
    }

    private function whatsappUrl(Appointment $appointment): string
    {
        $text = "السلام عليكم، أنا {$appointment->patient_name}. حجزت ميعاد رقم {$appointment->code} "
            ."مع {$appointment->doctor->name} يوم {$appointment->date_label} الساعة {$appointment->time_label}. "
            .'عايز أأكد الحجز.';

        return 'https://wa.me/'.config('clinic.whatsapp').'?text='.rawurlencode($text);
    }

    /**
     * A daily cap per IP for guests: it stops someone making fake bookings with different mobile numbers
     * and filling the doctor's slots. The default is 6 bookings a day per IP (changeable in the settings).
     */
    private function guardGuestBookings(Request $request): void
    {
        if (Auth::guard('web')->check()) {
            return;
        }

        $cap = max(1, (int) Setting::get('booking_ip_daily_cap', '6'));
        $key = 'guest-bookings:'.$request->ip().':'.now()->toDateString();

        if (RateLimiter::tooManyAttempts($key, $cap)) {
            throw ValidationException::withMessages([
                'patient_phone' => 'عدد الحجوزات من الشبكة دي وصل الحد النهارده. جرّب بكرة أو اتصل بالعيادة مباشرة.',
            ]);
        }

        RateLimiter::hit($key, 86400);
    }
}
