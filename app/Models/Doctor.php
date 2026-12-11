<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The provider profile: a doctor, a lab or radiology technician, a physiotherapist, or a unit inside the clinic.
 * They all share one table so the schedule, leave, breaks and appointments work with the same code (v53).
 */
class Doctor extends Model
{
    public const TYPE_DOCTOR = 'doctor';

    public const TYPE_LAB = 'lab';

    public const TYPE_RADIOLOGY = 'radiology';

    public const TYPE_PHYSIO = 'physio';

    public const TYPE_UNIT = 'unit';

    public const TYPES = [
        self::TYPE_DOCTOR => 'دكتور',
        self::TYPE_LAB => 'فني تحاليل',
        self::TYPE_RADIOLOGY => 'فني أشعة',
        self::TYPE_PHYSIO => 'أخصائي علاج طبيعي',
        self::TYPE_UNIT => 'قسم / وحدة داخل العيادة',
    ];

    /** The doctor's display name: always the Arabic doctor prefix followed by the name (other providers keep their name as it is) */
    public function displayName(): string
    {
        $name = trim((string) $this->name);
        if (! $this->isDoctorProfile()) {
            return $name;
        }

        return str_starts_with($name, 'د.') ? $name : 'د. '.$name;
    }

    /** The clinic unit row that services with no doctor are booked against (it is not a doctor and has no account) */
    public function isUnit(): bool
    {
        return $this->provider_type === self::TYPE_UNIT;
    }

    public function isDoctorProfile(): bool
    {
        return ($this->provider_type ?: self::TYPE_DOCTOR) === self::TYPE_DOCTOR;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->provider_type ?: self::TYPE_DOCTOR] ?? self::TYPES[self::TYPE_DOCTOR];
    }

    /** Doctors only (for the public site: the home page, the doctor page and the sitemap) */
    public function scopeDoctorsOnly(Builder $q): Builder
    {
        return $q->where(fn ($w) => $w->where('provider_type', self::TYPE_DOCTOR)->orWhereNull('provider_type'));
    }

    /** The maximum number of doctors shown on the public home page */
    public const SITE_LIMIT = 6;

    protected $fillable = ['name', 'provider_type', 'specialty', 'bio', 'user_id', 'fee', 'slot_minutes', 'color', 'is_active', 'accepting_bookings', 'specialty_id', 'max_per_day', 'is_featured', 'sort_order', 'can_prescribe', 'schedule_locked', 'clinic_percent'];

    protected $casts = ['is_active' => 'boolean', 'is_featured' => 'boolean', 'can_prescribe' => 'boolean', 'schedule_locked' => 'boolean', 'clinic_percent' => 'integer', 'sort_order' => 'integer'];

    /** @return HasMany<WorkingHour, $this> */
    public function workingHours(): HasMany
    {
        return $this->hasMany(WorkingHour::class)->orderBy('weekday');
    }

    /** The primary specialty (shown on the card and the profile) @return BelongsTo<Specialty, $this> */
    public function specialtyModel(): BelongsTo
    {
        return $this->belongsTo(Specialty::class, 'specialty_id');
    }

    /** Every specialty of the provider (v53) @return BelongsToMany<Specialty, $this> */
    public function specialties(): BelongsToMany
    {
        return $this->belongsToMany(Specialty::class, 'doctor_specialty')->withTimestamps();
    }

    /** The services they offer, at what price and for how long (v53) @return BelongsToMany<Service, $this> */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'doctor_service')
            ->withPivot(['price', 'duration_minutes', 'is_active', 'source'])
            ->withTimestamps();
    }

    /** The active services they actually offer */
    public function activeServiceIds(): array
    {
        if ($this->relationLoaded('services')) {
            return $this->services->filter(fn ($s) => (bool) ($s->pivot->is_active ?? true))->pluck('id')->all();
        }

        return $this->services()->wherePivot('is_active', true)->pluck('services.id')->all();
    }

    /** Does they work in this specialty? (through the new link, falling back to the primary specialty when there is none) */
    public function hasSpecialty(?int $specialtyId): bool
    {
        if (! $specialtyId) {
            return true;
        }
        $ids = $this->relationLoaded('specialties')
            ? $this->specialties->pluck('id')->all()
            : $this->specialties()->pluck('specialties.id')->all();

        if (empty($ids)) {
            return (int) $this->specialty_id === (int) $specialtyId;
        }

        return in_array((int) $specialtyId, array_map('intval', $ids), true);
    }

    /** Do they offer this service? */
    public function offersService(?int $serviceId): bool
    {
        if (! $serviceId) {
            return true;
        }
        if ($this->relationLoaded('services')) {
            $row = $this->services->firstWhere('id', $serviceId);

            return $row !== null && (bool) ($row->pivot->is_active ?? true);
        }

        return $this->services()->whereKey($serviceId)->wherePivot('is_active', true)->exists();
    }

    /** @return BelongsTo<User, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<DoctorBreak, $this> */
    public function breaks(): HasMany
    {
        return $this->hasMany(DoctorBreak::class)->orderBy('weekday')->orderBy('start_time');
    }

    /** @return HasMany<DoctorLeave, $this> */
    public function leaves(): HasMany
    {
        return $this->hasMany(DoctorLeave::class)->orderBy('date');
    }

    /** @return HasMany<DoctorException, $this> */
    public function exceptions(): HasMany
    {
        return $this->hasMany(DoctorException::class)->orderBy('date');
    }

    /** @return HasMany<Appointment, $this> */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /** The doctor's photo is the profile photo of their account (they upload it from their account page) */
    public function getPhotoUrlAttribute(): ?string
    {
        return $this->account?->avatar_url;
    }

    /** Display order: sort_order, then the name */
    public function scopeOrdered($q)
    {
        return $q->orderBy('sort_order')->orderBy('name');
    }

    /** The first two letters for the avatar (the Arabic doctor prefixes are ignored) */
    public function getInitialAttribute(): string
    {
        $name = trim(preg_replace('/^(د\.?|دكتور|دكتورة)\s*/u', '', $this->name));

        $initial = mb_substr($name, 0, 1);

        return $initial !== '' ? $initial : 'د';
    }

    protected function casts(): array
    {
        return ['accepting_bookings' => 'boolean'];
    }
}
