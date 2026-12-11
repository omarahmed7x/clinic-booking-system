<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Service;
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
 * Doctor management: adding a doctor creates the profile and the sign-in account in one form (v5).
 * There is no separate link-an-account-to-a-doctor step: the account is created with the profile in the same action.
 */
class DoctorController extends Controller
{
    /** Temporarily stop or resume bookings for a doctor (the schedule and the profile stay as they are) */
    public function toggleBookings(Request $request, Doctor $doctor)
    {
        $doctor->update(['accepting_bookings' => ! $doctor->accepting_bookings]);
        Audit::log('doctor.toggle_bookings', $doctor, null, $doctor->accepting_bookings ? 'open' : 'paused');

        return back()->with('ok', $doctor->accepting_bookings ? 'استقبال الحجوزات اتفتح تاني.' : 'استقبال الحجوزات اتوقف مؤقتًا — المرضى مش هيقدروا يحجزوا معاه أونلاين.');
    }

    /** Writing and publishing permission for one doctor (layer 3). It withdraws and restores without deleting any prescription. */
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
            'doctor' => new Doctor(['slot_minutes' => 30, 'color' => '#0d9488', 'is_active' => true, 'is_featured' => true, 'sort_order' => 0, 'provider_type' => Doctor::TYPE_DOCTOR]),
            'hours' => $this->defaultHours(),
            'specialties' => Specialty::orderBy('name')->get(['id', 'name', 'is_active']),
            'services' => $allServices = Service::orderBy('name')->get(['id', 'name', 'is_active']),
            'selectedSpecialties' => [],
            // Like the old system's behaviour: a new doctor offers every service until the owner removes the ones they do not provide
            'selectedServices' => $allServices->mapWithKeys(fn ($s) => [$s->id => ['price' => null, 'duration' => null, 'active' => true]])->all(),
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
        $this->syncLinks($doctor, $request);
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

        $doctor->load(['specialties:id', 'services']);

