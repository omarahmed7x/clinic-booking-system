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

    /** صفحة الحجز: متاحة للكل (زائر أو مريض مسجّل) */
    public function create(Request $request)
    {
        // دكتور مش متاح للحجز (موقوف مؤقتًا أو مش نشط): مفيش صفحة حجز ليه خالص
        if ($request->filled('doctor') && ! Doctor::where('is_active', true)->where('accepting_bookings', true)->whereKey($request->integer('doctor'))->exists()) {
            return redirect()->route('booking.create')->with('info', 'الحجز مع الدكتور ده متوقف مؤقتًا. اختار دكتور تاني أو كلّم العيادة.');
        }

        $services = BookingRules::bookableServices();
        $doctors = Doctor::with(['account:id,avatar_path', 'specialties:id,name', 'services' => fn ($w) => $w->wherePivot('is_active', true)])
            ->where('is_active', true)->where('accepting_bookings', true)
            ->where('provider_type', '<>', Doctor::TYPE_UNIT)
            ->ordered()->get();

        // إعدادات كل خدمة للواجهة: التخصص/الدكتور مطلوبين؟ السعر والمدة والتخصصات ومقدمي الخدمة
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
            // من كارت «أقرب ميعاد»: يوم وساعة جاهزين (بنتحقق من الصيغة بس، والتوافر بيتأكد وقت الحجز)
            'presetDate' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('date')) ? (string) $request->query('date') : null,
            'presetTime' => preg_match('/^\d{2}:\d{2}$/', (string) $request->query('time')) ? (string) $request->query('time') : null,
            'maxDate' => Carbon::today()->addDays(SlotService::MAX_DAYS_AHEAD)->toDateString(),
            'holidays' => Setting::holidays(),
            'closedWeekdays' => Setting::closedWeekdays(),
            'dayStates' => app(SlotService::class)->dayStates(null),
        ]);
    }

    /** JSON: المواعيد المتاحة لمقدم الخدمة في يوم معين (بيستدعيها الجافاسكريبت) */
    /** حالات الأيام الـ 14 الجاية (بتتغير حسب الدكتور المختار) — item */
    public function days(Request $request, SlotService $slots)
    {
        $doctor = null;
        if ($request->filled('doctor_id')) {
            $doctor = Doctor::where('is_active', true)->where('accepting_bookings', true)->find($request->integer('doctor_id'));
        }

        // مدة الخدمة بتأثر على المواعيد المتاحة (v53)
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
            // الدكتور لازم يقدّم الخدمة المختارة، وإلا مفيش مواعيد (مش بنعرض خيارات غلط)
            if (! $doctor || ($service && ! $doctor->offersService($service->id))) {
                return response()->json(['slots' => []]);
            }
        } elseif ($service && ! $service->requires_doctor) {
            // خدمة من غير دكتور: المواعيد بتتحسب على وحدة العيادة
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
     * JSON: التحقق من كود الكشف السابق لإعادة الكشف (من غير أي بيانات تواصل في الرد).
     * بيرجّع الدكتور الأصلي عشان نوجّه المريض ليه بدل ما نعرض كل الدكاترة.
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

        // حماية من الحجوزات الوهمية للزوار (شغالة حتى لو الـ OTP مقفول)
        $this->guardGuestBookings($request);

        $user = Auth::guard('web')->user();
        $phone = RegisterController::normalizePhone($data['patient_phone']);

        // كل قواعد الخدمة/التخصص/الدكتور/إعادة الكشف بتتحقق هنا على السيرفر
        $ctx = BookingRules::prepare($data, $user);
        $doctor = $ctx['doctor'];

        // OTP للزائر لما الميزة متفعّلة: الحجز بيتعمل بعد ما الموبايل يتأكد بكود
        if (! $user && Otp::enabled()) {
            // الكود بيوصل بالإيميل لو مفيش مزوّد SMS حقيقي: الإيميل وقتها إجباري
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
     * إنشاء الحجز نفسه (من الفورم مباشرة أو بعد نجاح الـ OTP): فحص السعة + المكان + الإشعارات.
     *
     * @param  array{service:?Service, doctor:Doctor, specialty_id:?int, amount:?int, price_state:string, duration:int, previous:?Appointment}  $ctx
     */
    private function createAppointment(array $data, array $ctx, SlotService $slots, ?User $user, string $phone, bool $skipOtp): Appointment
    {
        $doctor = $ctx['doctor'];
        $service = $ctx['service'];
        $duration = max(5, (int) $ctx['duration']);

        // حماية من الحجز الوهمي: حد أقصى 3 حجوزات قيد الانتظار
        // (للمريض بحسابه، وللزائر برقم موبايله)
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

            // v53: منع التداخل بالنطاق الزمني (مدة الخدمة ممكن تختلف من حجز لحجز)
            $overlapQuery = Appointment::where('doctor_id', $doctor->id)
                ->whereDate('date', $data['date'])
                ->whereNotIn('status', Appointment::FREES_SLOT)
                ->where('start_time', '<', $end->format('H:i:s'))
                ->where('end_time', '>', $start->format('H:i:s'));
            if ($doctor->isUnit()) {
                // الوحدة: التعارض جوه نفس الخدمة بس، والخدمات التانية بتشتغل بالتوازي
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
                    'user_id' => $user?->id, // زائر = بدون حساب
                    'doctor_id' => $doctor->id,
                    'service_id' => $service?->id,
                    'patient_name' => $data['patient_name'],
                    'patient_phone' => $phone,
                    'patient_email' => $user ? null : ($data['patient_email'] ?? null), // المسجّل بيتبلّغ على إيميل حسابه
                    'notes' => $data['notes'] ?? null,
                    'amount_due' => (int) ($ctx['amount'] ?? 0),
                    // نسخة تاريخية وقت الحجز: تعديل الخدمة أو الدكتور بعد كده مايغيّرش الحجز القديم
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
                    // الزائر اللي عدّى الـ OTP موبايله متأكد؛ المسجّل متأكد بحسابه
                    'otp_verified_at' => ($skipOtp || ! Otp::enabled()) ? null : now(),
                    // الـ unique index هنا هو خط الدفاع الأخير ضد الحجز المزدوج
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

    /** ما بعد إنشاء الحجز: إشعار الموظفين + التحويل لصفحة التأكيد */
    private function afterBookingCreated(Appointment $appointment, ?User $user)
    {
        // إشعار داخلي للموظفين بالحجز الجديد (قاعدة بيانات بس). فشله ما يوقفش الحجز.
        try {
            $recipients = User::whereIn('role', [User::OWNER, User::ADMIN, User::SECRETARY])->get();
            Notification::send($recipients->filter()->unique('id'), new NewAppointmentForStaff($appointment->load('doctor')));
        } catch (\Throwable $e) {
            Log::warning('Staff new-appointment notification failed: '.$e->getMessage());
        }

        // تنبيه Telegram للموظفين (اختياري): من غير اسم المريض أو موبايله
        StaffAlerts::newBooking($appointment);

        // مريض مسجّل يشوف حجزه من حسابه، والزائر ياخد صفحة تأكيد برابط موقّع (صلاحيته 48 ساعة)
        if ($user) {
            return redirect()->route('booking.show', $appointment->code);
        }

        return redirect()->to(URL::temporarySignedRoute('booking.thanks', now()->addHours(48), ['code' => $appointment->code]));
    }

    /** صفحة إدخال كود الـ OTP (الزائر بس ولما الميزة شغالة) */
    public function otpForm(Request $request)
    {
        abort_unless(Otp::enabled() && $request->session()->has('booking_otp_token'), 404);

        return view('booking-otp');
    }

    /** التحقق من الكود وإتمام الحجز */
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

        // نفس قواعد الحجز بتتطبق تاني وقت الإتمام (مفيش ثقة في أي بيانات محفوظة من غير تحقق)
        $ctx = BookingRules::prepare($payload, null);
        $appointment = $this->createAppointment($payload, $ctx, $slots, null, $payload['patient_phone'], false);

        return $this->afterBookingCreated($appointment, null);
    }

    /** إعادة إرسال كود جديد (بنفس حدود الإرسال) */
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

    /** صفحة حجز المريض المسجّل: يشوف حجوزاته هو بس */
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

    /** صفحة تأكيد الزائر: برابط موقّع (middleware signed) عشان محدش يخمّن أكواد الحجوزات */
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
     * سقف يومي لكل IP للزوار: بيمنع حد يعمل حجوزات وهمية بأرقام موبايل مختلفة
     * ويقفل مواعيد الدكتور. الافتراضي 6 حجوزات في اليوم لكل IP (قابل للتغيير من الإعدادات).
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
