<?php

namespace App\Support;

use App\Models\Doctor;
use Illuminate\Support\Facades\Cache;

/**
 * Doctor avatar colours as CSS classes (dcol-<id>) instead of an inline style;
 * that is what lets the CSP close style-src without 'unsafe-inline'.
 * The colours are stored in the database, so any colour that is not a six-digit hex is ignored (no CSS injection).
 */
class DoctorColors
{
    public static function css(): string
    {
        return Cache::remember('doctor-colors-css', 600, function () {
            // Every doctor has to get a colour: when none is stored or the value is not hex, one is taken from the palette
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
