<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Support\Audit;
use App\Support\PhoneHash;
use App\Support\TimeFmt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The registry: for the clinic owner only (v36).
 * Three tabs: cancelled, rejected and no-show appointments, deleted appointments, and the activity log (who did what).
 * Plus restoring an appointment to its slot when that slot is still free and in the future.
 */
class RegistryController extends Controller
{
    private const TABS = ['void', 'deleted', 'activity'];

    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'void';
        $q = trim((string) $request->query('q'));

        $appointments = collect();
        $logs = collect();
        $counts = [
            'void' => Appointment::whereIn('status', [Appointment::CANCELLED, Appointment::REJECTED, Appointment::NO_SHOW])->count(),
            'deleted' => Appointment::onlyTrashed()->count(),
            'activity' => (int) DB::table('activity_logs')->count(),
        ];

        if ($tab === 'activity') {
            $logs = DB::table('activity_logs')
                ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('action', 'like', "%{$q}%")->orWhere('actor_label', 'like', "%{$q}%")))
                ->orderByDesc('id')->paginate(30)->withQueryString();
        } else {
            $query = $tab === 'deleted'
                ? Appointment::onlyTrashed()->with(['doctor', 'service'])
                : Appointment::whereIn('status', [Appointment::CANCELLED, Appointment::REJECTED, Appointment::NO_SHOW])->with(['doctor', 'service']);

            if ($request->filled('doctor')) {
                $query->where('doctor_id', $request->integer('doctor'));
            }
            if ($request->filled('from')) {
                $query->whereDate('date', '>=', $request->query('from'));
            }
            if ($request->filled('to')) {
                $query->whereDate('date', '<=', $request->query('to'));
            }
            if ($q !== '') {
                $like = addcslashes($q, '%_\\');
                $hmac = preg_match('/^[0-9+\s-]{7,}$/', $q) ? PhoneHash::hash($q) : null;
                $query->where(function ($w) use ($like, $hmac) {
                    $w->where('patient_name', 'like', "%{$like}%")->orWhere('code', 'like', "%{$like}%");
                    if ($hmac) {
                        $w->orWhere('patient_phone_hmac', $hmac);
                    }
                });
            }
            $appointments = $query->orderByDesc('date')->orderByDesc('start_time')->paginate(20)->withQueryString();
        }

        return view('admin.registry', [
            'tab' => $tab,
            'q' => $q,
            'counts' => $counts,
            'appointments' => $appointments,
            'logs' => $logs,
            'doctors' => Doctor::orderBy('name')->get(['id', 'name', 'color']),
            'labels' => Audit::labels(),
        ]);
    }

    /** Restore a cancelled, rejected or no-show appointment, or a deleted one, provided the slot is still in the future and free. */
    public function restore(Request $request, Appointment $appointment)
    {
        $trashed = $appointment->trashed();
        $void = in_array($appointment->status, [Appointment::CANCELLED, Appointment::REJECTED, Appointment::NO_SHOW], true);
        if (! $trashed && ! $void) {
            return back()->with('error', 'الحجز ده شغال عادي، مش محتاج استعادة.');
        }
        if ($appointment->date->lt(today())) {
            return back()->with('error', 'ميعاد الحجز فات، ما ينفعش يتستعاد. اعمل حجز جديد بدل منه.');
        }
        $doctor = $appointment->doctor;
        if (! $doctor || ! $doctor->is_active) {
            return back()->with('error', 'الدكتور مش متاح دلوقتي، ما ينفعش يتستعاد الحجز.');
        }
        $time = substr((string) $appointment->start_time, 0, 5);
        $slotKey = Appointment::slotKey($doctor->id, $appointment->date->toDateString(), $time);
        $taken = Appointment::withTrashed()->where('slot_key', $slotKey)->whereKeyNot($appointment->id)->exists();
        if ($taken) {
            return back()->with('error', 'الميعاد ده بقى محجوز لحجز تاني. غيّر ميعاد الحجز بدل الاستعادة.');
        }

        $from = $appointment->status;
        DB::transaction(function () use ($appointment, $trashed, $slotKey, $from, $request) {
            if ($trashed) {
                $appointment->restore();
            }
            $appointment->update([
                'status' => Appointment::CONFIRMED,
                'slot_key' => $slotKey,
                'confirmed_at' => now(),
                'cancelled_by' => null,
            ]);
            DB::table('appointment_status_logs')->insert([
                'appointment_id' => $appointment->id, 'from_status' => $from, 'to_status' => Appointment::CONFIRMED,
                'actor_type' => 'staff', 'actor_id' => $request->user()->getKey(), 'note' => 'restored', 'created_at' => now(),
            ]);
            Audit::log('appointment.restored', $appointment);
        });

        return back()->with('ok', 'تم استعادة الحجز «'.$appointment->patient_name.'» يوم '.$appointment->date_label.' الساعة '.TimeFmt::display($appointment->start_time));
    }
}
