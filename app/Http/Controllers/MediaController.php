<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * تقديم الصور المرفوعة (أفاتار الموظفين ولوجو العيادة) من قرص خاص عبر روت —
 * من غير أي اعتماد على symlink بتاع storage:link، فبيشتغل على ويندوز/Laragon
 * وعلى php artisan serve وعلى أي استضافة.
 */
class MediaController extends Controller
{
    private const MIME = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

    /** صورة موظف/دكتور — عامة (بتظهر في كروت الأطباء على الموقع) */
    public function avatar(User $user): StreamedResponse
    {
        abort_unless($user->avatar_path && str_starts_with($user->avatar_path, 'avatars/'), 404);

        return $this->stream($user->avatar_path);
    }

    /** لوجو العيادة — عام */
    public function logo(): StreamedResponse
    {
        $path = (string) Setting::get('clinic_logo', '');
        abort_unless($path && str_starts_with($path, 'logo/'), 404);

        return $this->stream($path);
    }

    private function stream(string $path): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        abort_unless(isset(self::MIME[$ext]), 404);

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
                // كاش يوم — والرابط فيه ?v= وقت التعديل فأي صورة جديدة بتتجلب فورًا
                'Cache-Control' => 'public, max-age=86400',
                'Last-Modified' => gmdate('D, d M Y H:i:s', $disk->lastModified($path)).' GMT',
                'X-Content-Type-Options' => 'nosniff',
                'Content-Disposition' => 'inline; filename="image.'.$ext.'"',
            ]
        );
    }
}
