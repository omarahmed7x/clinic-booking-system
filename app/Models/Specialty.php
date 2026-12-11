<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Specialty extends Model
{
    protected $fillable = ['name', 'description', 'icon', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    /** The doctors whose primary specialty is this one @return HasMany<Doctor, $this> */
    public function doctors(): HasMany
    {
        return $this->hasMany(Doctor::class);
    }

    /** Every provider who works in this specialty (primary or additional), v53 @return BelongsToMany<Doctor, $this> */
    public function allDoctors(): BelongsToMany
    {
        return $this->belongsToMany(Doctor::class, 'doctor_specialty')->withTimestamps();
    }

    /** The services linked to this specialty @return BelongsToMany<Service, $this> */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'service_specialty')->withTimestamps();
    }

    /** The appointments recorded under this specialty when they were created @return HasMany<Appointment, $this> */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * The specialties shown in booking, read straight from the database every time.
     * Caching was removed, so any specialty added, renamed or removed has to appear in booking immediately.
     */
    public static function activeList()
    {
        return self::where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }
}
