<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Doctor extends Model
{
    protected $fillable = ['name', 'specialty', 'bio', 'fee', 'slot_minutes', 'color', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function workingHours(): HasMany
    {
        return $this->hasMany(WorkingHour::class)->orderBy('weekday');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /** أول حرفين للأفاتار (بنتجاهل "د." و "دكتور") */
    public function getInitialAttribute(): string
    {
        $name = trim(preg_replace('/^(د\.?|دكتور|دكتورة)\s*/u', '', $this->name));

        return mb_substr($name, 0, 1);
    }
}
