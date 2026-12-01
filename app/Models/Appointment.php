<?php

namespace App\Models;

use App\Support\PhoneHash;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Appointment extends Model
{
    public const PENDING = 'pending';

    public const CONFIRMED = 'confirmed';

    public const CANCELLED = 'cancelled';

    public const COMPLETED = 'completed';

    public const REJECTED = 'rejected';

    public const NO_SHOW = 'no_show';

    public const STATUS_LABELS = [
        self::PENDING => 'قيد الانتظار',
        self::CONFIRMED => 'مؤكد',
        self::REJECTED => 'مرفوض',
        self::CANCELLED => 'ملغي',
        self::COMPLETED => 'تم الكشف',
        self::NO_SHOW => 'لم يحضر',
    ];

    /** جدول الانتقالات المسموحة. أي انتقال تاني بيترفض. */
    public const TRANSITIONS = [
        self::PENDING => [self::CONFIRMED, self::REJECTED, self::CANCELLED],
        self::CONFIRMED => [self::COMPLETED, self::NO_SHOW, self::CANCELLED],
        self::REJECTED => [],
        self::CANCELLED => [],
        self::COMPLETED => [],
        self::NO_SHOW => [],
    ];

    /** الحالات اللي بتفضّي الميعاد للحجز تاني */
    public const FREES_SLOT = [self::REJECTED, self::CANCELLED];

    protected $fillable = [
        'code', 'doctor_id', 'service_id', 'patient_name', 'patient_phone', 'notes',
        'date', 'start_time', 'end_time', 'status', 'slot_key',
        'user_id', 'cancelled_by', 'confirmed_at',
    ];

    protected $casts = [
        'date' => 'date',
        'confirmed_at' => 'datetime',
        // بيانات حساسة: متشفّرة في قاعدة البيانات، وبتتفك تلقائيًا عند العرض
        'patient_phone' => 'encrypted',
        'notes' => 'encrypted',
    ];

    protected static function booted(): void
    {
        // بصمة البحث بالموبايل بتتحدث مع أي حفظ
        static::saving(function (Appointment $appointment) {
            $appointment->patient_phone_hmac = PhoneHash::hash($appointment->patient_phone);
        });
    }

    public function canTransitionTo(string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$this->status] ?? [], true);
    }

    /**
     * تغيير الحالة بقفل على الصف + فحص جدول الانتقالات + تسجيل في السجل.
     * @return bool false لو الانتقال مش مسموح (والحجز ما اتغيّرش)
     */
    public function transitionTo(string $to, string $actorType, ?int $actorId = null, ?string $cancelledBy = null): bool
    {
        return DB::transaction(function () use ($to, $actorType, $actorId, $cancelledBy) {
            $fresh = static::whereKey($this->getKey())->lockForUpdate()->first();
            if (! $fresh || ! $fresh->canTransitionTo($to)) {
                return false;
            }
            $from = $fresh->status;
            $attrs = ['status' => $to];
            if (in_array($to, self::FREES_SLOT, true)) {
                $attrs['slot_key'] = null; // الميعاد يتحجز تاني
            }
            if ($to === self::CONFIRMED) {
                $attrs['confirmed_at'] = now();
            }
            if ($cancelledBy) {
                $attrs['cancelled_by'] = $cancelledBy;
            }
            $fresh->update($attrs);
            DB::table('appointment_status_logs')->insert([
                'appointment_id' => $fresh->id, 'from_status' => $from, 'to_status' => $to,
                'actor_type' => $actorType, 'actor_id' => $actorId, 'created_at' => now(),
            ]);
            $this->setRawAttributes($fresh->getAttributes(), true);

            return true;
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** لسه ميعاده ما فاتش؟ */
    public function isUpcoming(): bool
    {
        return Carbon::parse($this->date->toDateString().' '.$this->start_time)->isFuture();
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public static function makeCode(): string
    {
        do {
            $code = strtoupper(Str::random(6));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public static function slotKey(int $doctorId, string $date, string $time): string
    {
        return "{$doctorId}|{$date}|".substr($time, 0, 5);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /** @return string وقت بصيغة 12 ساعة بالعربي مثل: 10:30 ص */
    public static function arTime(string $time): string
    {
        [$h, $m] = array_map('intval', explode(':', $time));
        $suffix = $h >= 12 ? 'م' : 'ص';
        $h12 = $h % 12 === 0 ? 12 : $h % 12;

        return sprintf('%d:%02d %s', $h12, $m, $suffix);
    }

    public function getTimeLabelAttribute(): string
    {
        return self::arTime($this->start_time);
    }

    public function getDateLabelAttribute(): string
    {
        return $this->date->locale('ar')->isoFormat('dddd D MMMM YYYY');
    }
}
