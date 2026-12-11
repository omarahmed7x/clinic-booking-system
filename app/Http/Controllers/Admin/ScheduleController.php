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
 * The doctor's extra schedule: breaks, leave and exceptional days.
 * The clinic owner or manager for any doctor, and a doctor for their own schedule only.
 */
class ScheduleController extends Controller
{
    private function authorizeDoctor(Request $request, Doctor $doctor): void
    {
        $u = $request->user();
        abort_unless($u->isAdminLevel() || ($u->isDoctor() && $doctor->user_id === $u->id), 403);
    }

    /** The lock stops the doctor writing in their own schedule (management is always allowed) */
    /** $section: hours | vacations. Each section has its own key in the settings */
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

        return view('admin.schedule', [
            'doctor' => $doctor,
            'days' => WorkingHour::DAYS,
            'locked' => $locked,
            'canEdit' => $u->isAdminLevel() || ! $locked,
            'selfPage' => $u->isDoctor(),
            'canEditHours' => $canEditHours,
            'canEditVacations' => $canEditVacations,

        ]);
    }

    /** Editing the week's hours from the same page (a doctor for their own schedule, management for any doctor) */
    public function updateHours(Request $request, Doctor $doctor)
    {
        $this->authorizeWrite($request, $doctor);
        $request->validate([
            'hours' => 'required|array',
            'hours.*.start_time' => 'nullable|date_format:H:i',
            'hours.*.end_time' => 'nullable|date_format:H:i',
        ]);
        $clinicOff = Setting::closedWeekdays(); // Days the clinic is closed are not working days at all
        $workingAfter = 0;
        $plan = [];
        foreach (array_keys(WorkingHour::DAYS) as $day) {
            $row = $request->input("hours.$day", []);
            $off = in_array((int) $day, $clinicOff, true) || ! empty($row['is_off']);
            $from = $row['start_time'] ?? null;
            $to = $row['end_time'] ?? null;
            if (! $off) {
                $workingAfter++;
                // A working day needs a start and an end time, and the end has to be after the start
                if (! $from || ! $to) {
                    throw ValidationException::withMessages(['hours' => 'حدّد وقت البداية والنهاية لكل يوم شغال — أو اقفل اليوم.']);
                }
                if ($to <= $from) {
                    throw ValidationException::withMessages(['hours' => 'وقت النهاية لازم يكون بعد وقت البداية.']);
                }
            }
            $plan[$day] = ['start_time' => $off ? null : $from, 'end_time' => $off ? null : $to, 'is_off' => $off];
        }
        // Checked before any write: at least one working day has to remain
        if ($workingAfter === 0) {
            throw ValidationException::withMessages(['hours' => 'لازم يفضل يوم شغل واحد على الأقل — مش ممكن تقفل الأسبوع كله.']);
        }
        foreach ($plan as $day => $attrs) {
            WorkingHour::updateOrCreate(['doctor_id' => $doctor->id, 'weekday' => $day], $attrs);
        }
        Audit::log('schedule.changed', $doctor);

        return back()->with('ok', 'تم حفظ ساعات العمل');
    }

    /** Locking or unlocking a doctor's schedule, owner and manager only */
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
            // The same break on the same day cannot be repeated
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
        $d = $request->validate([
            'date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'date_to' => 'nullable|date_format:Y-m-d|after_or_equal:date',
            'reason' => 'nullable|string|max:120',
        ], [
            'date.after_or_equal' => 'مش ممكن تسجل إجازة في يوم عدّى.',
            'date_to.after_or_equal' => 'آخر يوم لازم يكون بعد أول يوم أو نفس اليوم.',
        ]);
        $from = Carbon::parse($d['date']);
        $to = Carbon::parse($d['date_to'] ?? $d['date']);
        abort_if($from->diffInDays($to) > Vacations::maxDays(), 422, 'أقصى مدة إجازة في طلب واحد '.Vacations::maxDays().' يوم.');
        $dates = [];
        for ($c = $from->copy(); $c->lte($to); $c->addDay()) {
            $dates[] = $c->toDateString();
        }

        // Days that are not working days at all (weekly day off or the clinic is closed) are skipped and the doctor is told
        $notWorkDays = array_unique(array_merge(
            WorkingHour::where('doctor_id', $doctor->id)->where('is_off', true)->pluck('weekday')->map(fn ($w) => (int) $w)->all(),
            Setting::closedWeekdays(),
        ));
        $skipped = array_values(array_filter($dates, fn ($day) => in_array((int) Carbon::parse($day)->dayOfWeek, $notWorkDays, true)));
        if ($skipped !== []) {
            $dates = array_values(array_diff($dates, $skipped));
            if ($dates === []) {
                return back()->with('info', 'اليوم ده إجازة أسبوعية أصلًا في جدولك — مش محتاج تضيفه كإجازة مؤقتة.');
            }
        }

        // Leave rules (a doctor is restricted, the owner and manager are not)
        if ($msg = Vacations::violation($doctor, $dates, $request->user())) {
            throw ValidationException::withMessages(['date' => $msg]);
        }
        foreach ($dates as $day) {
            DoctorLeave::updateOrCreate(['doctor_id' => $doctor->id, 'date' => $day], ['reason' => $d['reason'] ?? null, 'created_by_role' => $request->user()->role]);
        }
        Audit::log('schedule.changed', $doctor);

        // If appointments already exist on the leave days the staff member is warned; they are not cancelled automatically
        $n = $doctor->appointments()->where(function ($w) use ($dates) {
            foreach ($dates as $day) {
                $w->orWhereDate('date', $day);
            }
        })->whereIn('status', $request->user()->isDoctor() ? ['confirmed'] : ['pending', 'confirmed'])->count();

        $note = $skipped === [] ? '' : ' ('.count($skipped).' يوم مش شغل أصلًا، اتخطى)';
        if ($n) {
            return back()->with('info', "تمت إضافة الإجازة{$note}. تنبيه: فيه {$n} حجز موجود في الأيام دي، لازم تغيّر ميعادهم أو تلغيهم.");
        }

        return back()->with('ok', "تمت إضافة الإجازة{$note}");
    }

    /** Editing a temporary leave (date or reason) */
    public function updateLeave(Request $request, Doctor $doctor, DoctorLeave $leave)
    {
        $this->authorizeWrite($request, $doctor, 'vacations');
        abort_unless($leave->doctor_id === $doctor->id, 404);
        $d = $request->validate([
            'date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'reason' => 'nullable|string|max:120',
        ]);
        // No two leaves on the same day for the same doctor
        $dup = DoctorLeave::where('doctor_id', $doctor->id)->whereDate('date', $d['date'])->whereKeyNot($leave->id)->exists();
        if ($dup) {
            throw ValidationException::withMessages(['date' => 'اليوم ده متسجل إجازة بالفعل.']);
        }
        if ($msg = Vacations::violation($doctor, [$d['date']], $request->user())) {
            throw ValidationException::withMessages(['date' => $msg]);
        }
        $leave->update(['date' => $d['date'], 'reason' => $d['reason'] ?? null]);
        Audit::log('schedule.changed', $doctor);

        return back()->with('ok', 'تم تعديل الإجازة');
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
