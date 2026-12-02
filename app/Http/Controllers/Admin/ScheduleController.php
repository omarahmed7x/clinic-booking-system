<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\DoctorBreak;
use App\Models\DoctorException;
use App\Models\DoctorLeave;
use App\Models\Setting;
use App\Models\WorkingHour;
use App\Support\Audit;
use App\Support\Vacations;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * جدول الدكتور الإضافي: استراحات، إجازات، أيام استثنائية.
 * صاحب العيادة/المدير لأي دكتور، والدكتور لجدوله هو بس.
 */
class ScheduleController extends Controller
{
    private function authorizeDoctor(Request $request, Doctor $doctor): void
    {
        $u = $request->user();
        abort_unless($u->isAdminLevel() || ($u->isDoctor() && $doctor->user_id === $u->id), 403);
    }

    /** القفل بيمنع الدكتور من الكتابة في جدوله (الإدارة دايمًا مسموح لها) */
    /** $section: hours | vacations — كل قسم ليه مفتاحه في الإعدادات */
    private function authorizeWrite(Request $request, Doctor $doctor, string $section = 'hours'): void
    {
        $this->authorizeDoctor($request, $doctor);
        $u = $request->user();
        if (! $u->isDoctor()) {
            return;
        }
        abort_if(Vacations::scheduleLocked($doctor), 403, 'جدولك مقفول من الإدارة. كلّم إدارة العيادة لو محتاج تعديل.');
        abort_if($section === 'hours' && ! Vacations::hoursSelfEnabled(), 403, 'تعديل ساعات العمل من الإدارة بس دلوقتي.');
        abort_if($section === 'vacations' && ! Vacations::selfEnabled(), 403, 'إضافة الإجازة من الإدارة بس دلوقتي.');
    }

    public function show(Request $request, Doctor $doctor)
    {
        $this->authorizeDoctor($request, $doctor);
        $u = $request->user();
        $locked = $u->isDoctor() && Vacations::scheduleLocked($doctor);
        $canEditHours = $u->isAdminLevel() || (! $locked && Vacations::hoursSelfEnabled());
        $canEditVacations = $u->isAdminLevel() || (! $locked && Vacations::selfEnabled());
        $doctor->load(['breaks', 'workingHours', 'leaves' => fn ($q) => $q->whereDate('date', '>=', today())->orderBy('date'), 'exceptions' => fn ($q) => $q->whereDate('date', '>=', today())->orderBy('date')]);

        // أيام الإجازة الأسبوعية الثابتة: نفس WorkingHour.is_off اللي الحجز بيعتمد عليها
        $offDays = Setting::closedWeekdays();
        $workHours = $doctor->workingHours->keyBy('weekday');
        $scope = Vacations::overlapScope();
        $colleagueOff = [];
        if ($scope !== 'off') {
            $q = Doctor::query()->where('id', '!=', $doctor->id)->where('is_active', true);
            if ($scope === 'same_specialty') {
                $q->where('specialty_id', $doctor->specialty_id);
            }
            $colleagueOff = WorkingHour::query()->whereIn('doctor_id', $q->pluck('id'))->where('is_off', true)
                ->pluck('weekday')->map(fn ($w) => (int) $w)->unique()->values()->all();
        }
        // الأسبوع بيبدأ السبت (زي العيادة)، والجمعة إجازة العيادة ومش بتتختار
        $order = [6, 0, 1, 2, 3, 4, 5];
        $weekDays = [];
        foreach ($order as $wd) {
            $h = $workHours->get($wd);
            $weekDays[] = [
                'weekday' => $wd,
                'name' => WorkingHour::DAYS[$wd],
                'off' => $wd === 5 || in_array($wd, $offDays, true),        // الجمعة/إجازة العيادة
                'vacation' => $h ? (bool) $h->is_off : in_array($wd, [5, 6], true), // الدكتور مش شغال اليوم ده
                'colleague' => in_array($wd, $colleagueOff, true),
            ];
        }

        return view('admin.schedule', [
            'doctor' => $doctor,
            'days' => WorkingHour::DAYS,
            'locked' => $locked,
            'canEdit' => $u->isAdminLevel() || ! $locked,
            'selfPage' => $u->isDoctor(),
            'canEditHours' => $canEditHours,
            'canEditVacations' => $canEditVacations,
            'weekDays' => $weekDays,
            'vacationDays' => array_values(array_map(fn ($d) => $d['name'], array_filter($weekDays, fn ($d) => $d['vacation']))),
        ]);
    }

