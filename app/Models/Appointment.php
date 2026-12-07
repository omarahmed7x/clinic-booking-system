<?php

namespace App\Models;

use App\Services\SlotService;
use App\Support\PhoneHash;
use App\Support\TimeFmt;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Appointment extends Model
{
    use SoftDeletes;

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

    /**
     * الحالة كما تظهر لدور معيّن.
     * السكرتير مش بتشوف «تم الكشف» خالص (بتلخبطها) — الحجز اللي خلص بيظهرلها «مؤكد».
     * صاحب العيادة والدكتور بيشوفوا كل الحالات.
     */
    public static function labelForStatus(string $status, ?User $user): string
    {
        if ($user && $user->isSecretary() && $status === self::COMPLETED) {
            return self::STATUS_LABELS[self::CONFIRMED];
        }

        return self::STATUS_LABELS[$status] ?? $status;
    }

    /** الحالات اللي الدور ده بيتعامل بيها */
    public static function statusesFor(?User $user): array
    {
        if ($user && $user->isSecretary()) {
            return [self::PENDING, self::CONFIRMED, self::CANCELLED, self::NO_SHOW];
        }

        return array_keys(self::STATUS_LABELS);
    }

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
        'code', 'doctor_id', 'service_id', 'patient_name', 'patient_phone', 'patient_email', 'notes', 'staff_notes', 'closed_by_doctor_at',
        'date', 'start_time', 'end_time', 'status', 'slot_key',
        'user_id', 'cancelled_by', 'confirmed_at', 'amount_due',
        // v53: نسخة تاريخية وقت الحجز — تعديل الخدمة أو الدكتور بعد كده مايغيّرش الحجز القديم
        'service_name', 'provider_name', 'specialty_name', 'specialty_id', 'duration_minutes', 'price_state', 'reexam_of_id',
        // @deprecated: الحقول المرتبطة بالمدفوعات القديمة (شوف docs/DEPRECATED.md). payment_method دايمًا cash ومش بيتحسب عليها أي منطق مالي.
        'payment_method', 'payment_reference', 'payment_receipt_path',
        'otp_verified_at', 'reminder_sent_at', 'privacy_consented_at',
    ];

    protected $casts = [
        'date' => 'date',
        'confirmed_at' => 'datetime',
        'arrived_at' => 'datetime',
        'otp_verified_at' => 'datetime',
        'reminder_sent_at' => 'datetime',
        'privacy_consented_at' => 'datetime',
        'closed_by_doctor_at' => 'datetime',
        // بيانات حساسة: متشفّرة في قاعدة البيانات، وبتتفك تلقائيًا عند العرض
        'patient_phone' => 'encrypted',
        'patient_email' => 'encrypted',
        'notes' => 'encrypted',
        'staff_notes' => 'encrypted',
    ];

    protected static function booted(): void
    {
        // الأرشفة بتخفي الحجز من كل القوائم (retention)
        static::addGlobalScope('notArchived', fn ($q) => $q->whereNull('appointments.archived_at'));
        // بصمة البحث بالموبايل بتتحدث مع أي حفظ
        // (بنحسبها من القيمة الأصلية مش من القيمة المحجوبة عن الدكتور، وبس لما الرقم يتغيّر)
        static::saving(function (Appointment $appointment) {
            if (! $appointment->exists || $appointment->isDirty('patient_phone')) {
                $appointment->patient_phone_hmac = PhoneHash::hash($appointment->plainPhone());
            }
        });
    }

    /** بيانات التواصل اللي الدكتور ممنوع يشوفها نهائيًا (قرار صاحب العيادة): تتحجب من الموديل نفسه، مش من الـ view بس. */
    public const DOCTOR_HIDDEN = ['patient_phone', 'patient_email', 'patient_phone_hmac'];

    /** بيانات الحجز اللي ممكن الدكتور يكتب فيها أرقام/إيميلات بإيده (ملاحظات) */
    private const DOCTOR_SCRUB = ['notes', 'staff_notes', 'cancel_reason'];

    public static function viewerIsDoctor(): bool
    {
        // بس جوه لوحة الإدارة (صفحات المريض العامة مش بتتأثر لو الدكتور فاتح حسابه في نفس المتصفح)
        if (! request()->is('admin', 'admin/*')) {
            return false;
        }
        $u = auth('staff')->user();

        return $u !== null && $u->isDoctor();
    }

    /** الرقم الحقيقي (للكود الداخلي بس: بصمة البحث، لا تُستخدم في شاشة الدكتور) */
    public function plainPhone(): ?string
    {
        return parent::getAttribute('patient_phone');
    }

    public function getAttribute($key)
    {
        if (self::viewerIsDoctor()) {
            if (in_array($key, self::DOCTOR_HIDDEN, true)) {
                return null;
            }
            if (in_array($key, self::DOCTOR_SCRUB, true)) {
                return self::scrubContacts(parent::getAttribute($key));
            }
        }

        return parent::getAttribute($key);
    }

    public function attributesToArray()
    {
        $a = parent::attributesToArray();
        if (self::viewerIsDoctor()) {
            foreach (self::DOCTOR_HIDDEN as $k) {
                unset($a[$k]);
            }
            foreach (self::DOCTOR_SCRUB as $k) {
                if (isset($a[$k])) {
                    $a[$k] = self::scrubContacts($a[$k]);
                }
            }
        }

        return $a;
    }

    /** أي رقم موبايل/إيميل مكتوب جوه نص حر بيتشال من على الدكتور */
    public static function scrubContacts(mixed $text): mixed
    {
        if (! is_string($text) || $text === '') {
            return $text;
        }
        $text = preg_replace('/[\w.+-]+@[\w-]+(\.[\w-]+)+/u', '[محجوب]', $text);

        return preg_replace('/\+?\d[\d\s().-]{6,}\d/u', '[محجوب]', $text);
    }

    /** الدكتور ما بيشوفش وقت الانتظار/الإلغاء/الرفض: حالات الحجز المؤكد وبعده بس. */
    public const DOCTOR_VISIBLE = [self::CONFIRMED, self::COMPLETED, self::NO_SHOW];

    /** دقايق الانتظار بعد بداية الميعاد قبل ما الدكتور يقدر يسجّل «تم الكشف» (حماية من الضغط بالغلط). */
    public const DOCTOR_COMPLETE_AFTER_MINUTES = 10;

    /** الدكتور يشوف حجوزاته المؤكدة (وما بعدها: تم الكشف/لم يحضر) بس. باقي الموظفين يشوفوا الكل. */
    public function scopeVisibleTo($query, User $user)
    {
        return $user->isDoctor()
            ? $query->where('doctor_id', $user->doctorProfile->id ?? 0)->whereIn('status', self::DOCTOR_VISIBLE)->whereNull('closed_by_doctor_at')
            : $query;
    }

    /** أول وقت يقدر فيه الدكتور يسجّل «تم الكشف» (بتوقيت العيادة = توقيت التطبيق). */
    public function completableAt(): Carbon
    {
        return $this->startsAt()->addMinutes(self::DOCTOR_COMPLETE_AFTER_MINUTES);
    }

    public function canTransitionTo(string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$this->status] ?? [], true);
    }

    /**
     * تغيير الحالة بقفل على الصف + فحص جدول الانتقالات + تسجيل في السجل.
     *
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

    /**
     * تغيير ميعاد الحجز (pending/confirmed بس). المريض لما يغيّر بنفسه الحجز بيرجع "قيد الانتظار"
     * عشان العيّادة تأكده تاني. بيتأكد من التوفر جوا transaction والـ unique index هو خط الدفاع الأخير.
     *
     * @return bool|string true لو نجح، أو رسالة الخطأ
     */
    public function reschedule(string $date, string $time, string $actorType, ?int $actorId = null): bool|string
    {
        try {
            return DB::transaction(function () use ($date, $time, $actorType, $actorId) {
                $fresh = static::whereKey($this->getKey())->lockForUpdate()->first();
                if (! $fresh || ! in_array($fresh->status, [self::PENDING, self::CONFIRMED], true)) {
                    return 'الحجز ده مينفعش يتغيّر ميعاده.';
                }
                $doctor = $fresh->doctor;
                if (substr($fresh->start_time, 0, 5) === $time && $fresh->date->toDateString() === $date) {
                    return 'ده نفس الميعاد الحالي.';
                }
                if (! app(SlotService::class)->isAvailable($doctor, $date, $time, $fresh->durationMinutes())) {
                    return 'الميعاد ده مش متاح، اختار ميعاد تاني.';
                }
                $start = Carbon::createFromFormat('H:i', $time);
                $from = $fresh->status;
                $to = $actorType === 'patient' ? self::PENDING : $from;
                $fresh->update([
                    'date' => $date, 'start_time' => $start->format('H:i:s'),
                    // v53: المدة المحفوظة على الحجز نفسه (الخدمة ممكن تكون أطول/أقصر من مدة الموعد)
                    'end_time' => $start->copy()->addMinutes($fresh->durationMinutes())->format('H:i:s'),
                    'slot_key' => self::slotKey($doctor->id, $date, $time),
                    'status' => $to, 'confirmed_at' => $to === self::PENDING ? null : $fresh->confirmed_at,
                ]);
                DB::table('appointment_status_logs')->insert([
                    'appointment_id' => $fresh->id, 'from_status' => $from, 'to_status' => $to,
                    'actor_type' => $actorType, 'actor_id' => $actorId, 'note' => 'rescheduled', 'created_at' => now(),
                ]);
                $this->setRawAttributes($fresh->getAttributes(), true);

                return true;
            });
        } catch (QueryException) {
            return 'حد تاني حجز الميعاد ده من لحظات، اختار ميعاد تاني.';
        }
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(AppointmentStatusLog::class)->latest('id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** لسه ميعاده ما فاتش؟ */
    public function isUpcoming(): bool
    {
        return $this->startsAt()->isFuture();
    }

    /** توقيت بداية الميعاد كـ Carbon */
    public function startsAt(): Carbon
    {
        return Carbon::parse($this->date->toDateString().' '.$this->start_time);
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /** @return BelongsTo<Service, $this> */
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

    public static function slotKey(int $doctorId, string $date, string $time, ?int $serviceId = null): string
    {
        // v53: «وحدة العيادة» صف واحد بتتحجز عليه خدمات مختلفة، وكل خدمة ليها طاقتها،
        // فالخدمة بتدخل في المفتاح عشان خدمتين مختلفتين يقدروا يتحجزوا في نفس الوقت.
        return "{$doctorId}|{$date}|".substr($time, 0, 5).($serviceId ? "|s{$serviceId}" : '');
    }

    /** وقت إتمام الكشف فعليًا (لحساب مدة صلاحية إعادة الكشف من تاريخ الإتمام مش الحجز) */
    public function completedAt(): ?Carbon
    {
        if ($this->status !== self::COMPLETED) {
            return null;
        }
        $at = $this->closed_by_doctor_at ?: $this->updated_at;

        return $at ? Carbon::parse($at) : null;
    }

    /** اسم الخدمة وقت الحجز (نسخة محفوظة)، وإلا اسم الخدمة الحالي، وإلا كشف عادي */
    public function getServiceLabelAttribute(): string
    {
        return (string) ($this->service_name ?: ($this->service?->name ?: 'كشف عادي'));
    }

    /** اسم مقدم الخدمة وقت الحجز (نسخة محفوظة) */
    public function getProviderLabelAttribute(): string
    {
        return (string) ($this->provider_name ?: ($this->doctor?->name ?: '—'));
    }

    /** التخصص وقت الحجز (نسخة محفوظة) */
    public function getSpecialtyLabelAttribute(): string
    {
        return (string) ($this->specialty_name ?: ($this->doctor?->specialty ?: ''));
    }

    /** مدة الحجز بالدقايق (نسخة محفوظة، وإلا الفرق بين البداية والنهاية) */
    public function durationMinutes(): int
    {
        if ($this->duration_minutes) {
            return (int) $this->duration_minutes;
        }
        if ($this->start_time && $this->end_time) {
            $mins = (int) round((strtotime('1970-01-01 '.substr((string) $this->end_time, 0, 8)) - strtotime('1970-01-01 '.substr((string) $this->start_time, 0, 8))) / 60);
            if ($mins > 0) {
                return $mins;
            }
        }

        return (int) ($this->doctor?->slot_minutes ?: 30);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /** @return string وقت بصيغة 12 ساعة بالعربي مثل: 10:30 ص */
    public static function arTime(string $time): string
    {
        // الصيغة من إعداد واحد للمالك (12/24 ساعة)
        return TimeFmt::display($time);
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
