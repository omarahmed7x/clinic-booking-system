<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Helpers for uploaded images: the image dimensions (for width/height, so the layout does not jump)
 * and generating a thumbnail kept in the cache.
 */
class Media
{
    /** The image dimensions from the private disk: [width, height], or null when the file is not a known image type */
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