    /** تعديل ساعات الأسبوع من نفس الصفحة (الدكتور لجدوله، والإدارة لأي دكتور) */
    public function updateHours(Request $request, Doctor $doctor)
    {
        $this->authorizeWrite($request, $doctor);
        $request->validate([
            'hours' => 'required|array',
            'hours.*.start_time' => 'nullable|date_format:H:i',
            'hours.*.end_time' => 'nullable|date_format:H:i',
        ]);
        foreach (array_keys(WorkingHour::DAYS) as $day) {
            $row = $request->input("hours.$day", []);
            $off = ! empty($row['is_off']) || empty($row['start_time']) || empty($row['end_time'])
                || $row['end_time'] <= $row['start_time'];
            WorkingHour::updateOrCreate(
                ['doctor_id' => $doctor->id, 'weekday' => $day],
                ['start_time' => $off ? null : $row['start_time'], 'end_time' => $off ? null : $row['end_time'], 'is_off' => $off]
            );
        }
        Audit::log('schedule.changed', $doctor);

        return back()->with('ok', 'تم حفظ ساعات العمل');
    }

    /** أيام الإجازة الأسبوعية الثابتة: الدكتور بيختار أيام الأسبوع اللي مش شغال فيها */
    public function saveWeeklyVacation(Request $request, Doctor $doctor)
    {
        $this->authorizeWrite($request, $doctor, 'vacations');
        $d = $request->validate([
            'weekdays' => 'nullable|array|max:6',
            'weekdays.*' => 'integer|between:0,6',
        ], ['weekdays.*.between' => 'اختار أيام من الأسبوع بس.']);
        $days = array_values(array_unique(array_map('intval', (array) ($d['weekdays'] ?? []))));
        if (in_array(5, $days, true)) {
            throw ValidationException::withMessages(['weekdays' => 'الجمعة إجازة العيادة أصلًا، مش ممكن تختارها.']);
        }

        // قاعدة نفس التخصص: مانع إن دكتور تاني في نفس التخصص إجازته في نفس اليوم
        if ($request->user()->isDoctor() && Vacations::overlapScope() !== 'off') {
            $q = Doctor::query()->where('id', '!=', $doctor->id)->where('is_active', true);
            if (Vacations::overlapScope() === 'same_specialty') {
                $q->where('specialty_id', $doctor->specialty_id);
            }
            $taken = WorkingHour::query()->whereIn('doctor_id', $q->pluck('id'))->where('is_off', true)
                ->pluck('weekday')->map(fn ($w) => (int) $w)->unique()->all();
            if ($hit = array_values(array_intersect($days, $taken))) {
                throw ValidationException::withMessages(['weekdays' => 'اليوم ده ('.WorkingHour::DAYS[$hit[0]].') دكتور تاني في نفس التخصص إجازته فيه. اختار يوم تاني من فضلك.']);
            }
        }

        // اليوم اللي مش مختار = الدكتور شغال فيه، فبنشيل علامة الإجازة ونسيبه من غير ساعات لحد ما يظبطها
        foreach (array_keys(WorkingHour::DAYS) as $wd) {
            $h = WorkingHour::firstOrNew(['doctor_id' => $doctor->id, 'weekday' => $wd]);
            if (in_array($wd, $days, true)) {
                $h->fill(['is_off' => true, 'start_time' => null, 'end_time' => null])->save();
            } elseif ($h->exists && $h->is_off) {
                $h->fill(['is_off' => false])->save();
            }
        }
        Audit::log('schedule.changed', $doctor);

        return back()->with('ok', 'تم حفظ أيام الإجازة: '.($days === [] ? 'مفيش أيام إجازة أسبوعية' : implode('، ', array_map(fn ($d) => WorkingHour::DAYS[$d], $days))));
    }

    /** قفل/فتح جدول الدكتور، المالك والمدير بس */
    public function toggleLock(Request $request, Doctor $doctor)
    {
        abort_unless($request->user()->isAdminLevel(), 403);
        $doctor->update(['schedule_locked' => ! $doctor->schedule_locked]);
        Audit::log('schedule.lock', $doctor);

        return back()->with('ok', $doctor->schedule_locked ? 'تم قفل جدول '.$doctor->name.'. الدكتور مش هيقدر يعدّله' : 'تم فتح جدول '.$doctor->name.'. الدكتور يقدر يعدّل جدوله');
    }

    public function addBreak(Request $request, Doctor $doctor)
    {
        $this->authorizeWrite($request, $doctor);
        $d = $request->validate([
            'weekdays' => 'required|array|min:1',
            'weekdays.*' => 'integer|between:0,6',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
        ], [
            'weekdays.required' => 'اختار يوم واحد على الأقل للاستراحة.',
            'end_time.after' => 'نهاية الاستراحة لازم تكون بعد بدايتها',
        ]);
        foreach (array_unique($d['weekdays']) as $wd) {
            // نفس الاستراحة لنفس اليوم متتكررش
            $doctor->breaks()->firstOrCreate(
                ['weekday' => $wd, 'start_time' => $d['start_time'], 'end_time' => $d['end_time']],
            );
        }
        Audit::log('schedule.changed', $doctor);

        return back()->with('ok', 'تمت إضافة الاستراحة');
    }

