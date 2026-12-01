<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $query = Appointment::with(['doctor', 'service'])->orderBy('date')->orderBy('start_time');

        $status = $request->query('status');
        if (in_array($status, array_keys(Appointment::STATUS_LABELS), true)) {
            $query->where('status', $status);
        }
        if ($request->filled('doctor')) {
            $query->where('doctor_id', $request->integer('doctor'));
        }
        if ($request->filled('date')) {
            $query->whereDate('date', $request->query('date'));
        } elseif (! $request->boolean('all')) {
            $query->whereDate('date', '>=', Carbon::today());
        }
        if ($request->filled('q')) {
            $q = $request->query('q');
            $query->where(fn ($w) => $w->where('patient_name', 'like', "%{$q}%")
                ->orWhere('patient_phone', 'like', "%{$q}%")
                ->orWhere('code', 'like', "%{$q}%"));
        }

        return view('admin.dashboard', [
            'appointments' => $query->paginate(15)->withQueryString(),
            'doctors' => \App\Models\Doctor::all(),
            'stats' => [
                'today' => Appointment::whereDate('date', Carbon::today())->where('status', '!=', Appointment::CANCELLED)->count(),
                'pending' => Appointment::where('status', Appointment::PENDING)->whereDate('date', '>=', Carbon::today())->count(),
                'confirmed' => Appointment::where('status', Appointment::CONFIRMED)->whereDate('date', '>=', Carbon::today())->count(),
                'cancelled' => Appointment::where('status', Appointment::CANCELLED)->count(),
            ],
        ]);
    }

    public function confirm(Appointment $appointment)
    {
        $appointment->update(['status' => Appointment::CONFIRMED]);

        return back()->with('ok', 'تم تأكيد الحجز');
    }

    public function cancel(Appointment $appointment)
    {
        // slot_key = null بيفضّي الميعاد يتحجز تاني
        $appointment->update(['status' => Appointment::CANCELLED, 'slot_key' => null]);

        return back()->with('ok', 'تم إلغاء الحجز');
    }

    public function destroy(Appointment $appointment)
    {
        $appointment->delete();

        return back()->with('ok', 'تم حذف الحجز');
    }
}
