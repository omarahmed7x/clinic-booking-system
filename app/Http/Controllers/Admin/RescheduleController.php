<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Notifications\AppointmentStatusChanged;
use App\Support\Audit;
use Illuminate\Http\Request;

/** Rescheduling an appointment by a staff member (the status stays as it is). */
class RescheduleController extends Controller
{
    public function form(Request $request, Appointment $appointment)
    {
        abort_unless(Appointment::visibleTo($request->user())->whereKey($appointment->id)->exists(), 404);
        abort_unless($appointment->status === 'pending' || $appointment->status === 'confirmed', 404);

        return view('reschedule', [
            'a' => $appointment->load('doctor'), 'action' => route('admin.appointments.reschedule.update', $appointment),
            'back' => route('admin.appointments.show', $appointment), 'layout' => 'layouts.admin',
        ]);
    }

    public function update(Request $request, Appointment $appointment)
    {
        abort_unless(Appointment::visibleTo($request->user())->whereKey($appointment->id)->exists(), 404);
        $d = $request->validate(['date' => 'required|date_format:Y-m-d', 'time' => 'required|date_format:H:i']);
        $r = $appointment->reschedule($d['date'], $d['time'], 'staff', $request->user()->id);
        if ($r !== true) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $r], 422);
            }

            return back()->withErrors(['time' => $r]);
        }
        Audit::log('appointment.rescheduled', $appointment);
        $this->notify($appointment);

        if ($request->expectsJson()) {
            $a = $appointment->fresh(['doctor', 'service']);

            return response()->json([
                'ok' => true,
                'message' => 'تم تغيير الميعاد',
                'date_label' => $a->date_label,
                'time_label' => $a->time_label,
                'badge_html' => view('partials.status-badge', ['status' => $a->status, 'label' => $a->status_label])->render(),
                'actions_html' => view('admin._actions', ['a' => $a])->render(),
            ]);
        }

        return redirect()->route('admin.appointments.show', $appointment)->with('ok', 'تم تغيير الميعاد');
    }

    private function notify(Appointment $a): void
    {
        if ($a->user) {
            try {
                $a->user->notify(new AppointmentStatusChanged($a->load('doctor'), 'rescheduled'));
            } catch (\Throwable $e) {
                \Log::warning('reschedule notify failed: '.$e->getMessage());
            }
        }
    }
}
