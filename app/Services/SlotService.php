<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorException;
use App\Models\DoctorLeave;
use App\Models\Setting;
use App\Models\WorkingHour;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * The slots available for a doctor on a day. It takes into account the weekly hours, an exceptional day,
 * leave (the doctor's and the clinic's), breaks, the maximum bookings per day, and the existing appointments.
 */
class SlotService
{
    public const MAX_DAYS_AHEAD = 30;

    /**
     * A doctor's data for a whole period in 5 queries only (instead of queries per day).
     *
     * @return array{leaves: array<string,bool>, exceptions: array<string,DoctorException>, hours: array<int,mixed>, breaks: array<int,mixed>, booked: array<string,array<int,array{0:string,1:string}>>}
     */
    public function context(Doctor $doctor, string $from, string $to, ?int $serviceId = null): array
    {
        $query = Appointment::where('doctor_id', $doctor->id)->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)
            ->whereNotIn('status', Appointment::FREES_SLOT);
        if ($doctor->isUnit()) {
            // The clinic unit: a clash is counted within the same service only (two different services run in parallel)
            $query->where('service_id', $serviceId ?: 0);
        }
        $active = $query->get(['date', 'start_time', 'end_time']);
        $booked = [];
        foreach ($active as $a) {
            $start = substr((string) $a->start_time, 0, 5);
            // v53: an appointment now has a different duration depending on the service, so a clash is counted by range (start and end), not by matching the start
            $end = substr((string) $a->end_time, 0, 5);
            if ($end === '' || $end <= $start) {
                $end = Carbon::createFromFormat('H:i', $start)->addMinutes(max(5, (int) $doctor->slot_minutes))->format('H:i');
            }
            $booked[Carbon::parse($a->date)->toDateString()][] = [$start, $end];
        }

