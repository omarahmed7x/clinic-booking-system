<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Specialty;
use App\Models\User;
use App\Models\WorkingHour;
use App\Support\Audit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * إدارة الأطباء: إضافة دكتور = ملف + حساب دخول في فورم واحدة (v5).
 * مفيش مفهوم "ربط حساب بدكتور" منفصل: الحساب بيتعمل مع الملف في نفس الخطوة.
 */
class DoctorController extends Controller
{
    /** إيقاف/استئناف استقبال الحجوزات للدكتور مؤقتًا (الجدول والملف زي ما هما) */
    public function toggleBookings(Request $request, Doctor $doctor)
    {
        $doctor->update(['accepting_bookings' => ! $doctor->accepting_bookings]);
        Audit::log('doctor.toggle_bookings', $doctor, null, $doctor->accepting_bookings ? 'open' : 'paused');

        return back()->with('ok', $doctor->accepting_bookings ? 'استقبال الحجوزات اتفتح تاني.' : 'استقبال الحجوزات اتوقف مؤقتًا — المرضى مش هيقدروا يحجزوا معاه أونلاين.');
    }

    /** تصريح الكتابة والنشر لدكتور محدد (الطبقة 3). بيسحب ويرجّع من غير ما يمسح أي روشتة. */
    public function togglePrescribe(Doctor $doctor)
    {
        $doctor->update(['can_prescribe' => ! $doctor->can_prescribe]);
        Audit::log('doctor.toggle_prescribe', $doctor, null, $doctor->can_prescribe ? 'allowed' : 'revoked');

        return back()->with('ok', $doctor->can_prescribe ? 'الدكتور بقى يقدر يكتب روشتات.' : 'اتسحب من الدكتور تصريح كتابة الروشتات (القديم لسه ظاهر).');
    }

    public const USERNAME_REGEX = '/^[a-zA-Z0-9_.-]{3,30}$/';

    public function index()
    {
        return view('admin.doctors.index', ['doctors' => Doctor::with(['account:id,username,avatar_path'])->withCount('appointments')->ordered()->get()]);
    }

