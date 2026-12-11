<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serving uploaded images (staff avatars and the clinic logo) from a private disk through a route,
 * with no reliance on the storage:link symlink, so it works on Windows/Laragon
 * and on php artisan serve and on any hosting.
 */
class MediaController extends Controller
{
    private const MIME = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

    /** The allowed thumbnail sizes. Any other number is ignored (no arbitrary generation) */
    private const THUMB_WIDTHS = [48, 64, 96, 160];

    /** A staff member's or doctor's photo. Public (it appears on the doctor cards on the site) */
    public function avatar(Request $request, User $user): Response
    {
        abort_unless($user->avatar_path && str_starts_with($user->avatar_path, 'avatars/'), 404);

        $w = (int) $request->query('w', 0);

        return in_array($w, self::THUMB_WIDTHS, true)
            ? $this->thumbnail($request, $user->avatar_path, $w)
            : $this->stream($request, $user->avatar_path);
    }

    /** The clinic logo. Public */
    public function logo(Request $request): Response
    {
        $path = (string) Setting::get('clinic_logo', '');
        abort_unless($path && str_starts_with($path, 'logo/'), 404);

        return $this->stream($request, $path);
    }

    /** The file fingerprint (path, size and modification time): it changes with every new image */
    private function etag(string $path, string $salt = ''): string
    {
        $disk = Storage::disk('local');

        return '"'.sha1($path.'|'.$disk->size($path).'|'.$disk->lastModified($path).'|'.$salt).'"';
    }

    /** The original file: it supports ETag/304 and If-Modified-Since, so the image is not downloaded again needlessly */
    private function stream(Request $request, string $path): Response
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        abort_unless(isset(self::MIME[$ext]), 404);

        $etag = $this->etag($path);
        $modified = $disk->lastModified($path);

        if ($this->fresh($request, $etag, $modified)) {
            return response('', 304, ['ETag' => $etag, 'Cache-Control' => 'public, max-age=86400']);
        }

        return response()->stream(
            function () use ($disk, $path) {
                $stream = $disk->readStream($path);
                fpassthru($stream);
                if (is_resource($stream)) {
                    fclose($stream);
                }
            },
            200,
            [
                'Content-Type' => self::MIME[$ext],
                'Content-Length' => (string) $disk->size($path),
                // A one-day cache, and the link carries ?v= from the modification time, so a new image is fetched immediately
                'Cache-Control' => 'public, max-age=86400',
                'ETag' => $etag,
                'Last-Modified' => gmdate('D, d M Y H:i:s', $modified).' GMT',
                'X-Content-Type-Options' => 'nosniff',
                'Content-Disposition' => 'inline; filename="image.'.$ext.'"',
            ]
        );
    }

    /** A thumbnail (GD) saved in storage/app/thumbs: the first request generates it and the rest read it */
    private function thumbnail(Request $request, string $path, int $width): Response
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);
        abort_unless(extension_loaded('gd'), 404);

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        abort_unless(isset(self::MIME[$ext]), 404);

        $dir = 'thumbs';
        $target = $dir.'/'.sha1($path.'|'.$disk->lastModified($path).'|'.$width).'.jpg';

        if (! $disk->exists($target)) {
            abort_unless($this->makeThumb($path, $target, $width), 404);
        }

        $etag = $this->etag($target);
        if ($this->fresh($request, $etag, $disk->lastModified($target))) {
            return response('', 304, ['ETag' => $etag, 'Cache-Control' => 'public, max-age=604800']);
        }

        return response()->file($disk->path($target), [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'public, max-age=604800',
            'ETag' => $etag,
            'Last-Modified' => gmdate('D, d M Y H:i:s', $disk->lastModified($target)).' GMT',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Generating the thumbnail: scaled by ratio and length, keeping transparency when the source is PNG/WebP */
    private function makeThumb(string $path, string $target, int $width): bool
    {
        $disk = Storage::disk('local');
        $raw = (string) $disk->get($path);
        $src = @imagecreatefromstring($raw);
        if (! $src) {
            return false;
        }

        $sw = imagesx($src);
        $sh = imagesy($src);
        $w = min($width, $sw);
        $h = max(1, (int) round($sh * ($w / $sw)));

        $dst = imagecreatetruecolor($w, $h);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, $sw, $sh);

        $disk->makeDirectory('thumbs');
        $ok = imagejpeg($dst, $disk->path($target), 82);
        imagedestroy($dst);
        imagedestroy($src);

        return (bool) $ok;
    }

    /** Does the request match the version the client holds? (ETag or Last-Modified) */
    private function fresh(Request $request, string $etag, int $modified): bool
    {
        if (trim((string) $request->header('If-None-Match')) === $etag) {
            return true;
        }

        $since = $request->header('If-Modified-Since');
        if ($since && ($ts = strtotime($since)) !== false && $modified <= $ts) {
            return true;
        }

        return false;
    }
}
