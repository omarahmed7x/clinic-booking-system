<?php

namespace App\Support;

use App\Models\Doctor;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * The booking rules in one place: the service decides whether the specialty is required, whether the doctor is required,
 * who is qualified to offer it, and the price and duration. The site and reception use the same code,
 * and all of these checks run on the server, not in the browser.
 */
class BookingRules
{
    /** The services shown in booking (active, and not a parent with active sub-services) */
    public static function bookableServices(): Collection
    {
        // v58: new examination is always the first service in the booking list, and the rest keep a fixed order (category, then name)
        // Before this the order was category then name, so re-examination came before new examination.
        return Service::bookable()
            ->with(['parent:id,name', 'specialties:id,name', 'providers' => fn ($q) => $q->wherePivot('is_active', true)])
            ->orderByRaw('CASE WHEN services.is_checkup = 1 THEN 0 ELSE 1 END')
            ->orderBy('category')->orderBy('name')
            ->get();
    }

    /** A service from its id (it has to exist and be active); null means a plain examination, as in the old system */
    public static function resolveService(mixed $serviceId): ?Service
    {
        if ($serviceId === null || $serviceId === '') {
            return null;
        }

        $service = Service::with(['specialties:id,name', 'providers' => fn ($q) => $q->wherePivot('is_active', true)])
            ->find((int) $serviceId);

        if (! $service) {
            throw ValidationException::withMessages(['service_id' => 'الخدمة دي مش موجودة. اختار خدمة من القايمة.']);
        }
        if (! $service->is_active) {
            throw ValidationException::withMessages(['service_id' => 'الخدمة دي مش متاحة للحجز حاليًا. اختار خدمة تانية.']);
        }
        if ($service->isGroup()) {
            throw ValidationException::withMessages(['service_id' => 'اختار الخدمة الفرعية المطلوبة من تحت '.$service->name.'.']);
        }

        return $service;
    }

    /** Does the service require a specialty? (no service means a plain examination, where the specialty is optional as it was) */
    public static function requiresSpecialty(?Service $service): bool
    {
        return $service ? (bool) $service->requires_specialty : false;
    }

    /** Does the service require a provider? */
    public static function requiresDoctor(?Service $service): bool
    {
        return $service ? (bool) $service->requires_doctor : true;
    }

    /** The specialties allowed for the service (empty means every active specialty) */
    public static function allowedSpecialties(?Service $service): Collection
    {
        $all = Specialty::activeList();

        if (! $service) {
            return $all;
        }
        $ids = $service->relationLoaded('specialties')
            ? $service->specialties->pluck('id')->all()
            : $service->specialties()->pluck('specialties.id')->all();

        if (empty($ids)) {
            return $all;
        }

        return $all->whereIn('id', array_map('intval', $ids))->values();
    }

    /**
     * Who can offer this service: actually linked to it, active, accepting bookings,
     * and when a specialty is chosen they have to work in it.
     */
    public static function eligibleProviders(?Service $service, ?int $specialtyId = null): Collection
    {
        $q = Doctor::query()
            ->where('is_active', true)
            ->where('accepting_bookings', true)
            ->with(['specialties:id,name', 'services' => fn ($w) => $w->wherePivot('is_active', true)])
            ->ordered();

        if ($service) {
            // Note: wherePivot inside whereHas produces a phantom column called pivot, so the table name is written out explicitly
            $q->whereHas('services', fn ($w) => $w->whereKey($service->id)->where('doctor_service.is_active', true));
        }

        $providers = $q->get();

        if ($specialtyId) {
            $providers = $providers->filter(fn (Doctor $d) => $d->hasSpecialty($specialtyId))->values();
        }

        return $providers;
    }

    /** The clinic unit: the default provider for services that do not want a doctor */
    public static function unitProvider(): Doctor
    {
        $unit = Doctor::where('provider_type', Doctor::TYPE_UNIT)->orderBy('id')->first();
        if ($unit) {
            return $unit;
        }

        return Doctor::create([
            'name' => 'وحدة العيادة',
            'provider_type' => Doctor::TYPE_UNIT,
            'specialty' => '',
            'bio' => 'الخدمات اللي بتتقدم من العيادة نفسها من غير دكتور معيّن.',
            'fee' => 0,
            'slot_minutes' => 30,
            'color' => '#64748b',
            'is_active' => true,
            'accepting_bookings' => true,
            'is_featured' => false,
            'sort_order' => 999,
        ]);
    }

    /** The amount due: ['amount' => int|null, 'state' => unset|free|paid] */
    public static function price(?Service $service, Doctor $doctor): array
    {
        if (! $service) {
            return ['amount' => (int) $doctor->fee, 'state' => ((int) $doctor->fee) > 0 ? 'paid' : 'free'];
        }

        return $service->priceForProvider($doctor);
    }

