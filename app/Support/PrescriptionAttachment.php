<?php

namespace App\Support;

use App\Models\Prescription;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

/**
 * The uploaded prescription image: stored encrypted (with the application key) in storage/app/private, never public.
 * It is reached only through routes that check permission (the appointment's doctor, the owner depending on settings, the patient who owns the booking, or a guest with the code and mobile through a signed link).
 * The file is named after the prescription (version) id, so every version keeps its own image.
 */
class PrescriptionAttachment
{
    private const DIR = 'prescriptions';

    public const MAX_KB = 5120; // 5MB

    public const MIMES = 'jpeg,png,jpg,webp';

    /** Storing or replacing an image for a prescription version. Returns the new path */
    public static function store(Prescription $p, UploadedFile $file): string
    {
        self::deleteOwn($p);
        $path = self::DIR.'/rx'.$p->id.'.enc';
        Storage::disk('local')->put($path, Crypt::encrypt($file->get()));

        return $path;
    }

    /** Decrypting and returning [content, mime, name], or null */
    public static function fetch(Prescription $p): ?array
    {
        if (! $p->attachment_path || ! Storage::disk('local')->exists($p->attachment_path)) {
            return null;
        }

        return [
            Crypt::decrypt(Storage::disk('local')->get($p->attachment_path)),
            $p->attachment_mime ?: 'image/jpeg',
            $p->attachment_name ?: 'prescription.jpg',
        ];
    }

    /** Deleting this version's file only: when the path is inherited from an older version it is not deleted (the old version still needs it) */
    public static function deleteOwn(Prescription $p): void
    {
        if ($p->attachment_path === self::DIR.'/rx'.$p->id.'.enc' && Storage::disk('local')->exists($p->attachment_path)) {
            Storage::disk('local')->delete($p->attachment_path);
        }
    }

    /** Clearing the attachment data from the record (with its file when it belongs to this version) */
    public static function clear(Prescription $p): void
    {
        self::deleteOwn($p);
        $p->forceFill(['attachment_path' => null, 'attachment_mime' => null, 'attachment_name' => null])->save();
    }
}
