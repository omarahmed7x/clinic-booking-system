<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorException;
use App\Models\DoctorLeave;
use App\Models\Setting;
use Carbon\Carbon;

/**
 * المواعيد المتاحة لدكتور في يوم. بتراعي: ساعات العمل الأسبوعية، اليوم الاستثنائي،
 * الإجازات (الدكتور + إجازات العيادة)، الاستراحات، أقصى عدد حجوزات في اليوم، والحجوزات الموجودة.
 */
class SlotService
{
    public const MAX_DAYS_AHEAD = 30;

    /** @return string[] مواعيد بصيغة HH:MM */
    public function available(Doctor $doctor, string $date): array
    {
        if (! $doctor->accepting_bookings) {
            return [];
        }

        $day = Carbon::parse($date)->startOfDay();
        $today = Carbon::today();

        if ($day->lt($today) || $day->gt($today->copy()->addDays(self::MAX_DAYS_AHEAD))) {
            return [];
        }
        $ymd = $day->toDateString();

        if (in_array($ymd, Setting::holidays(), true)) {
            return [];
        }
        if (DoctorLeave::where('doctor_id', $doctor->id)->whereDate('date', $ymd)->exists()) {
            return [];
        }
        // يوم إغلاق أسبوعي للعيادة كلها (مثلاً الجمعة) - اليوم الاستثنائي للدكتور بيغلّبه
        if (in_array($day->dayOfWeek, Setting::closedWeekdays(), true)
            && ! DoctorException::where('doctor_id', $doctor->id)->whereDate('date', $ymd)->exists()) {
            return [];
        }

        // يوم استثنائي بيغلب الجدول الأسبوعي
        $exception = DoctorException::where('doctor_id', $doctor->id)->whereDate('date', $ymd)->first();
        if ($exception) {
            [$from, $to] = [$exception->start_time, $exception->end_time];
        } else {
            $hours = $doctor->workingHours()->where('weekday', $day->dayOfWeek)->first();
            if (! $hours || $hours->is_off || ! $hours->start_time || ! $hours->end_time) {
                return [];
            }
            [$from, $to] = [$hours->start_time, $hours->end_time];
        }

        $active = Appointment::where('doctor_id', $doctor->id)->whereDate('date', $ymd)->whereNotIn('status', Appointment::FREES_SLOT);
        if ($doctor->max_per_day && (clone $active)->count() >= $doctor->max_per_day) {
            return [];
        }
        $booked = $active->pluck('start_time')->map(fn ($t) => substr($t, 0, 5))->all();

        $breaks = $exception ? [] : $doctor->breaks()->where('weekday', $day->dayOfWeek)->get();

        $slots = [];
        $step = max(5, $doctor->slot_minutes);
        $cursor = $day->copy()->setTimeFromTimeString($from);
        $end = $day->copy()->setTimeFromTimeString($to);
        $now = Carbon::now();

        while ($cursor->copy()->addMinutes($step)->lte($end)) {
            $slotEnd = $cursor->copy()->addMinutes($step);
            $label = $cursor->format('H:i');
            $inBreak = false;
            foreach ($breaks as $b) {
                $bs = $day->copy()->setTimeFromTimeString($b->start_time);
                $be = $day->copy()->setTimeFromTimeString($b->end_time);
                if ($cursor->lt($be) && $slotEnd->gt($bs)) {
                    $inBreak = true;
                    break;
                }
            }
            if (! $inBreak && ! in_array($label, $booked, true) && $cursor->gt($now)) {
                $slots[] = $label;
            }
            $cursor->addMinutes($step);
        }

        return $slots;
    }

    /**
     * حالة كل يوم في الأيام الجاية لدكتور معيّن (أو للعيادة عمومًا لو $doctor=null):
     * open متاح / off إجازة الدكتور / closed العيادة مغلقة (عطلة أو يوم إغلاق أسبوعي) / full اليوم مكتمل.
     * بيستخدم نفس قواعد available() بالظبط: الجدول الأسبوعي + الإجازات + الأيام الاستثنائية + العطلات.
     *
     * @return array<int, array{date:string, day:int, state:string, label:string}>
     */
    public function dayStates(?Doctor $doctor, int $days = 14): array
    {
        $holidays = Setting::holidays();
        $closedWeekdays = Setting::closedWeekdays();
        $today = Carbon::today();
        $out = [];

        for ($i = 0; $i < $days; $i++) {
            $day = $today->copy()->addDays($i);
            $ymd = $day->toDateString();
            $state = 'open';
            $label = '';

            if (in_array($ymd, $holidays, true)) {
                [$state, $label] = ['closed', 'عطلة رسمية'];
            } elseif (in_array($day->dayOfWeek, $closedWeekdays, true)) {
                // يوم استثنائي للدكتور بيفتح يوم الإغلاق
                $hasException = $doctor && DoctorException::where('doctor_id', $doctor->id)->whereDate('date', $ymd)->exists();
                if (! $hasException) {
                    [$state, $label] = ['closed', 'العيادة مغلقة'];
                }
            }

            if ($state === 'open' && $doctor) {
                $onLeave = DoctorLeave::where('doctor_id', $doctor->id)->whereDate('date', $ymd)->exists();
                $exception = DoctorException::where('doctor_id', $doctor->id)->whereDate('date', $ymd)->exists();
                $hours = $doctor->workingHours()->where('weekday', $day->dayOfWeek)->first();
                $weeklyOff = ! $hours || $hours->is_off || ! $hours->start_time || ! $hours->end_time;

                if ($onLeave) {
                    [$state, $label] = ['off', 'إجازة الدكتور'];
                } elseif ($weeklyOff && ! $exception) {
                    [$state, $label] = ['off', 'إجازة الدكتور'];
                } elseif (empty($this->available($doctor, $ymd))) {
                    [$state, $label] = ['full', 'مكتمل'];
                }
            }

            $out[] = ['date' => $ymd, 'day' => $day->dayOfWeek, 'state' => $state, 'label' => $label];
        }

        return $out;
    }

    public function isAvailable(Doctor $doctor, string $date, string $time): bool
    {
        return in_array(substr($time, 0, 5), $this->available($doctor, $date), true);
    }
}
