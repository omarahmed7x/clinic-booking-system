<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Specialty extends Model
{
    protected $fillable = ['name', 'description', 'icon', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    /** @return HasMany<Doctor, $this> */
    public function doctors(): HasMany
    {
        return $this->hasMany(Doctor::class);
    }

    /** قايمة التخصصات النشطة متخزنة في الكاش (بتتمسح عند أي تعديل) */
    /**
     * التخصصات الظاهرة، متخزنة في الكاش كمصفوفات عادية (مش موديلات)
     * عشان فك التسلسل يفضل آمن مع أي باك إند للكاش.
     */
    public static function activeCached()
    {
        $rows = Cache::rememberForever(
            'specialties.active.v2',
            fn () => self::where('is_active', true)->orderBy('name')->get(['id', 'name'])->toArray()
        );

        return collect($rows)->map(fn ($r) => (object) $r);
    }

    protected static function booted(): void
    {
        $flush = fn () => Cache::forget('specialties.active.v2');
        static::saved($flush);
        static::deleted($flush);
    }
}
