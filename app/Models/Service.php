<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A service is the procedure or the kind of booking the patient asks for (new examination, lab tests, vaccinations...).
 * A service is independent of the specialty, but it can be tied to one or more specialties, and offered by one or more doctors.
 *
 * v53: the booking mode (specialty and doctor) now lives on the service itself, and the price and duration can differ per provider.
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

    /** A new examination: its price comes from each doctor's own examination fee, not one price for the service */
    public function isCheckup(): bool
    {
        return (bool) $this->is_checkup;
    }

    /** A re-examination: it has rules (an earlier booking, a validity period and the previous doctor) */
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

    /** The specialties linked to the service (empty means open to every specialty) @return BelongsToMany<Specialty, $this> */
    public function specialties(): BelongsToMany
    {
        return $this->belongsToMany(Specialty::class, 'service_specialty')->withTimestamps();
    }

    /** Who offers this service, at what price and for how long @return BelongsToMany<Doctor, $this> */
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

    /** A parent service with active sub-services? (then it is not booked itself, its children are) */
    public function isGroup(): bool
    {
        return $this->children()->where('is_active', true)->exists();
    }

    /** The services that actually appear in booking: active, and not a parent with active sub-services */
    public function scopeBookable(Builder $q): Builder
    {
        return $q->where('is_active', true)
            ->whereNotExists(function ($sub) {
                $sub->select(\DB::raw(1))->from('services as c')
                    ->whereColumn('c.parent_id', 'services.id')
                    ->where('c.is_active', true);
            });
    }

    /** The category the service appears under in lists */
    public function categoryLabel(): string
    {
        return (string) ($this->category ?: ($this->parent?->name ?: 'خدمات العيادة'));
    }

    /** The link row between the service and the provider (price, duration, active) with no extra query when it is loaded */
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

    /** The service price at a given provider. Returns ['amount' => int|null, 'state' => unset|free|paid] */
    public function priceForProvider(?Doctor $doctor): array
    {
        // A specific price for this doctor on this service
        $own = $this->pivotFor($doctor)?->price;

        if ($this->isCheckup()) {
            // A new examination: the price of the doctor's own examination fee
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

    /** The service duration at a given provider: the link duration, otherwise the service duration, otherwise the doctor's appointment length */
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
     * The amount due for any appointment (used everywhere since before v53): a new examination (or no service) is the doctor's examination fee,
     * and any other service is its price, otherwise the doctor's price on that service.
     */
    public static function priceFor(?self $service, Doctor $doctor): int
    {
        if (! $service || $service->isCheckup()) {
            return (int) $doctor->fee;
        }

        return (int) ($service->priceForProvider($doctor)['amount'] ?? 0);
    }

    /**
     * Service icons (real SVG from components/icon.blade.php).
     * The key stored in the database maps to a descriptive name.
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
