<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * الخدمة = الإجراء أو نوع الحجز اللي العميل بيطلبه (كشف جديد، تحاليل، تطعيمات...).
 * الخدمة مستقلة عن التخصص، لكن ممكن تتخصص لواحد أو أكتر، وممكن تتقدّم من دكتور أو أكتر.
 *
 * v53: وضع الحجز (تخصص/دكتور) بقى على الخدمة نفسها، والسعر والمدة ممكن يختلفوا من مقدم خدمة للتاني.
 */
class Service extends Model
{
    protected $fillable = [
        'name', 'description', 'category', 'parent_id', 'price', 'price_set', 'icon', 'is_active',
        'is_checkup', 'requires_specialty', 'requires_doctor', 'duration_minutes', 'is_reexam',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_checkup' => 'boolean',
        'price_set' => 'boolean',
        'requires_specialty' => 'boolean',
        'requires_doctor' => 'boolean',
        'is_reexam' => 'boolean',
        'duration_minutes' => 'integer',
        'parent_id' => 'integer',
    ];

    /** «كشف جديد»: سعره لكل دكتور من سعر كشفه، مش سعر واحد للخدمة */
    public function isCheckup(): bool
    {
        return (bool) $this->is_checkup;
    }

    /** «إعادة كشف»: ليها قواعد (حجز سابق + مدة صلاحية + الدكتور السابق) */
    public function isReexam(): bool
    {
        return (bool) $this->is_reexam;
    }

    /** @return BelongsTo<Service, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<Service, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('name');
    }

    /** التخصصات المرتبطة بالخدمة (فاضية = مفتوحة لكل التخصصات) @return BelongsToMany<Specialty, $this> */
    public function specialties(): BelongsToMany
    {
        return $this->belongsToMany(Specialty::class, 'service_specialty')->withTimestamps();
    }

    /** مين بيقدّم الخدمة دي وبكام وفي قد إيه @return BelongsToMany<Doctor, $this> */
    public function providers(): BelongsToMany
    {
        return $this->belongsToMany(Doctor::class, 'doctor_service')
            ->withPivot(['price', 'duration_minutes', 'is_active', 'source'])
            ->withTimestamps();
    }

    /** @return HasMany<Appointment, $this> */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /** خدمة أب لخدمات فرعية مفعّلة؟ (ساعتها هي نفسها مش بتحجز، بتحجز أبناؤها) */
    public function isGroup(): bool
    {
        return $this->children()->where('is_active', true)->exists();
    }

    /** الخدمات اللي تظهر فعلاً في الحجز: مفعّلة، ومش أب لخدمات فرعية مفعّلة */
    public function scopeBookable(Builder $q): Builder
    {
        return $q->where('is_active', true)
            ->whereNotExists(function ($sub) {
                $sub->select(\DB::raw(1))->from('services as c')
                    ->whereColumn('c.parent_id', 'services.id')
                    ->where('c.is_active', true);
            });
    }

    /** التصنيف اللي بتظهر تحته الخدمة في القوايم */
    public function categoryLabel(): string
    {
        return (string) ($this->category ?: ($this->parent?->name ?: 'خدمات العيادة'));
    }

    /** صف الربط بين الخدمة ومقدم الخدمة (سعر/مدة/تفعيل) من غير استعلام زيادة لو محمّل */
    public function pivotFor(?Doctor $doctor): ?object
    {
        if (! $doctor) {
            return null;
        }
        if ($this->relationLoaded('providers')) {
            $row = $this->providers->firstWhere('id', $doctor->id);

            return $row?->pivot;
        }

        return $this->providers()->whereKey($doctor->id)->first()?->pivot;
    }

    /** سعر الخدمة لمقدم خدمة معيّن. بيرجّع ['amount' => int|null, 'state' => unset|free|paid] */
    public function priceForProvider(?Doctor $doctor): array
    {
        // سعر مخصوص للدكتور على الخدمة دي
        $own = $this->pivotFor($doctor)?->price;

        if ($this->isCheckup()) {
            // «كشف جديد»: سعر الكشف بتاع الدكتور نفسه
            $amount = $own !== null ? (int) $own : (int) ($doctor?->fee ?? 0);

            return ['amount' => $amount, 'state' => $amount > 0 ? 'paid' : 'free'];
        }

        if ($own !== null) {
            return ['amount' => (int) $own, 'state' => (int) $own > 0 ? 'paid' : 'free'];
        }
        if (! $this->price_set) {
            return ['amount' => null, 'state' => 'unset'];
        }

        return ['amount' => (int) $this->price, 'state' => ((int) $this->price) > 0 ? 'paid' : 'free'];
    }

    /** مدة الخدمة عند مقدم خدمة معيّن: مدة الربط، وإلا مدة الخدمة، وإلا مدة الموعد عند الدكتور */
    public function durationForProvider(?Doctor $doctor): int
    {
        $own = $this->pivotFor($doctor)?->duration_minutes;

        foreach ([$own, $this->duration_minutes, $doctor?->slot_minutes] as $candidate) {
            if ($candidate !== null && (int) $candidate > 0) {
                return (int) $candidate;
            }
        }

        return 30;
    }

    /**
     * السعر المستحق لأي حجز (المستخدم في كل مكان من قبل v53): «كشف جديد» (أو بدون خدمة) = سعر كشف الدكتور،
     * وأي خدمة تانية = سعرها، وإلا سعر الدكتور على الخدمة.
     */
    public static function priceFor(?self $service, Doctor $doctor): int
    {
        if (! $service || $service->isCheckup()) {
            return (int) $doctor->fee;
        }

        return (int) ($service->priceForProvider($doctor)['amount'] ?? 0);
    }

    /**
     * أيقونات الخدمات (SVG حقيقية من components/icon.blade.php).
     * المفتاح اللي بيتخزن في قاعدة البيانات => اسم وصفي.
     */
    public const ICONS = [
        'stethoscope' => 'سماعة طبيب',
        'repeat' => 'متابعة / إعادة',
        'flask' => 'تحاليل',
        'syringe' => 'تطعيم',
        'heart' => 'قلب',
        'baby' => 'أطفال',
        'bone' => 'عظام',
        'sparkles' => 'تجميل',
        'pill' => 'علاج',
        'eye' => 'نظر',
        'tooth' => 'أسنان',
        'brain' => 'نفسي وعصبي',
        'activity' => 'نشاط / طبي عام',
        'scan' => 'أشعة',
    ];
}
