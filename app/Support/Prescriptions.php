<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\User;

/**
 * مصدر القرار الوحيد لوحدة الروشتات (مفتاح الإيقاف الطارئ).
 * ممنوع فحص Setting::get('prescriptions_mode') في أي مكان تاني: كل حاجة بتسأل هنا.
 *
 * الطبقة 1: PRESCRIPTIONS_ENABLED في .env (للمطوّر). الطبقة 2: prescriptions_mode (للمالك): on / frozen / off.
 * أي قيمة غير مفهومة = off (Fail Closed). الإيقاف بيخفي ويمنع، ما بيمسحش أي بيانات.
 */
class Prescriptions
{
    public const ON = 'on';

    public const FROZEN = 'frozen';

    public const OFF = 'off';

    public const MODES = [self::ON, self::FROZEN, self::OFF];

    public static function layer1(): bool
    {
        return (bool) config('clinic.prescriptions.enabled', true);
    }

    /** وضع العيادة المحفوظ (من غير الطبقة 1). */
    public static function storedMode(): string
    {
        $v = Setting::get('prescriptions_mode', self::ON);

        return in_array($v, self::MODES, true) ? $v : self::OFF;
    }

    /** الوضع الفعلي: off لو الطبقة 1 مقفولة. */
    public static function mode(): string
    {
        return self::layer1() ? self::storedMode() : self::OFF;
    }

    /** كتابة / نشر / رفع صورة: الطبقة 1 + وضع on + تصريح الدكتور (الطبقة 3). من غير مستخدم = فحص الوحدة بس. */
    public static function canWrite(?User $doctorUser = null): bool
    {
        if (self::mode() !== self::ON) {
            return false;
        }
        if ($doctorUser && $doctorUser->isDoctor()) {
            return (bool) optional($doctorUser->doctorProfile)->can_prescribe;
        }

        return true;
    }

    /** عرض الروشتات الموجودة (دكتور، مالك، مريض، زائر، تحميل الصورة). */
    public static function canRead(): bool
    {
        return in_array(self::mode(), [self::ON, self::FROZEN], true);
    }

    /**
     * v49: مين يشوف محتوى الروشتة جوه الإدارة.
     * المالك دايمًا (حقه)، الدكتور على حجزه هو (القيد على مستوى الحجز في الكنترولر)،
     * والاستقبال/الإدارة بس لو المالك فعّل receptionist_can_view_prescriptions (الافتراضي مقفول).
     */
    public static function canSeeContent(?User $user = null): bool
    {
        if (! self::canRead() || ! $user) {
            return false;
        }
        if ($user->isOwner() || $user->isDoctor()) {
            return true;
        }

        return Setting::get('receptionist_can_view_prescriptions', '0') === '1';
    }

    /** إرسال تعليمات الاستلام (م2). v52: لازم تكون شايف الروشتة أصلًا (مالك/دكتور/استقبال بإعداد المالك). */
    public static function canDeliver(?User $user = null): bool
    {
        return self::canRead() && self::canSeeContent($user);
    }

    /** طلب روشتة من الدكتور (م2). */
    public static function canRequest(?User $user = null): bool
    {
        return self::mode() === self::ON;
    }

    public static function label(string $mode): string
    {
        return ['on' => 'شغّالة', 'frozen' => 'مجمّدة (قراءة فقط)', 'off' => 'متوقفة'][$mode] ?? 'متوقفة';
    }

    /** تغيير الوضع (واجهة أو CLI). بيحفظ آخر تغيير ويسجل في سجل النشاط من غير نص طبي. */
    public static function setMode(string $mode, string $reason, string $by): void
    {
        abort_unless(in_array($mode, self::MODES, true), 422);
        $from = self::storedMode();
        Setting::put('prescriptions_mode', $mode);
        Setting::put('prescriptions_changed_at', now()->toIso8601String());
        Setting::put('prescriptions_changed_by', mb_substr($by, 0, 40));
        Setting::put('prescriptions_changed_reason', mb_substr($reason, 0, 200));
        Audit::log('prescriptions.mode_changed', null, null, mb_substr("{$from}→{$mode} ({$by})", 0, 60));
    }

    /** مفاتيح الإعدادات اللي الاستعادة من نسخة قديمة ما ترجّعهاش. */
    public const PRESERVED_KEYS = ['prescriptions_mode', 'prescriptions_changed_at', 'prescriptions_changed_by', 'prescriptions_changed_reason'];
}
