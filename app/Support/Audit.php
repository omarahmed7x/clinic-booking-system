<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The admin activity log. It records who did what only, with no sensitive data
 * (no passwords, no mobiles, no medical notes). A failed write does not stop the operation.
 */
class Audit
{
    public static function log(string $action, ?Model $subject = null, ?Model $actor = null, ?string $label = null): void
    {
        try {
            $actor ??= auth('staff')->user();
            DB::table('activity_logs')->insert([
                'actor_id' => $actor?->getKey(),
                'actor_label' => mb_substr($label ?? ($actor->username ?? ''), 0, 60) ?: null,
                'action' => $action,
                'subject_type' => $subject ? strtolower(class_basename($subject)) : null,
                'subject_id' => $subject?->getKey(),
                'ip' => request()->ip(),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('audit log failed: '.$e->getMessage());
        }
    }

    /** The Arabic label for any action: no dotted key is ever shown to the user */
    public static function label(string $action): string
    {
        return static::labels()[$action] ?? 'حدث إداري';
    }

    public static function labels(): array
    {
        return [
            'doctor.toggle_prescribe' => 'تغيير تصريح روشتات دكتور',
            'staff.login' => 'دخول موظف',
            'staff.login_failed' => 'محاولة دخول فاشلة',
            'staff.login_locked' => 'قفل مؤقت للدخول',
            'staff.login_new_ip' => 'دخول من شبكة جديدة',
            'staff.2fa_recovery_regenerated' => 'تجديد اكواد الاسترداد',
            'backup.verify_failed' => 'فشل فحص نسخة احتياطية',
            'backup.remote_copied' => 'نسخة احتياطية خارجية',
            'backup.remote_failed' => 'فشل النسخ الخارجي',
            'staff.logout' => 'خروج موظف',
            'staff.password_changed' => 'تغيير كلمة سر',
            'staff.created' => 'إضافة موظف',
            'staff.updated' => 'تعديل موظف',
            'staff.toggled' => 'إيقاف/تفعيل موظف',
            'staff.deleted' => 'حذف موظف',
            'doctor.created' => 'إضافة دكتور',
            'doctor.updated' => 'تعديل دكتور',
            'doctor.deleted' => 'حذف دكتور',
            'service.created' => 'إضافة خدمة',
            'service.updated' => 'تعديل خدمة',
            'service.deleted' => 'حذف خدمة',
            'appointment.arrived' => 'وصول مريض',
            'appointment.pending' => 'إرجاع حجز لقيد الانتظار',
            'appointment.confirmed' => 'تأكيد حجز',
            'appointment.rejected' => 'رفض حجز',
            'appointment.cancelled' => 'إلغاء حجز',
            'appointment.completed' => 'تم الكشف',
            'appointment.case_closed' => 'الدكتور قفل الحالة بعد الروشتة',
            'appointment.no_show' => 'تسجيل عدم حضور',
            'appointment.deleted' => 'حذف حجز',
            'appointment.restored' => 'استعادة حجز من السجل',
            'appointments.exported' => 'تصدير حجوزات CSV',
            'appointment.rescheduled' => 'تغيير ميعاد حجز',
            'specialty.created' => 'إضافة تخصص',
            'specialty.updated' => 'تعديل تخصص',
            'specialty.deleted' => 'حذف تخصص',
            'schedule.changed' => 'تعديل جدول دكتور',
            'schedule.lock' => 'قفل/فتح جدول دكتور',
            'doctor.toggle_bookings' => 'تغيير استقبال حجوزات دكتور',
            'settings.updated' => 'تعديل إعدادات',
            'payment.recorded' => 'تسجيل دفع',
            'staff.avatar' => 'تغيير صورة شخصية',
            'appointment.proof' => 'إرفاق إثبات تحويل',
            'report.exported' => 'تصدير تقرير CSV',
            'staff.2fa_enabled' => 'تفعيل التحقق بخطوتين',
            'staff.2fa_disabled' => 'إيقاف التحقق بخطوتين',
            'staff.2fa_reset' => 'تصفير التحقق بخطوتين',
            'staff.2fa_failed' => 'كود تحقق غلط',
            'staff.2fa_recovery_used' => 'دخول بكود استرداد',
            'backup.created' => 'إنشاء نسخة احتياطية',
            'backup.pruned' => 'تنضيف نسخ احتياطية قديمة',
            'otp.sent' => 'إرسال كود تأكيد حجز',
            'otp.verified' => 'تأكيد موبايل بكود OTP',
            'reminder.sent' => 'إرسال تذكير ميعاد',
            'reminder.manual' => 'تذكير اتبعت يدويًا',
            'reminder.skipped_no_provider' => 'تذكير اتخطى (مفيش مزوّد رسائل حقيقي)',
            'backup.downloaded' => 'تحميل نسخة احتياطية',
            'backup.restored' => 'استعادة نسخة احتياطية',
            'backup.deleted' => 'حذف نسخة احتياطية',
            'waitlist.add' => 'إضافة لقائمة الانتظار',
            'waitlist.booked' => 'حجز مريض من قائمة الانتظار',
            'waitlist.cancelled' => 'إزالة من قائمة الانتظار',
            'waitlist.deleted' => 'مسح من قائمة الانتظار',
            'booking.reception_create' => 'حجز من الاستقبال',
            'appointment.staff_notes' => 'تعديل ملاحظة داخلية',
            'retention.run' => 'تنفيذ سياسة الاحتفاظ بالبيانات',
            'retention.settings_changed' => 'تعديل سياسة الاحتفاظ بالبيانات',
            'prescriptions.mode_changed' => 'تغيير وضع وحدة الروشتات',
            'prescription.write_blocked' => 'محاولة كتابة روشتة محجوبة',
            'prescription.saved' => 'حفظ مسودة روشتة',
            'prescription.updated_notice' => 'إشعار الاستقبال بتعديل روشتة منشورة',
            'prescription.published' => 'نشر روشتة للمريض',
            'prescription.delivery_sent' => 'تجهيز تعليمات استلام الروشتة',
            'prescription.delivery_blocked' => 'إرسال تعليمات استلام محجوب',
            'prescription.requested' => 'طلب روشتة من الدكتور',
            'prescription.request_cancelled' => 'إلغاء طلب روشتة',
            'prescription.request_declined' => 'اعتذار الدكتور عن طلب روشتة',
            'prescription.request_expired' => 'انتهاء طلب روشتة',
            'prescription.viewed' => 'عرض روشتة',
            'prescription.attachment_uploaded' => 'رفع صورة روشتة',
            'prescription.attachment_deleted' => 'مسح صورة روشتة',
        ];
    }
}
