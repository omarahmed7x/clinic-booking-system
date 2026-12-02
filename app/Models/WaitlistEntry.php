<?php

namespace App\Models;

use App\Support\PhoneHash;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** قائمة انتظار: مريض عايز ميعاد مع دكتور معين لما يتفضى */
class WaitlistEntry extends Model
{
    protected $fillable = ['doctor_id', 'patient_name', 'patient_phone', 'patient_phone_hmac', 'preferred_date', 'note', 'status', 'appointment_id', 'created_by'];

    protected $casts = [
        'patient_phone' => 'encrypted',
        'note' => 'encrypted',
        'preferred_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::saving(function (WaitlistEntry $e) {
            $e->patient_phone_hmac = PhoneHash::hash($e->patient_phone);
        });
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /** عزل البيانات: الدكتور يشوف قائمة الانتظار بتاعته بس، زي Appointment::visibleTo */
    public function scopeVisibleTo($query, User $user)
    {
        return $user->isDoctor() ? $query->where('doctor_id', $user->doctorProfile->id ?? 0) : $query;
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
