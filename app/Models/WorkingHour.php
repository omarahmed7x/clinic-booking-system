<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkingHour extends Model
{
    public $timestamps = false;

    protected $fillable = ['doctor_id', 'weekday', 'start_time', 'end_time', 'is_off'];

    protected $casts = ['is_off' => 'boolean'];

    /** المواعيد الافتراضية لما الدكتور لسه مضفش ساعات (نفس اللي بتظهر في صفحة جدوله) */
    public const DEFAULT_START = '10:00';

    public const DEFAULT_END = '18:00';

    /** @return list<int> */
    public const DEFAULT_OFF = [5, 6];

    public const DAYS = [
        0 => 'الأحد', 1 => 'الإثنين', 2 => 'الثلاثاء', 3 => 'الأربعاء',
        4 => 'الخميس', 5 => 'الجمعة', 6 => 'السبت',
    ];
}