    /** The appointment duration in minutes */
    public static function duration(?Service $service, Doctor $doctor): int
    {
        return $service ? $service->durationForProvider($doctor) : max(5, (int) $doctor->slot_minutes);
    }

    /**
     * Building the whole appointment from the form data (site and reception).
     * It throws a ValidationException with Arabic messages when any condition is not met.
     *
     * @return array{service:?Service, doctor:Doctor, specialty_id:?int, amount:?int, price_state:string, duration:int, previous:?object}
     */
    public static function prepare(array $data, ?User $user = null): array
    {
        $service = self::resolveService($data['service_id'] ?? null);
        $specialtyId = filled($data['specialty_id'] ?? null) ? (int) $data['specialty_id'] : null;
        $doctorId = filled($data['doctor_id'] ?? null) ? (int) $data['doctor_id'] : null;

        // Re-examination: an eligible earlier booking is required, and it points to the original doctor according to the clinic's policy
        $previous = null;
        $forcedSpecialty = null;
        if ($service && $service->isReexam()) {
            $previous = Reexam::require((string) ($data['previous_code'] ?? ''), $user, (string) ($data['patient_phone'] ?? ''));
            if (Reexam::linksPreviousDoctor()) {
                $doctorId = (int) $previous->doctor_id;
                // The specialty is also taken from the earlier booking, not from the patient's choice
                $forcedSpecialty = $previous->specialty_id ?: $previous->doctor?->specialty_id;
            }
        }
        if ($forcedSpecialty) {
            $specialtyId = (int) $forcedSpecialty;
        }

        // The specialty
        if (self::requiresSpecialty($service)) {
            if (! $specialtyId) {
                throw ValidationException::withMessages(['specialty_id' => 'الخدمة دي محتاجة اختيار التخصص.']);
            }
            $allowed = self::allowedSpecialties($service);
            if (! $forcedSpecialty && ! $allowed->contains('id', $specialtyId)) {
                throw ValidationException::withMessages(['specialty_id' => 'التخصص ده مش متاح للخدمة المختارة.']);
            }
        } else {
            // The service does not ask for a specialty, so any specialty coming from the form is ignored
            $specialtyId = null;
        }

        // The provider
        if (self::requiresDoctor($service)) {
            if (! $doctorId) {
                throw ValidationException::withMessages(['doctor_id' => 'اختار '.($service ? 'مقدم الخدمة' : 'الدكتور').' الأول.']);
            }
            $doctor = Doctor::with(['specialties:id,name', 'services' => fn ($w) => $w->wherePivot('is_active', true)])->find($doctorId);
            if (! $doctor) {
                throw ValidationException::withMessages(['doctor_id' => 'الدكتور ده مش موجود.']);
            }
            if (! $doctor->is_active) {
                throw ValidationException::withMessages(['doctor_id' => 'الدكتور ده مش نشط حاليًا. اختار دكتور تاني.']);
            }
            if (! $doctor->accepting_bookings) {
                throw ValidationException::withMessages(['doctor_id' => 'استقبال الحجوزات مع الدكتور ده متوقف مؤقتًا. اختار دكتور تاني.']);
            }
            if ($service && ! $doctor->offersService($service->id)) {
                throw ValidationException::withMessages(['doctor_id' => 'الدكتور ده مش بيقدّم الخدمة المختارة. اختار دكتور تاني.']);
            }
            if ($specialtyId && ! $doctor->hasSpecialty($specialtyId)) {
                throw ValidationException::withMessages(['doctor_id' => 'الدكتور ده مش من التخصص المختار، اختار دكتور من نفس التخصص.']);
            }
        } else {
            // No provider is required, so the appointment is recorded against the clinic unit instead of forcing a random doctor
            $doctor = self::unitProvider();
            if ($specialtyId && ! $doctor->hasSpecialty($specialtyId)) {
                $specialtyId = null;
            }
        }

        $price = self::price($service, $doctor);

        return [
            'service' => $service,
            'doctor' => $doctor,
            'specialty_id' => $specialtyId ?: ($doctor->specialty_id ? (int) $doctor->specialty_id : null),
            'amount' => $price['amount'],
            'price_state' => $price['state'],
            'duration' => self::duration($service, $doctor),
            'previous' => $previous,
        ];
    }

    /** The specialty name at booking time (a historical copy) */
    public static function specialtyName(?int $specialtyId, Doctor $doctor): ?string
    {
        if ($specialtyId) {
            $name = Specialty::whereKey($specialtyId)->value('name');
            if ($name) {
                return $name;
            }
        }

        return $doctor->specialty ?: null;
    }

    /** Do the settings allow re-examination at all? */
    public static function reexamEnabled(): bool
    {
        return Reexam::validityDays() > 0 && (string) Setting::get('reexam_enabled', '1') === '1';
    }
}
