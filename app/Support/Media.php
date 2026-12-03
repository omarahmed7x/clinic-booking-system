<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * مساعدات الصور المرفوعة: أبعاد الصورة (لعرض width/height ومنع القفزة في التصميم)
 * وتوليد نسخة مصغّرة محفوظة في الكاش.
 */
class Media
{
    /** أبعاد الصورة من القرص الخاص: [العرض, الطول] أو null لو الملف مش صورة معروفة */
    public static function dims(?string $path): ?array
    {
        static $cache = [];

        if (! $path) {
            return null;
        }
        if (array_key_exists($path, $cache)) {
            return $cache[$path];
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            return $cache[$path] = null;
        }

        $info = @getimagesizefromstring((string) $disk->get($path));

        return $cache[$path] = ($info && $info[0] > 0 && $info[1] > 0) ? [(int) $info[0], (int) $info[1]] : null;
    }
}
