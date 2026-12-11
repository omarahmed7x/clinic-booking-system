<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorLeave;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    /** The appointments calendar: day / week / month views. The week starts on Saturday. */
    public function index(Request $request)
    {
        $view = in_array($request->query('view'), ['day', 'week', 'month'], true) ? $request->query('view') : 'week';
        try {
            $anchor = Carbon::parse((string) $request->query('date'))->startOfDay();
        } catch (\Throwable) {
            $anchor = Carbon::today();
        }

        [$from, $to] = match ($view) {
            'day' => [$anchor->copy(), $anchor->copy()],
            'month' => [$anchor->copy()->startOfMonth(), $anchor->copy()->endOfMonth()],
            default => [$anchor->copy()->startOfWeek(Carbon::SATURDAY), $anchor->copy()->endOfWeek(Carbon::FRIDAY)],
        };

        $query = Appointment::visibleTo($request->user())
            ->with(['doctor', 'service'])
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->orderBy('date')->orderBy('start_time');
        if ($request->filled('doctor')) {
            $query->where('doctor_id', $request->integer('doctor'));
        }

        $leaves = DoctorLeave::with('doctor:id,name,user_id')
            ->whereDate('date', '>=', $from->toDateString())->whereDate('date', '<=', $to->toDateString())
            ->when($request->filled('doctor'), fn ($q) => $q->where('doctor_id', $request->integer('doctor')))
            ->when($request->user()->isDoctor(), fn ($q) => $q->whereHas('doctor', fn ($w) => $w->where('user_id', $request->user()->id)))
            ->get()->groupBy(fn ($l) => $l->date->toDateString());

        return view('admin.calendar', [
            'leavesByDate' => $leaves,
            'view' => $view,
            'anchor' => $anchor,
            'from' => $from,
            'to' => $to,
            'byDate' => $query->get()->groupBy(fn (Appointment $a) => $a->date->toDateString()),
            'doctors' => $request->user()->isDoctor() ? collect() : Doctor::where('is_active', true)->orderBy('name')->get(),
            'prevDate' => $this->shift($view, $anchor, -1),
            'nextDate' => $this->shift($view, $anchor, 1),
        ]);
    }

    private function shift(string $view, Carbon $anchor, int $dir): string
    {
        return (match ($view) {
            'day' => $anchor->copy()->addDays($dir),
            'month' => $anchor->copy()->addMonthsNoOverflow($dir),
            default => $anchor->copy()->addWeeks($dir),
        })->toDateString();
    }
}
