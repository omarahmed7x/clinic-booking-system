<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\DoctorBreak;
use App\Models\DoctorException;
use App\Models\DoctorLeave;
use App\Models\WorkingHour;
use App\Support\Audit;
use Illuminate\Http\Request;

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

    public function show(Request $request, Doctor $doctor)
    {
        $this->authorizeDoctor($request, $doctor);
        $doctor->load(['breaks', 'leaves' => fn ($q) => $q->whereDate('date', '>=', today())->orderBy('date'), 'exceptions' => fn ($q) => $q->whereDate('date', '>=', today())->orderBy('date')]);

        return view('admin.schedule', ['doctor' => $doctor, 'days' => WorkingHour::DAYS]);
    }

    public function addBreak(Request $request, Doctor $doctor)
    {
        $this->authorizeDoctor($request, $doctor);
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
        $this->authorizeDoctor($request, $doctor);
        abort_unless($break->doctor_id === $doctor->id, 404);
        $break->delete();
        Audit::log('schedule.changed', $doctor);

        return back()->with('ok', 'تم حذف الاستراحة');
    }

    public function addLeave(Request $request, Doctor $doctor)
    {
        $this->authorizeDoctor($request, $doctor);
        $d = $request->validate(['date' => 'required|date_format:Y-m-d|after_or_equal:today', 'reason' => 'nullable|string|max:120']);
        DoctorLeave::updateOrCreate(['doctor_id' => $doctor->id, 'date' => $d['date']], ['reason' => $d['reason'] ?? null]);
        Audit::log('schedule.changed', $doctor);

        // لو فيه حجوزات موجودة في يوم الإجازة نحذّر الموظف، مش بنلغيها تلقائيًا
        $n = $doctor->appointments()->whereDate('date', $d['date'])->whereIn('status', ['pending', 'confirmed'])->count();

        return back()->with($n ? 'info' : 'ok', $n ? "تمت إضافة الإجازة. تنبيه: فيه {$n} حجز موجود في اليوم ده، لازم تغيّر ميعادهم أو تلغيهم." : 'تمت إضافة الإجازة');
    }

    public function deleteLeave(Request $request, Doctor $doctor, DoctorLeave $leave)
    {
        $this->authorizeDoctor($request, $doctor);
        abort_unless($leave->doctor_id === $doctor->id, 404);
        $leave->delete();
        Audit::log('schedule.changed', $doctor);

        return back()->with('ok', 'تم حذف الإجازة');
    }

    public function addException(Request $request, Doctor $doctor)
    {
        $this->authorizeDoctor($request, $doctor);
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
        $this->authorizeDoctor($request, $doctor);
        abort_unless($exception->doctor_id === $doctor->id, 404);
        $exception->delete();
        Audit::log('schedule.changed', $doctor);

        return back()->with('ok', 'تم حذف اليوم الاستثنائي');
    }
}