        return [
            'leaves' => DoctorLeave::where('doctor_id', $doctor->id)->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->get()
                ->mapWithKeys(fn ($l) => [Carbon::parse($l->date)->toDateString() => true])->all(),
            'exceptions' => DoctorException::where('doctor_id', $doctor->id)->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->get()
                ->keyBy(fn ($e) => Carbon::parse($e->date)->toDateString())->all(),
            'hours' => $doctor->workingHours()->get()->keyBy('weekday')->all(),
            'breaks' => $doctor->breaks()->get()->groupBy('weekday')->all(),
            'booked' => $booked,
        ];
    }

    /**
     * @param  int|null  $duration  the service duration in minutes (null = the doctor's default appointment length)
     * @return string[] times in HH:MM form
     */
    public function available(Doctor $doctor, string $date, ?array $ctx = null, ?int $duration = null, ?int $serviceId = null): array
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
        $ctx ??= $this->context($doctor, $ymd, $ymd, $serviceId);

        if (in_array($ymd, Setting::holidays(), true)) {
            return [];
        }
        if (isset($ctx['leaves'][$ymd])) {
            return [];
        }
        $exception = $ctx['exceptions'][$ymd] ?? null;
        // A weekly closing day for the whole clinic (Friday, for example). A doctor's exceptional day overrides it
        if (in_array($day->dayOfWeek, Setting::closedWeekdays(), true) && ! $exception) {
            return [];
        }

        // An exceptional day overrides the weekly schedule
        if ($exception) {
            [$from, $to] = [$exception->start_time, $exception->end_time];
        } else {
            $hours = $ctx['hours'][$day->dayOfWeek] ?? null;
            if (! $hours) {
                // The doctor has not added hours yet, so the same default shown on their schedule page is used
                // (10 am to 6 pm, with Friday and Saturday off) instead of the booking page coming up empty for no clear reason
                if (in_array((int) $day->dayOfWeek, WorkingHour::DEFAULT_OFF, true)) {
                    return [];
                }
                [$from, $to] = [WorkingHour::DEFAULT_START, WorkingHour::DEFAULT_END];
            } elseif ($hours->is_off || ! $hours->start_time || ! $hours->end_time) {
                return [];
            } else {
                [$from, $to] = [$hours->start_time, $hours->end_time];
            }
        }

        $booked = $ctx['booked'][$ymd] ?? [];
        // The daily cap does not apply to the clinic unit: every service has its own capacity
        if (! $doctor->isUnit() && $doctor->max_per_day && count($booked) >= $doctor->max_per_day) {
            return [];
        }
        // The service duration drives the slot grid (the step between appointments)
        $step = max(5, $duration ?: (int) $doctor->slot_minutes);

        $breaks = $exception ? [] : ($ctx['breaks'][$day->dayOfWeek] ?? []);

        $slots = [];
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
            if (! $inBreak && ! $this->overlaps($label, $slotEnd->format('H:i'), $booked) && $cursor->gt($now)) {
                $slots[] = $label;
            }
            $cursor->addMinutes($step);
        }

        return $slots;
    }

    /**
     * The state of each of the coming days for a given doctor (or for the clinic in general when $doctor is null):
     * open is available / off is the doctor's leave / closed is the clinic shut (a holiday or a weekly closing day) / full is a fully booked day.
     * It uses exactly the same rules as available(): the weekly schedule, leave, exceptional days and holidays.
     *
     * @return array<int, array{date:string, day:int, state:string, label:string}>
     */
    public function dayStates(?Doctor $doctor, int $days = 14, ?int $duration = null, ?int $serviceId = null): array
    {
        $holidays = Setting::holidays();
        $closedWeekdays = Setting::closedWeekdays();
        $today = Carbon::today();
        $out = [];
        $ctx = $doctor ? $this->context($doctor, $today->toDateString(), $today->copy()->addDays($days)->toDateString(), $serviceId) : null;

        for ($i = 0; $i < $days; $i++) {
            $day = $today->copy()->addDays($i);
            $ymd = $day->toDateString();
            $state = 'open';
            $label = '';

            if (in_array($ymd, $holidays, true)) {
                [$state, $label] = ['closed', 'عطلة رسمية'];
            } elseif (in_array($day->dayOfWeek, $closedWeekdays, true)) {
                // A doctor's exceptional day can open a closing day
                $hasException = $doctor && isset($ctx['exceptions'][$ymd]);
                if (! $hasException) {
                    [$state, $label] = ['closed', 'العيادة مغلقة'];
                }
            }

            if ($state === 'open' && $doctor) {
                $onLeave = isset($ctx['leaves'][$ymd]);
                $exception = isset($ctx['exceptions'][$ymd]);
                $hours = $ctx['hours'][$day->dayOfWeek] ?? null;
                $weeklyOff = ! $hours || $hours->is_off || ! $hours->start_time || ! $hours->end_time;

                if ($onLeave) {
                    [$state, $label] = ['off', 'إجازة الدكتور'];
                } elseif ($weeklyOff && ! $exception) {
                    [$state, $label] = ['off', 'إجازة الدكتور'];
                } elseif (empty($this->available($doctor, $ymd, $ctx, $duration, $serviceId))) {
                    [$state, $label] = ['full', 'مكتمل'];
                }
            }

            $out[] = ['date' => $ymd, 'day' => $day->dayOfWeek, 'state' => $state, 'label' => $label];
        }

        return $out;
    }

    /**
     * The nearest available slot for a doctor (for the nearest appointment card). It searches up to MAX_DAYS_AHEAD days in one pass.
     * It is cached for one minute only, and the booking itself checks availability again.
     *
     * @return array{date:string, time:string, label:string}|null
     */
    public function nextAvailable(Doctor $doctor): ?array
    {
        if (! $doctor->is_active || ! $doctor->accepting_bookings) {
            return null;
        }

        return Cache::remember('next-slot:'.app()->getLocale().':'.$doctor->id.':'.Carbon::today()->toDateString(), 60, function () use ($doctor) {
            $today = Carbon::today();
            $ctx = $this->context($doctor, $today->toDateString(), $today->copy()->addDays(self::MAX_DAYS_AHEAD)->toDateString());
            for ($i = 0; $i <= self::MAX_DAYS_AHEAD; $i++) {
                $day = $today->copy()->addDays($i);
                $slots = $this->available($doctor, $day->toDateString(), $ctx);
                if ($slots) {
                    $time = $slots[0];
                    $h = (int) substr($time, 0, 2);
                    $dayLabel = match ($i) {
                        0 => __('النهارده'),
                        1 => __('بكرة'),
                        default => $day->locale(app()->getLocale())->isoFormat('dddd D MMM'),
                    };

                    return ['date' => $day->toDateString(), 'time' => $time, 'label' => $dayLabel.' '.(($h % 12) ?: 12).':'.substr($time, 3, 2).' '.($h >= 12 ? __('م') : __('ص'))];
                }
            }

            return null;
        });
    }

    /** Why does the card say there are no appointments? (for display on the public pages) */
    public function unavailableReason(Doctor $doctor): ?string
    {
        if (! $doctor->is_active) {
            return 'الطبيب مش متاح للحجز حاليًا.';
        }
        if (! $doctor->accepting_bookings) {
            return 'استقبال الحجوزات مع الدكتور ده متوقف مؤقتًا.';
        }

        return null;
    }

    public function isAvailable(Doctor $doctor, string $date, string $time, ?int $duration = null, ?int $serviceId = null): bool
    {
        return in_array(substr($time, 0, 5), $this->available($doctor, $date, null, $duration, $serviceId), true);
    }

    /**
     * Does this slot clash with an existing appointment? (the time ranges are compared, not just the start time)
     *
     * @param  array<int,array{0:string,1:string}>  $booked
     */
    private function overlaps(string $start, string $end, array $booked): bool
    {
        foreach ($booked as [$bStart, $bEnd]) {
            if ($start < $bEnd && $end > $bStart) {
                return true;
            }
        }

        return false;
    }
}
