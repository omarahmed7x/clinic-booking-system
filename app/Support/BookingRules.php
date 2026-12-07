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
 * قواعد الحجز في مكان واحد: الخدمة بتحدد هل التخصص مطلوب، هل الدكتور مطلوب،
 * مين مؤهل يقدّمها، والسعر والمدة. الموقع والاستقبال بيستخدموا نفس الكود،
 * وكل الفحوصات دي بتتنفذ على السيرفر مش في المتصفح.
 */
class BookingRules
{
    /** الخدمات اللي تظهر في الحجز (مفعّلة ومش أب لخدمات فرعية مفعّلة) */
    public static function bookableServices(): Collection
    {
        // v58: «كشف جديد» أول خدمة في قايمة الحجز دايمًا، والباقي بترتيب ثابت (تصنيف ثم اسم)
        // — قبل كده الترتيب كان تصنيف ثم اسم، فكانت «إعادة كشف» بتسبق «كشف جديد».
        return Service::bookable()
            ->with(['parent:id,name', 'specialties:id,name', 'providers' => fn ($q) => $q->wherePivot('is_active', true)])
            ->orderByRaw('CASE WHEN services.is_checkup = 1 THEN 0 ELSE 1 END')
            ->orderBy('category')->orderBy('name')
            ->get();
    }

    /** خدمة من الـ id (لازم تكون موجودة ومفعّلة) — null معناها «كشف عادي» زي النظام القديم */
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

    /** الخدمة بتطلب تخصص؟ (بدون خدمة = كشف عادي: التخصص اختياري زي ما كان) */
    public static function requiresSpecialty(?Service $service): bool
    {
        return $service ? (bool) $service->requires_specialty : false;
    }

    /** الخدمة بتطلب مقدم خدمة؟ */
    public static function requiresDoctor(?Service $service): bool
    {
        return $service ? (bool) $service->requires_doctor : true;
    }

    /** التخصصات المسموحة للخدمة (فاضية = كل التخصصات المفعّلة) */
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
     * مين يقدر يقدّم الخدمة دي: مربوط بيها فعلاً، نشط، بيستقبل حجوزات،
     * ولو فيه تخصص مختار لازم يكون بيعمله.
     */
    public static function eligibleProviders(?Service $service, ?int $specialtyId = null): Collection
    {
        $q = Doctor::query()
            ->where('is_active', true)
            ->where('accepting_bookings', true)
            ->with(['specialties:id,name', 'services' => fn ($w) => $w->wherePivot('is_active', true)])
            ->ordered();

        if ($service) {
            // ملاحظة: wherePivot جوه whereHas بتطلع عمود وهمي اسمه "pivot"، فبنكتب اسم الجدول صريح
            $q->whereHas('services', fn ($w) => $w->whereKey($service->id)->where('doctor_service.is_active', true));
        }

        $providers = $q->get();

        if ($specialtyId) {
            $providers = $providers->filter(fn (Doctor $d) => $d->hasSpecialty($specialtyId))->values();
        }

        return $providers;
    }

    /** وحدة العيادة: مقدم الخدمة الافتراضي للخدمات اللي مش عايزة دكتور */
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

    /** السعر المستحق: ['amount' => int|null, 'state' => unset|free|paid] */
    public static function price(?Service $service, Doctor $doctor): array
    {
        if (! $service) {
            return ['amount' => (int) $doctor->fee, 'state' => ((int) $doctor->fee) > 0 ? 'paid' : 'free'];
        }

        return $service->priceForProvider($doctor);
    }

    /** مدة الحجز بالدقايق */
    public static function duration(?Service $service, Doctor $doctor): int
    {
        return $service ? $service->durationForProvider($doctor) : max(5, (int) $doctor->slot_minutes);
    }

    /**
     * تجهيز الحجز بالكامل من بيانات الفورم (الموقع والاستقبال).
     * بترمي ValidationException برسائل عربية لو أي شرط مش متحقق.
     *
     * @return array{service:?Service, doctor:Doctor, specialty_id:?int, amount:?int, price_state:string, duration:int, previous:?object}
     */
    public static function prepare(array $data, ?User $user = null): array
    {
        $service = self::resolveService($data['service_id'] ?? null);
        $specialtyId = filled($data['specialty_id'] ?? null) ? (int) $data['specialty_id'] : null;
        $doctorId = filled($data['doctor_id'] ?? null) ? (int) $data['doctor_id'] : null;

        // إعادة الكشف: لازم حجز سابق مؤهل، وبيوجّه للدكتور الأصلي حسب سياسة العيادة
        $previous = null;
        $forcedSpecialty = null;
        if ($service && $service->isReexam()) {
            $previous = Reexam::require((string) ($data['previous_code'] ?? ''), $user, (string) ($data['patient_phone'] ?? ''));
            if (Reexam::linksPreviousDoctor()) {
                $doctorId = (int) $previous->doctor_id;
                // التخصص كمان بيتاخد من الحجز السابق، مش من اختيار المريض
                $forcedSpecialty = $previous->specialty_id ?: $previous->doctor?->specialty_id;
            }
        }
        if ($forcedSpecialty) {
            $specialtyId = (int) $forcedSpecialty;
        }

        // التخصص
        if (self::requiresSpecialty($service)) {
            if (! $specialtyId) {
                throw ValidationException::withMessages(['specialty_id' => 'الخدمة دي محتاجة اختيار التخصص.']);
            }
            $allowed = self::allowedSpecialties($service);
            if (! $forcedSpecialty && ! $allowed->contains('id', $specialtyId)) {
                throw ValidationException::withMessages(['specialty_id' => 'التخصص ده مش متاح للخدمة المختارة.']);
            }
        } else {
            // الخدمة مش طالبة تخصص: أي تخصص جاي من الفورم بيتجاهل
            $specialtyId = null;
        }

        // مقدم الخدمة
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
            // مفيش مقدم خدمة مطلوب: الحجز بيتسجّل على وحدة العيادة بدل ما نفرض دكتور عشوائي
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

    /** اسم التخصص وقت الحجز (نسخة تاريخية) */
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

    /** هل الإعدادات بتخلي إعادة الكشف متاحة أصلًا؟ */
    public static function reexamEnabled(): bool
    {
        return Reexam::validityDays() > 0 && (string) Setting::get('reexam_enabled', '1') === '1';
    }
}
