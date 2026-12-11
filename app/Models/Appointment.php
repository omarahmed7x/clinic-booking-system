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
     * The status as it appears to a given role.
     * A secretary never sees examination recorded at all (it confuses them); a finished appointment shows as confirmed.
     * The clinic owner and the doctor see every status.
     */
    public static function labelForStatus(string $status, ?User $user): string
    {
        if ($user && $user->isSecretary() && $status === self::COMPLETED) {
            return self::STATUS_LABELS[self::CONFIRMED];
        }

        return self::STATUS_LABELS[$status] ?? $status;
    }

    /** The statuses this role works with */
    public static function statusesFor(?User $user): array
    {
        if ($user && $user->isSecretary()) {
            return [self::PENDING, self::CONFIRMED, self::CANCELLED, self::NO_SHOW];
        }

        return array_keys(self::STATUS_LABELS);
    }

    /** The table of allowed transitions. Any other transition is refused. */
    public const TRANSITIONS = [
        self::PENDING => [self::CONFIRMED, self::REJECTED, self::CANCELLED],
        self::CONFIRMED => [self::COMPLETED, self::NO_SHOW, self::CANCELLED],
        self::REJECTED => [],
        self::CANCELLED => [],
        self::COMPLETED => [],
        self::NO_SHOW => [],
    ];

    /** The statuses that free the slot for booking again */
    public const FREES_SLOT = [self::REJECTED, self::CANCELLED];

    protected $fillable = [
        'code', 'doctor_id', 'service_id', 'patient_name', 'patient_phone', 'patient_email', 'notes', 'staff_notes', 'closed_by_doctor_at',
        'date', 'start_time', 'end_time', 'status', 'slot_key',
        'user_id', 'cancelled_by', 'confirmed_at', 'amount_due',
        // v53: a historical copy taken at booking time, so changing the service or the doctor later does not alter the old appointment
        'service_name', 'provider_name', 'specialty_name', 'specialty_id', 'duration_minutes', 'price_state', 'reexam_of_id',
        // @deprecated: the columns tied to the old payments (see docs/DEPRECATED.md). payment_method is always cash and no financial logic is calculated on it.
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
        // Sensitive data: encrypted in the database and decrypted automatically when read
        'patient_phone' => 'encrypted',
        'patient_email' => 'encrypted',
        'notes' => 'encrypted',
        'staff_notes' => 'encrypted',
    ];

    protected static function booted(): void
    {
        // Archiving hides the appointment from every list (retention)
        static::addGlobalScope('notArchived', fn ($q) => $q->whereNull('appointments.archived_at'));
        // The mobile search fingerprint is updated on every save
        // (it is computed from the original value, not the value hidden from the doctor, and only when the number changes)
        static::saving(function (Appointment $appointment) {
            if (! $appointment->exists || $appointment->isDirty('patient_phone')) {
                $appointment->patient_phone_hmac = PhoneHash::hash($appointment->plainPhone());
            }
        });
    }

    /** Contact details the doctor must never see (the clinic owner's decision): hidden in the model itself, not only in the view. */
    public const DOCTOR_HIDDEN = ['patient_phone', 'patient_email', 'patient_phone_hmac'];

    /** Booking data a doctor can write numbers or emails into by hand (notes) */
    private const DOCTOR_SCRUB = ['notes', 'staff_notes', 'cancel_reason'];

    public static function viewerIsDoctor(): bool
    {
        // Inside the admin panel only (public patient pages are unaffected if a doctor has their account open in the same browser)
        if (! request()->is('admin', 'admin/*')) {
            return false;
        }
        $u = auth('staff')->user();

        return $u !== null && $u->isDoctor();
    }

    /** The real number (for internal code only: the search fingerprint, never used on the doctor's screen) */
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

    /** Any mobile number or email written inside free text is stripped from the doctor's view */
    public static function scrubContacts(mixed $text): mixed
    {
        if (! is_string($text) || $text === '') {
            return $text;
        }
        $text = preg_replace('/[\w.+-]+@[\w-]+(\.[\w-]+)+/u', '[محجوب]', $text);

        return preg_replace('/\+?\d[\d\s().-]{6,}\d/u', '[محجوب]', $text);
    }

    /** The doctor does not see the waiting, cancelled or rejected time: confirmed appointments and beyond only. */
    public const DOCTOR_VISIBLE = [self::CONFIRMED, self::COMPLETED, self::NO_SHOW];

    /** The waiting minutes after the appointment start before the doctor can record the examination (protection against a wrong click). */
    public const DOCTOR_COMPLETE_AFTER_MINUTES = 10;

    /** The doctor sees their confirmed appointments and beyond (examination recorded, no-show) only. The rest of the staff see everything. */
    public function scopeVisibleTo($query, User $user)
    {
        return $user->isDoctor()
            ? $query->where('doctor_id', $user->doctorProfile->id ?? 0)->whereIn('status', self::DOCTOR_VISIBLE)->whereNull('closed_by_doctor_at')
            : $query;
    }

    /** The earliest time at which the doctor can record the examination (clinic time, which is the application time). */
    public function completableAt(): Carbon
    {
        return $this->startsAt()->addMinutes(self::DOCTOR_COMPLETE_AFTER_MINUTES);
    }

    public function canTransitionTo(string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$this->status] ?? [], true);
    }

    /**
     * Changing the status under a row lock, checking the transition table and writing to the log.
     *
     * @return bool false when the transition is not allowed (and the appointment is left unchanged)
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
                $attrs['slot_key'] = null; // The slot can be booked again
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
     * Rescheduling an appointment (pending or confirmed only). When a patient moves it themselves the appointment goes back to pending
     * so the clinic confirms it again. Availability is checked inside a transaction and the unique index is the last line of defence.
     *
     * @return bool|string true on success, or the error message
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
                    // v53: the duration stored on the appointment itself (the service can be longer or shorter than the appointment slot)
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

    /** Has its time not passed yet? */
    public function isUpcoming(): bool
    {
        return $this->startsAt()->isFuture();
    }

    /** The appointment start time as a Carbon instance */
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
        // v53: the clinic unit is one row that different services are booked against, and each service has its own capacity,
        // so the service is part of the key and two different services can be booked at the same time.
        return "{$doctorId}|{$date}|".substr($time, 0, 5).($serviceId ? "|s{$serviceId}" : '');
    }

    /** The time the examination was actually completed (so the re-examination validity is counted from completion, not from the booking) */
    public function completedAt(): ?Carbon
    {
        if ($this->status !== self::COMPLETED) {
            return null;
        }
        $at = $this->closed_by_doctor_at ?: $this->updated_at;

        return $at ? Carbon::parse($at) : null;
    }

    /** The service name at booking time (a stored copy), otherwise the current service name, otherwise a plain examination */
    public function getServiceLabelAttribute(): string
    {
        return (string) ($this->service_name ?: ($this->service?->name ?: 'كشف عادي'));
    }

    /** The provider name at booking time (a stored copy) */
    public function getProviderLabelAttribute(): string
    {
        return (string) ($this->provider_name ?: ($this->doctor?->name ?: '—'));
    }

    /** The specialty at booking time (a stored copy) */
    public function getSpecialtyLabelAttribute(): string
    {
        return (string) ($this->specialty_name ?: ($this->doctor?->specialty ?: ''));
    }

    /** The appointment duration in minutes (the stored copy, otherwise the difference between start and end) */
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

    /** @return string a 12-hour time with the Arabic am/pm marker, such as 10:30 in the morning */
    public static function arTime(string $time): string
    {
        // The format comes from a single owner setting (12 or 24 hours)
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