    public function create()
    {
        return view('admin.doctors.form', [
            'doctor' => new Doctor(['slot_minutes' => 30, 'color' => '#0d9488', 'is_active' => true, 'is_featured' => true, 'sort_order' => 0]),
            'hours' => $this->defaultHours(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $login = $request->validate([
            'username' => ['required', 'regex:'.self::USERNAME_REGEX, Rule::unique('users', 'username')],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
        ], [
            'username.required' => 'اسم المستخدم لحساب دخول الدكتور مطلوب.',
            'username.regex' => 'اسم المستخدم حروف إنجليزية أو أرقام من 3 لـ 30 (بدون مسافات)',
            'username.unique' => 'اسم المستخدم ده مستخدم قبل كده.',
            'password.required' => 'كلمة السر لحساب الدكتور مطلوبة.',
            'password.confirmed' => 'كلمتين السر مش متطابقين',
        ]);

        $doctor = DB::transaction(function () use ($data, $login) {
            $user = User::createWithRole([
                'name' => $data['name'],
                'username' => strtolower($login['username']),
                'password' => $login['password'],
            ], User::DOCTOR);
            $doctor = Doctor::create($data + ['user_id' => $user->id]);

            return $doctor;
        });
        Audit::log('doctor.created', $doctor);
        $this->saveHours($doctor, $request);

        return redirect()->route('admin.doctors.index')->with('ok', 'تمت إضافة الدكتور وحساب دخوله');
    }

    public function edit(Doctor $doctor)
    {
        $doctor->load('account:id,username');
        $hours = $this->defaultHours();
        foreach ($doctor->workingHours as $h) {
            $hours[$h->weekday] = [
                'start_time' => $h->start_time ? substr($h->start_time, 0, 5) : '',
                'end_time' => $h->end_time ? substr($h->end_time, 0, 5) : '',
                'is_off' => $h->is_off,
            ];
        }

        return view('admin.doctors.form', compact('doctor', 'hours'));
    }

    public function update(Request $request, Doctor $doctor)
    {
        $data = $this->validated($request, $doctor);
        $this->guardSlotOverlap($doctor, (int) $data['slot_minutes']);

        DB::transaction(function () use ($doctor, $data, $request) {
            $doctor->update($data);

            // دكتور قديم ملوش حساب؟ نقدر ننشئله حساب من نفس الفورم (اختياري)
            if (! $doctor->user_id && $request->filled('username')) {
                $login = $request->validate([
                    'username' => ['required', 'regex:'.self::USERNAME_REGEX, Rule::unique('users', 'username')],
                    'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
                ], [
                    'username.regex' => 'اسم المستخدم حروف إنجليزية أو أرقام من 3 لـ 30 (بدون مسافات)',
                    'username.unique' => 'اسم المستخدم ده مستخدم قبل كده.',
                    'password.required' => 'اكتب كلمة سر لحساب الدكتور الجديد.',
                    'password.confirmed' => 'كلمتين السر مش متطابقين',
                ]);
                $user = User::createWithRole([
                    'name' => $doctor->name,
                    'username' => strtolower($login['username']),
                    'password' => $login['password'],
                ], User::DOCTOR);
                $doctor->forceFill(['user_id' => $user->id])->save();
            }
        });
        Audit::log('doctor.updated', $doctor);
        $this->saveHours($doctor, $request);

        return redirect()->route('admin.doctors.index')->with('ok', 'تم حفظ التعديلات');
    }

    public function destroy(Doctor $doctor)
    {
        DB::transaction(function () use ($doctor) {
            Audit::log('doctor.deleted', $doctor);
            // حذف حساب الدخول المرتبط بالدكتور مع ملفه
            $account = $doctor->account;
            $doctor->forceFill(['user_id' => null])->save();
            $account?->delete();
            $doctor->delete();
        });

        return back()->with('ok', 'تم حذف الدكتور وحساب دخوله');
    }

    /**
     * تغيير مدة الميعاد مع وجود حجوزات جاية: كل حجز هيشغل من بدايته + المدة الجديدة،
     * فلو ده هيعمل تداخل بالوقت بين حجزين موجودين نمنع التغيير ونقول الأكواد.
     */
    private function guardSlotOverlap(Doctor $doctor, int $newSlot): void
    {
        if ($newSlot === (int) $doctor->slot_minutes) {
            return;
        }
        $byDay = Appointment::where('doctor_id', $doctor->id)
            ->whereIn('status', [Appointment::PENDING, Appointment::CONFIRMED])
            ->whereDate('date', '>=', Carbon::today())
            ->orderBy('date')->orderBy('start_time')
            ->get(['code', 'date', 'start_time'])
            ->groupBy(fn ($a) => $a->date->toDateString());
        $conflicts = [];
        foreach ($byDay as $day) {
            $prevEnd = null;
            foreach ($day as $a) {
                $start = Carbon::createFromFormat('H:i', substr((string) $a->start_time, 0, 5));
                if ($prevEnd && $start->lt($prevEnd)) {
                    $conflicts[] = $a->code;
                }
                $prevEnd = $start->copy()->addMinutes($newSlot);
            }
        }
        if ($conflicts) {
            throw ValidationException::withMessages([
                'slot_minutes' => "مدة {$newSlot} دقيقة هتعمل تداخل في حجوزات موجودة (".implode('، ', array_slice($conflicts, 0, 3)).(count($conflicts) > 3 ? ' وغيرها' : '').'). عدّل الحجوزات دي الأول أو سيب المدة زي ما هي.',
            ]);
        }
    }

    private function validated(Request $request, ?Doctor $doctor = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'specialty_id' => 'required|exists:specialties,id',
            'max_per_day' => 'nullable|integer|min:1|max:200',
            'bio' => 'nullable|string|max:1000',
            'fee' => 'required|integer|min:1',
            'slot_minutes' => 'required|integer|min:10|max:120',
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'hours.*.start_time' => 'nullable|date_format:H:i',
            'hours.*.end_time' => 'nullable|date_format:H:i',
            'clinic_percent' => 'nullable|integer|min:0|max:100',
        ]);
        unset($data['hours']);
        // نسبة العيادة: صاحب العيادة بس اللي يعدّلها (والمدير مايلمسهاش)
        if (! $request->user()->isOwner()) {
            unset($data['clinic_percent']);
        }
        $data['specialty'] = Specialty::findOrFail($data['specialty_id'])->name; // نسخة نصية للعرض
        $data['is_active'] = $request->boolean('is_active');
        // v45: الموقع بيسمح بـ6 دكاترة بس — بنرفض السابع من السيرفر مش من الواجهة بس
        $wantsFeatured = $request->boolean('is_featured');
        if ($wantsFeatured && ! $doctor?->is_featured) {
            $featured = Doctor::where('is_featured', true)->where('is_active', true)->count();
            if ($featured >= Doctor::SITE_LIMIT) {
                throw ValidationException::withMessages([
                    'is_featured' => 'الموقع بيسمح بـ'.Doctor::SITE_LIMIT.' دكاترة بس. اقفل «يظهر في الموقع» لدكتور تاني الأول.',
                ]);
            }
        }
        $data['is_featured'] = $wantsFeatured;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    private function saveHours(Doctor $doctor, Request $request): void
    {
        foreach (array_keys(WorkingHour::DAYS) as $day) {
            $row = $request->input("hours.$day", []);
            $off = ! empty($row['is_off']) || empty($row['start_time']) || empty($row['end_time'])
                || $row['end_time'] <= $row['start_time'];

            WorkingHour::updateOrCreate(
                ['doctor_id' => $doctor->id, 'weekday' => $day],
                [
                    'start_time' => $off ? null : $row['start_time'],
                    'end_time' => $off ? null : $row['end_time'],
                    'is_off' => $off,
                ]
            );
        }
    }

    private function defaultHours(): array
    {
        $h = [];
        foreach (array_keys(WorkingHour::DAYS) as $day) {
            $off = $day === 5; // الجمعة إجازة
            $h[$day] = ['start_time' => $off ? '' : '10:00', 'end_time' => $off ? '' : '18:00', 'is_off' => $off];
        }

        return $h;
    }
}