    public function deleteBreak(Request $request, Doctor $doctor, DoctorBreak $break)
    {
        $this->authorizeWrite($request, $doctor);
        abort_unless($break->doctor_id === $doctor->id, 404);
        $break->delete();
        Audit::log('schedule.changed', $doctor);

        return back()->with('ok', 'تم حذف الاستراحة');
    }

    public function addLeave(Request $request, Doctor $doctor)
    {
        $this->authorizeWrite($request, $doctor, 'vacations');
        // الدكتور بيختار أيام من شريط الأسبوع (dates[])، والإدارة بتكتب من/لحد
        $d = $request->validate([
            'dates' => 'nullable|array|max:31',
            'dates.*' => 'date_format:Y-m-d|after_or_equal:today',
            'date' => 'required_without:dates|nullable|date_format:Y-m-d|after_or_equal:today',
            'date_to' => 'nullable|date_format:Y-m-d|after_or_equal:date',
            'reason' => 'nullable|string|max:120',
        ], [
            'date_to.after_or_equal' => 'آخر يوم لازم يكون بعد أول يوم أو نفس اليوم.',
            'dates.required' => 'اختار يوم واحد على الأقل من الأيام.',
            'dates.*.after_or_equal' => 'مش ممكن تحجز إجازة في يوم عدّى.',
        ]);
        $dates = array_values(array_unique(array_filter((array) ($d['dates'] ?? []))));
        if ($dates === []) {
            $from = Carbon::parse($d['date']);
            $to = Carbon::parse($d['date_to'] ?? $d['date']);
            abort_if($from->diffInDays($to) > 60, 422, 'أقصى مدة إجازة في طلب واحد 61 يوم.');
            for ($c = $from->copy(); $c->lte($to); $c->addDay()) {
                $dates[] = $c->toDateString();
            }
        }
        sort($dates);

        // قواعد الإجازات (الدكتور بيتقيّد، المالك والمدير لا). كل يوم بيتفحص لوحده
        // عشان الدكتور يختار أيام الأسبوع اللي عايزها (بدون حد 3 أيام) والسقف الشهري يفضل شغال.
        if ($request->filled('dates')) {
            foreach ($dates as $day) { // اختيار أيام من الشريط: كل يوم لوحده (مفيش حد 3 أيام)
                if ($msg = Vacations::violation($doctor, [$day], $request->user())) {
                    throw ValidationException::withMessages(['date' => $msg]);
                }
            }
        } elseif ($msg = Vacations::violation($doctor, $dates, $request->user())) {
            throw ValidationException::withMessages(['date' => $msg]);
        }
        foreach ($dates as $day) {
            DoctorLeave::updateOrCreate(['doctor_id' => $doctor->id, 'date' => $day], ['reason' => $d['reason'] ?? null, 'created_by_role' => $request->user()->role]);
        }
        Audit::log('schedule.changed', $doctor);

        // لو فيه حجوزات موجودة في أيام الإجازة نحذّر الموظف، مش بنلغيها تلقائيًا
        $n = $doctor->appointments()->where(function ($w) use ($dates) {
            foreach ($dates as $day) {
                $w->orWhereDate('date', $day);
            }
        })->whereIn('status', $request->user()->isDoctor() ? ['confirmed'] : ['pending', 'confirmed'])->count();

        return back()->with($n ? 'info' : 'ok', $n ? "تمت إضافة الإجازة. تنبيه: فيه {$n} حجز موجود في الأيام دي، لازم تغيّر ميعادهم أو تلغيهم." : 'تمت إضافة الإجازة');
    }

    public function deleteLeave(Request $request, Doctor $doctor, DoctorLeave $leave)
    {
        $this->authorizeWrite($request, $doctor, 'vacations');
        abort_unless($leave->doctor_id === $doctor->id, 404);
        $leave->delete();
        Audit::log('schedule.changed', $doctor);

        return back()->with('ok', 'تم حذف الإجازة');
    }

    public function addException(Request $request, Doctor $doctor)
    {
        $this->authorizeWrite($request, $doctor);
        $d = $request->validate([
            'date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
        ], ['end_time.after' => 'النهاية لازم تكون بعد البداية']);
        DoctorException::updateOrCreate(['doctor_id' => $doctor->id, 'date' => $d['date']], $d);
        Audit::log('schedule.changed', $doctor);

        return back()->with('ok', 'تمت إضافة اليوم الاستثنائي');
    }

    public function deleteException(Request $request, Doctor $doctor, DoctorException $exception)
    {
        $this->authorizeWrite($request, $doctor);
        abort_unless($exception->doctor_id === $doctor->id, 404);
        $exception->delete();
        Audit::log('schedule.changed', $doctor);

        return back()->with('ok', 'تم حذف اليوم الاستثنائي');
    }
}
