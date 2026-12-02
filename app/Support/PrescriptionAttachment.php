<?php

namespace App\Support;

use App\Models\Prescription;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

/**
 * صورة الروشتة المرفوعة: متخزنة مشفرة (مفتاح التطبيق) في storage/app/private — مش عامة أبدًا.
 * الوصول ليها بس من روتات بتتحقق من الصلاحية (دكتور الحجز / مالك بإعداد / المريض صاحب الحجز / ضيف بكود+موبايل عبر رابط موقّع).
 * الملف بيتسمى بـ id الروشتة (النسخة)، فكل نسخة بتحتفظ بصورتها.
 */
class PrescriptionAttachment
{
    private const DIR = 'prescriptions';

    public const MAX_KB = 5120; // 5MB

    public const MIMES = 'jpeg,png,jpg,webp';

    /** تخزين/استبدال صورة لنسخة روشتة — بيرجع المسار الجديد */
    public static function store(Prescription $p, UploadedFile $file): string
    {
        self::deleteOwn($p);
        $path = self::DIR.'/rx'.$p->id.'.enc';
        Storage::disk('local')->put($path, Crypt::encrypt($file->get()));

        return $path;
    }

    /** فك التشفير وإرجاع [المحتوى, mime, الاسم] أو null */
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

    /** مسح ملف النسخة دي بس — لو المسار موروث من نسخة أقدم منمسحوش (النسخة القديمة لسه محتاجاه) */
    public static function deleteOwn(Prescription $p): void
    {
        if ($p->attachment_path === self::DIR.'/rx'.$p->id.'.enc' && Storage::disk('local')->exists($p->attachment_path)) {
            Storage::disk('local')->delete($p->attachment_path);
        }
    }

    /** مسح بيانات المرفق من السجل (مع ملفه لو بتاع النسخة دي) */
    public static function clear(Prescription $p): void
    {
        self::deleteOwn($p);
        $p->forceFill(['attachment_path' => null, 'attachment_mime' => null, 'attachment_name' => null])->save();
    }
}
