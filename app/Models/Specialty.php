<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Specialty extends Model
{
    protected $fillable = ['name', 'description', 'icon', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    /** @return HasMany<Doctor, $this> */
    public function doctors(): HasMany
    {
        return $this->hasMany(Doctor::class);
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
