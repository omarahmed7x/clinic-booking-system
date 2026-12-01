<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Appointment extends Model
{
    public const PENDING = 'pending';
    public const CONFIRMED = 'confirmed';
    public const CANCELLED = 'cancelled';

    public const STATUS_LABELS = [
        self::PENDING => 'قيد الانتظار',
        self::CONFIRMED => 'مؤكد',
        self::CANCELLED => 'ملغي',
    ];

    protected $fillable = [
        'code', 'doctor_id', 'service_id', 'patient_name', 'patient_phone', 'notes',
        'date', 'start_time', 'end_time', 'status', 'slot_key',
    ];

    protected $casts = ['date' => 'date'];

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
