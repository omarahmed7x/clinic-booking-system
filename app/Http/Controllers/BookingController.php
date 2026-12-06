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
use App\Support\Otp;
use App\Support\PhoneHash;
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

        return view('booking', [
            'user' => Auth::guard('web')->user(),
            'doctors' => Doctor::with('account:id,avatar_path')->where('is_active', true)->where('accepting_bookings', true)->ordered()->get(),
            'specialties' => Specialty::activeList(),
            'services' => Service::where('is_active', true)->get(),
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

    /** JSON: المواعيد المتاحة لدكتور في يوم معين (بيستدعيها الجافاسكريبت) */
    /** حالات الأيام الـ 14 الجاية (بتتغير حسب الدكتور المختار) — item */
    public function days(Request $request, SlotService $slots)
    {
        $doctor = null;
        if ($request->filled('doctor_id')) {
            $doctor = Doctor::where('is_active', true)->where('accepting_bookings', true)->find($request->integer('doctor_id'));
        }

        return response()->json([
            'days' => collect($slots->dayStates($doctor))->map(fn ($d) => $d + [
                'day_name' => WorkingHour::DAYS[$d['day']],
                'num' => Carbon::parse($d['date'])->day,
                'month' => Carbon::parse($d['date'])->locale('ar')->isoFormat('MMM'),
            ])->values(),
        ]);
    }

    public function slots(Request $request, SlotService $slots)
    {
        $data = $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'specialty_id' => 'nullable|exists:specialties,id',
            'date' => 'required|date_format:Y-m-d',
        ]);

        $doctor = Doctor::where('is_active', true)->where('accepting_bookings', true)->findOrFail($data['doctor_id']);

        return response()->json([
            'slots' => collect($slots->available($doctor, $data['date']))
                ->map(fn ($t) => ['value' => $t, 'label' => Appointment::arTime($t)])
                ->values(),
        ]);
    }

    public function store(StoreBookingRequest $request, SlotService $slots)
    {
        $data = $request->validated();

        // حماية من الحجوزات الوهمية للزوار (شغالة حتى لو الـ OTP مقفول)
        $this->guardGuestBookings($request);

        $doctor = Doctor::where('is_active', true)->where('accepting_bookings', true)->findOrFail($data['doctor_id']);
        // الدكتور لازم يكون من التخصص المختار (لو المريض اختار تخصص)
        if (filled($data['specialty_id'] ?? null) && (int) $doctor->specialty_id !== (int) $data['specialty_id']) {
            throw ValidationException::withMessages(['doctor_id' => 'الدكتور ده مش من التخصص المختار، اختار دكتور من نفس التخصص.']);
        }
        $user = Auth::guard('web')->user();
        $phone = RegisterController::normalizePhone($data['patient_phone']);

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

        $appointment = $this->createAppointment($data, $doctor, $slots, $user, $phone, (bool) $user);

        return $this->afterBookingCreated($appointment, $user);
    }

    /** إنشاء الحجز نفسه (من الفورم مباشرة أو بعد نجاح الـ OTP): فحص السعة + المكان + الإشعارات */
    private function createAppointment(array $data, ?Doctor $doctor, SlotService $slots, ?User $user, string $phone, bool $skipOtp): Appointment
    {
        $doctor ??= Doctor::where('is_active', true)->where('accepting_bookings', true)->findOrFail($data['doctor_id']);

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

        $appointment = DB::transaction(function () use ($data, $doctor, $slots, $user, $phone, $skipOtp) {
            if (! $slots->isAvailable($doctor, $data['date'], $data['time'])) {
                throw ValidationException::withMessages([
                    'time' => 'الميعاد ده اتحجز أو مش متاح، اختار ميعاد تاني.',
                ]);
            }

            $start = Carbon::createFromFormat('H:i', $data['time']);

            try {
                return Appointment::create([
                    'code' => Appointment::makeCode(),
                    'user_id' => $user?->id, // زائر = بدون حساب
                    'doctor_id' => $doctor->id,
                    'service_id' => $data['service_id'] ?? null,
                    'patient_name' => $data['patient_name'],
                    'patient_phone' => $phone,
                    'patient_email' => $user ? null : ($data['patient_email'] ?? null), // المسجّل بيتبلّغ على إيميل حسابه
                    'notes' => $data['notes'] ?? null,
                    'amount_due' => Service::priceFor(isset($data['service_id']) ? Service::find($data['service_id']) : null, $doctor),
                    'payment_method' => 'cash',
                    'date' => $data['date'],
                    'start_time' => $start->format('H:i:s'),
                    'end_time' => $start->copy()->addMinutes($doctor->slot_minutes)->format('H:i:s'),
                    'status' => Appointment::PENDING,
                    'privacy_consented_at' => now(),
                    // الزائر اللي عدّى الـ OTP موبايله متأكد؛ المسجّل متأكد بحسابه
                    'otp_verified_at' => ($skipOtp || ! Otp::enabled()) ? null : now(),
                    // الـ unique index هنا هو خط الدفاع الأخير ضد الحجز المزدوج
                    'slot_key' => Appointment::slotKey($doctor->id, $data['date'], $data['time']),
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

        $appointment = $this->createAppointment($payload, null, $slots, null, $payload['patient_phone'], false);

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
                'patient_phone' => 'عدد الحجوزات من الشبكة دي وصل الحد النهاردة. جرّب بكرة أو اتصل بالعيادة مباشرة.',
            ]);
        }

        RateLimiter::hit($key, 86400);
    }
}
