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
            // كل دكتور لازم ياخد لون: لو مفيش لون محفوظ أو اللون مش hex، بناخد لون من الباليت
            $rules = Doctor::query()->get(['id', 'color'])
                ->map(function ($d) {
                    $color = (string) $d->color;
                    if (preg_match('/^#[0-9a-fA-F]{6}$/', $color) !== 1) {
                        $palette = ['#0e7490', '#7c3aed', '#0f766e', '#b91c1c', '#1d4ed8', '#a21caf', '#c2410c', '#047857'];
                        $color = $palette[$d->id % count($palette)];
                    }

                    return '.dcol-'.$d->id.'{background:'.$color.'}';
                })
                ->implode('');

            return $rules;
        });
    }
}
