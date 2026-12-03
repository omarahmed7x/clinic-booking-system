<?php

namespace App\Support;

use App\Models\Doctor;
use Illuminate\Support\Facades\Cache;

/**
 * ألوان أفاتار الأطباء كـCSS classes (dcol-<id>) بدل style مضمّن —
 * ده اللي بيسمح لـCSP يقفل style-src من غير 'unsafe-inline'.
 * الألوان محفوظة في قاعدة البيانات، فأي لون مش hex سداسي بيتجاهل (مفيش حقن CSS).
 */
class DoctorColors
{
    public static function css(): string
    {
        return Cache::remember('doctor-colors-css', 600, function () {
            $rules = Doctor::query()->get(['id', 'color'])
                ->filter(fn ($d) => preg_match('/^#[0-9a-fA-F]{6}$/', (string) $d->color) === 1)
                ->map(fn ($d) => '.dcol-'.$d->id.'{background:'.$d->color.'}')
                ->implode('');

            return $rules;
        });
    }
}