        return view('admin.doctors.form', [
            'doctor' => $doctor,
            'hours' => $hours,
            'specialties' => Specialty::orderBy('name')->get(['id', 'name', 'is_active']),
            'services' => Service::orderBy('name')->get(['id', 'name', 'is_active']),
            'selectedSpecialties' => $doctor->specialties->pluck('id')->all(),
            'selectedServices' => $doctor->services->mapWithKeys(fn ($s) => [$s->id => [
                'price' => $s->pivot->price, 'duration' => $s->pivot->duration_minutes, 'active' => (bool) $s->pivot->is_active,
                'source' => (string) ($s->pivot->source ?? 'manual'),
            ]])->all(),
        ]);
    }

    public function update(Request $request, Doctor $doctor)
    {
        $data = $this->validated($request, $doctor);
        $this->guardSlotOverlap($doctor, (int) $data['slot_minutes']);

        DB::transaction(function () use ($doctor, $data, $request) {
            $doctor->update($data);

            // An existing doctor with no account? An account can be created for them from the same form (optional)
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
        $this->syncLinks($doctor, $request);
        $this->saveHours($doctor, $request);

        return redirect()->route('admin.doctors.index')->with('ok', 'تم حفظ التعديلات');
    }

    public function destroy(Doctor $doctor)
    {
        // v53: a provider that has appointments cannot be deleted (the cascade used to delete the appointments with it)
        $count = $doctor->appointments()->withTrashed()->count();
        if ($count > 0) {
            return back()->with('info', 'الدكتور ده عليه '.$count.' حجز، فمينفعش يتحذف. اقفل «ظاهر في الموقع» أو وقّف استقبال الحجوزات عشان ملفه وحجوزاته تفضل زي ما هي.');
        }

        DB::transaction(function () use ($doctor) {
            Audit::log('doctor.deleted', $doctor);
            // Delete the sign-in account linked to the doctor along with the profile
            $account = $doctor->account;
            $doctor->forceFill(['user_id' => null])->save();
            $account?->delete();
            $doctor->delete();
        });

        return back()->with('ok', 'تم حذف الدكتور وحساب دخوله');
    }

    /**
     * Changing the appointment duration while future appointments exist: every appointment keeps its start plus the new duration,
     * so if that would make two existing appointments overlap the change is refused and the codes are shown.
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
            'provider_type' => ['nullable', Rule::in(array_keys(Doctor::TYPES))],
            'specialty_id' => 'nullable|exists:specialties,id',
            'specialty_ids' => 'nullable|array',
            'specialty_ids.*' => 'integer|exists:specialties,id',
            'service_ids' => 'nullable|array',
            'service_ids.*' => 'integer|exists:services,id',
            'service_price' => 'nullable|array',
            'service_price.*' => 'nullable|integer|min:0|max:1000000',
            'service_duration' => 'nullable|array',
            'service_duration.*' => 'nullable|integer|min:5|max:240',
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
        // Provider type: doctor / lab technician / radiology technician / physiotherapist / a unit inside the clinic
        $type = $data['provider_type'] ?? ($doctor->provider_type ?? Doctor::TYPE_DOCTOR);
        $data['provider_type'] = array_key_exists($type, Doctor::TYPES) ? $type : Doctor::TYPE_DOCTOR;
        // Primary specialty: required for a doctor, not for a technician or a unit
        $specialtyIds = array_values(array_unique(array_map('intval', (array) ($data['specialty_ids'] ?? []))));
        // An edit does not send specialties at all (a partial request), so the doctor's specialties are left alone
        if ($doctor && ! array_key_exists('specialty_ids', $data) && ! array_key_exists('specialty_id', $data) && $doctor->specialty_id) {
            $specialtyIds = [(int) $doctor->specialty_id];
        }
        if (! empty($data['specialty_id'])) {
            array_unshift($specialtyIds, (int) $data['specialty_id']);
            $specialtyIds = array_values(array_unique($specialtyIds));
        }
        if ($data['provider_type'] === Doctor::TYPE_DOCTOR && empty($specialtyIds)) {
            throw ValidationException::withMessages(['specialty_id' => 'اختار تخصص للدكتور على الأقل.']);
        }
        $data['specialty_id'] = $specialtyIds[0] ?? null;
        unset($data['specialty_ids'], $data['service_ids'], $data['service_price'], $data['service_duration']);
        // Clinic percentage: only the clinic owner changes it (a manager cannot touch it)
        if (! $request->user()->isOwner()) {
            unset($data['clinic_percent']);
        }
        // A text copy for display (the primary specialty)
        $data['specialty'] = $data['specialty_id'] ? (Specialty::whereKey($data['specialty_id'])->value('name') ?? '') : '';
        $data['is_active'] = $request->boolean('is_active');
        // v45: the site allows 6 doctors only, so the seventh is refused by the server, not just by the interface
        $wantsFeatured = $request->boolean('is_featured') && $data['provider_type'] === Doctor::TYPE_DOCTOR;
        if ($wantsFeatured && ! $doctor?->is_featured) {
            $featured = Doctor::where('is_featured', true)->where('is_active', true)->doctorsOnly()->count();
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

    /** Update the provider's specialties and the services they offer (with a price and a duration per service) */
    private function syncLinks(Doctor $doctor, Request $request): void
    {
        $specialtyIds = array_map('intval', (array) $request->input('specialty_ids', []));
        if ($doctor->specialty_id) {
            $specialtyIds[] = (int) $doctor->specialty_id;
        }
        $doctor->specialties()->sync(array_values(array_unique($specialtyIds)));

        if (! $request->has('service_ids')) {
            return; // The form did not send services: leave the current links alone
        }

        $ids = array_map('intval', (array) $request->input('service_ids', []));
        $doctor->services()->detach(array_values(array_diff($doctor->services()->pluck('services.id')->all(), $ids)));

        foreach ($ids as $id) {
            $price = $request->input("service_price.$id");
            $duration = $request->input("service_duration.$id");
            $doctor->services()->syncWithoutDetaching([$id => [
                'price' => ($price === null || $price === '') ? null : (int) $price,
                'duration_minutes' => ($duration === null || $duration === '') ? null : (int) $duration,
                'is_active' => true,
            ]]);
        }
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
            $off = $day === 5; // Friday is a day off
            $h[$day] = ['start_time' => $off ? '' : '10:00', 'end_time' => $off ? '' : '18:00', 'is_off' => $off];
        }

        return $h;
    }
}
