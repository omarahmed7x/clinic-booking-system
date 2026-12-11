<?php

namespace App\Support;

use App\Models\Doctor;
use App\Models\DoctorLeave;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;

/** Doctor leave rules (path 4). The single source of the decision: a doctor is restricted, the owner and manager are not. */
class Vacations
{
    public static function selfEnabled(): bool
    {
        return Setting::get('vacation_self_enabled', '1') === '1';
    }

    /** The doctor's schedule lock: per doctor, or a general lock from the settings (only the owner or manager changes it) */
    /** Does the doctor edit their own working hours? (a separate switch in the settings) */
    public static function hoursSelfEnabled(): bool
    {
        return Setting::get('doctors_edit_hours', '1') === '1';
    }

    public static function scheduleLocked(Doctor $doctor): bool
    {
        return (bool) $doctor->schedule_locked || Setting::get('schedule_lock_all', '0') === '1';
    }

    public static function maxDays(): int
    {
        return max(1, (int) Setting::get('vacation_max_days', '3'));
    }

    /** 0 means no monthly cap */
    public static function monthlyCap(): int
    {
        return max(0, (int) Setting::get('vacation_monthly_cap', '0'));
    }

    /** same_specialty (the default) | all | off */
    public static function overlapScope(): string
    {
        $v = Setting::get('vacation_overlap_scope', 'same_specialty');

        return in_array($v, ['same_specialty', 'all', 'off'], true) ? $v : 'same_specialty';
    }

    /**
     * @param  list<string>  $dates  Y-m-d
     * @return string|null the refusal message, or null when it is allowed (management always gets null)
     */
    public static function violation(Doctor $doctor, array $dates, User $by): ?string
    {
        if ($by->isAdminLevel() || $dates === []) {
            return null;
        }
        if (! self::selfEnabled()) {
            return 'طلب الإجازة من الدكتور مقفول حاليًا. كلّم إدارة العيادة.';
        }
        if (count($dates) > self::maxDays()) {
            return 'الحد الأقصى المسموح '.self::maxDays().' أيام في المرة الواحدة.';
        }
        $new = array_values(array_filter($dates, fn ($d) => ! DoctorLeave::where('doctor_id', $doctor->id)->whereDate('date', $d)->exists()));
        if (self::monthlyCap() > 0) {
            foreach (collect($new)->groupBy(fn ($d) => substr($d, 0, 7)) as $ym => $days) {
                $has = DoctorLeave::where('doctor_id', $doctor->id)
                    ->whereDate('date', '>=', $ym.'-01')->whereDate('date', '<=', Carbon::parse($ym.'-01')->endOfMonth()->toDateString())->count();
                if ($has + $days->count() > self::monthlyCap()) {
                    return 'تعدّيت الحد الشهري للإجازات ('.self::monthlyCap().' أيام في الشهر).';
                }
            }
        }
        foreach ($new as $d) {
            $n = $doctor->appointments()->whereDate('date', $d)->whereIn('status', ['pending', 'confirmed'])->count();
            if ($n > 0) {
                return "فيه {$n} حجز على يوم {$d}. لازم تتغيّر مواعيدهم الأول أو كلّم الإدارة.";
            }
        }
        if (self::overlapScope() !== 'off') {
            $q = DoctorLeave::where('doctor_id', '!=', $doctor->id)->where(function ($w) use ($new) {
                foreach ($new as $d) {
                    $w->orWhereDate('date', $d);
                }
            });
            if (self::overlapScope() === 'same_specialty') {
                $q->whereHas('doctor', fn ($w) => $w->where('specialty_id', $doctor->specialty_id));
            }
            if ($q->exists()) {
                return 'اليوم ده محجوز كإجازة لزميل آخر. اختار يوم تاني من فضلك.';
            }
        }

        return null;
    }
}
