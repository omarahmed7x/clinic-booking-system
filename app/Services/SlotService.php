<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Doctor;
use Carbon\Carbon;

/**
 * بيحسب المواعيد المتاحة للدكتور في يوم معين:
 * ساعات العمل -> نقسمها لمواعيد -> نشيل المحجوز -> نشيل اللي عدّى وقته.
 */
class SlotService
{
    public const MAX_DAYS_AHEAD = 30;

    /** @return string[] مواعيد بصيغة HH:MM */
    public function available(Doctor $doctor, string $date): array
    {
        $day = Carbon::parse($date)->startOfDay();
        $today = Carbon::today();

        if ($day->lt($today) || $day->gt($today->copy()->addDays(self::MAX_DAYS_AHEAD))) {
            return [];
        }

        $hours = $doctor->workingHours()->where('weekday', $day->dayOfWeek)->first();
        if (! $hours || $hours->is_off || ! $hours->start_time || ! $hours->end_time) {
            return [];
        }

        $booked = Appointment::where('doctor_id', $doctor->id)
            ->whereDate('date', $day->toDateString())
            ->whereNotIn('status', Appointment::FREES_SLOT)
            ->pluck('start_time')
            ->map(fn ($t) => substr($t, 0, 5))
            ->all();

        $slots = [];
        $step = max(5, $doctor->slot_minutes);
        $cursor = $day->copy()->setTimeFromTimeString($hours->start_time);
        $end = $day->copy()->setTimeFromTimeString($hours->end_time);
        $now = Carbon::now();

        while ($cursor->copy()->addMinutes($step)->lte($end)) {
            $label = $cursor->format('H:i');
            if (! in_array($label, $booked, true) && $cursor->gt($now)) {
                $slots[] = $label;
            }
            $cursor->addMinutes($step);
        }

        return $slots;
    }

    public function isAvailable(Doctor $doctor, string $date, string $time): bool
    {
        return in_array(substr($time, 0, 5), $this->available($doctor, $date), true);
    }
}
