<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** قائمة انتظار: مريض عايز ميعاد مع دكتور معين لما يتفضى */
class WaitlistEntry extends Model
{
    protected $fillable = ['doctor_id', 'patient_name', 'patient_phone', 'patient_phone_hmac', 'preferred_date', 'note', 'status', 'created_by'];

    protected $casts = [
        'patient_phone' => 'encrypted',
        'note' => 'encrypted',
        'preferred_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::saving(function (WaitlistEntry $e) {
            $e->patient_phone_hmac = \App\Support\PhoneHash::hash($e->patient_phone);
        });
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
