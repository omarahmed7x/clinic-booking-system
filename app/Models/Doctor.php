<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Doctor extends Model
{
    /** اسم الدكتور للعرض في الواجهة: «د. الاسم» دائمًا */
    public function displayName(): string
    {
        $name = trim((string) $this->name);

        return str_starts_with($name, 'د.') ? $name : 'د. '.$name;
    }

    /** أقصى عدد دكاترة بيظهروا في الصفحة الرئيسية للموقع */
    public const SITE_LIMIT = 6;

    protected $fillable = ['name', 'specialty', 'bio', 'user_id', 'fee', 'slot_minutes', 'color', 'is_active', 'accepting_bookings', 'specialty_id', 'max_per_day', 'is_featured', 'sort_order', 'can_prescribe', 'schedule_locked', 'clinic_percent'];

    protected $casts = ['is_active' => 'boolean', 'is_featured' => 'boolean', 'can_prescribe' => 'boolean', 'schedule_locked' => 'boolean', 'clinic_percent' => 'integer', 'sort_order' => 'integer'];

    /** @return HasMany<WorkingHour, $this> */
    public function workingHours(): HasMany
    {
        return $this->hasMany(WorkingHour::class)->orderBy('weekday');
    }

    /** @return BelongsTo<Specialty, $this> */
    public function specialtyModel(): BelongsTo
    {
        return $this->belongsTo(Specialty::class, 'specialty_id');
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

    /** صورة الدكتور = الصورة الشخصية لحسابه (بيصعدها هو من صفحة حسابه) */
    public function getPhotoUrlAttribute(): ?string
    {
        return $this->account?->avatar_url;
    }

    /** ترتيب العرض: sort_order ثم الاسم */
    public function scopeOrdered($q)
    {
        return $q->orderBy('sort_order')->orderBy('name');
    }

    /** أول حرفين للأفاتار (بنتجاهل "د." و "دكتور") */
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
