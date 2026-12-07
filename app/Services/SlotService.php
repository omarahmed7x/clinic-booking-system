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
 * المواعيد المتاحة لدكتور في يوم. بتراعي: ساعات العمل الأسبوعية، اليوم الاستثنائي،
 * الإجازات (الدكتور + إجازات العيادة)، الاستراحات، أقصى عدد حجوزات في اليوم، والحجوزات الموجودة.
 */
class SlotService
{
    public const MAX_DAYS_AHEAD = 30;

    /**
     * بيانات الدكتور لفترة كاملة في 5 استعلامات بس (بدل استعلامات لكل يوم).
     *
     * @return array{leaves: array<string,bool>, exceptions: array<string,DoctorException>, hours: array<int,mixed>, breaks: array<int,mixed>, booked: array<string,array<int,array{0:string,1:string}>>}
     */
    public function context(Doctor $doctor, string $from, string $to, ?int $serviceId = null): array
    {
        $query = Appointment::where('doctor_id', $doctor->id)->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)
            ->whereNotIn('status', Appointment::FREES_SLOT);
        if ($doctor->isUnit()) {
            // وحدة العيادة: التعارض بيتحسب جوه نفس الخدمة بس (خدمتين مختلفتين بيشتغلوا بالتوازي)
            $query->where('service_id', $serviceId ?: 0);
        }
        $active = $query->get(['date', 'start_time', 'end_time']);
        $booked = [];
        foreach ($active as $a) {
            $start = substr((string) $a->start_time, 0, 5);
            // v53: الحجز بقى له مدة مختلفة حسب الخدمة، فالتعارض بيتحسب بالنطاق (بداية/نهاية) مش بتطابق البداية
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
     * @param  int|null  $duration  مدة الخدمة بالدقايق (null = مدة الموعد الافتراضية عند الدكتور)
     * @return string[] مواعيد بصيغة HH:MM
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
        // يوم إغلاق أسبوعي للعيادة كلها (مثلاً الجمعة) - اليوم الاستثنائي للدكتور بيغلّبه
        if (in_array($day->dayOfWeek, Setting::closedWeekdays(), true) && ! $exception) {
            return [];
        }

        // يوم استثنائي بيغلب الجدول الأسبوعي
        if ($exception) {
            [$from, $to] = [$exception->start_time, $exception->end_time];
        } else {
            $hours = $ctx['hours'][$day->dayOfWeek] ?? null;
            if (! $hours) {
                // الدكتور لسه مضفش ساعات: بنستخدم نفس الافتراضي اللي بيظهرله في صفحة جدوله
                // (10 ص - 6 م، والجمعة والسبت إجازة) بدل ما الحجز يبقى فاضي من غير سبب واضح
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
        // سقف اليوم مش بيتطبق على وحدة العيادة: كل خدمة ليها طاقتها المستقلة
        if (! $doctor->isUnit() && $doctor->max_per_day && count($booked) >= $doctor->max_per_day) {
            return [];
        }
        // مدة الخدمة بتحكم شبكة المواعيد (خطوة كل ميعاد)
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
     * حالة كل يوم في الأيام الجاية لدكتور معيّن (أو للعيادة عمومًا لو $doctor=null):
     * open متاح / off إجازة الدكتور / closed العيادة مغلقة (عطلة أو يوم إغلاق أسبوعي) / full اليوم مكتمل.
     * بيستخدم نفس قواعد available() بالظبط: الجدول الأسبوعي + الإجازات + الأيام الاستثنائية + العطلات.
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
                // يوم استثنائي للدكتور بيفتح يوم الإغلاق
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
     * أقرب ميعاد متاح لدكتور (لكارت «أقرب ميعاد»). بيدور لحد MAX_DAYS_AHEAD يوم بسياق واحد.
     * بيتخزّن دقيقة واحدة بس، والحجز نفسه بيتأكد من التوافر تاني.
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

    /** ليه الكارت بيقول «مفيش مواعيد»؟ (للعرض في الصفحات العامة) */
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
     * الميعاد ده بيتقاطع مع حجز موجود؟ (بنقارن النطاق الزمني، مش وقت البداية بس)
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
