<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A prescription request from reception to the doctor (with no medical information). */
class PrescriptionRequest extends Model
{
    public const UPDATED_AT = null;

    public const REASONS = [
        'patient_asked' => 'المريض سأل عن الروشتة',
        'lost_access' => 'المريض مش قادر يفتح حسابه',
        'follow_up' => 'متابعة بعد الكشف',
        'other' => 'سبب تاني',
    ];

    public const DECLINES = [
        'needs_new_visit' => 'المريض محتاج كشف جديد',
        'service_unavailable' => 'الخدمة مش متاحة حاليًا',
        'reception_will_call' => 'الاستقبال هيتواصل مع المريض',
    ];

    public const EXPIRE_DAYS = 7;

    protected $fillable = ['appointment_id', 'doctor_id', 'requested_by', 'status', 'reason_code', 'note', 'decline_code', 'resolved_by', 'resolved_at'];

    protected static function booted(): void
    {
        static::saved(fn () => self::flushPendingCache());
    }

    protected $casts = ['note' => 'encrypted', 'resolved_at' => 'datetime', 'created_at' => 'datetime'];

    /** @var array<int,int>|null a per-request cache (it avoids one query per row in the list) */
    private static ?array $pendingIds = null;

    /** @return array<int,int> */
    public static function pendingAppointmentIds(): array
    {
        return self::$pendingIds ??= static::where('status', 'pending')->pluck('appointment_id')->all();
    }

    public static function flushPendingCache(): void
    {
        self::$pendingIds = null;
    }

    /** @return BelongsTo<Appointment, $this> */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
