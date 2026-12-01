<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Doctor extends Model
{
    protected $fillable = ['name', 'specialty', 'bio', 'user_id', 'fee', 'slot_minutes', 'color', 'is_active', 'accepting_bookings', 'specialty_id', 'max_per_day', 'is_featured', 'sort_order'];

    protected $casts = ['is_active' => 'boolean', 'is_featured' => 'boolean', 'sort_order' => 'integer'];

    public function workingHours(): HasMany
    {
        return $this->hasMany(WorkingHour::class)->orderBy('weekday');
    }

    public function specialtyModel(): BelongsTo
    {
        return $this->belongsTo(Specialty::class, 'specialty_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function breaks(): HasMany
    {
        return $this->hasMany(DoctorBreak::class)->orderBy('weekday')->orderBy('start_time');
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(DoctorLeave::class)->orderBy('date');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(DoctorException::class)->orderBy('date');
    }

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

        return mb_substr($name, 0, 1);
    }

    protected function casts(): array
    {
        return ['accepting_bookings' => 'boolean'];
    }
}
