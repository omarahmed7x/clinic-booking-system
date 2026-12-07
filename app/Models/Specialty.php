<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Specialty extends Model
{
    protected $fillable = ['name', 'description', 'icon', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    /** الدكاترة اللي تخصصهم الأساسي هو ده @return HasMany<Doctor, $this> */
    public function doctors(): HasMany
    {
        return $this->hasMany(Doctor::class);
    }

    /** كل مقدمي الخدمة اللي بيعملوا التخصص ده (أساسي أو إضافي) — v53 @return BelongsToMany<Doctor, $this> */
    public function allDoctors(): BelongsToMany
    {
        return $this->belongsToMany(Doctor::class, 'doctor_specialty')->withTimestamps();
    }

    /** الخدمات المرتبطة بالتخصص ده @return BelongsToMany<Service, $this> */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'service_specialty')->withTimestamps();
    }

    /** الحجوزات اللي اتسجلت على التخصص ده وقت إنشائها @return HasMany<Appointment, $this> */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * التخصصات الظاهرة في الحجز — قراءة مباشرة من الداتابيز كل مرة.
     * اتشال الكاش في أي تخصص يتضاف/يتغير اسمه/يتشال لازم يبان في الحجز فورًا.
     */
    public static function activeList()
    {
        return self::where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }
}
