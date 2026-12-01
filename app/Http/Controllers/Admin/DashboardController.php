<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Notifications\AppointmentStatusChanged;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $query = Appointment::with(['doctor', 'service', 'user'])->orderBy('date')->orderBy('start_time');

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
            'doctors' => Doctor::all(),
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
        if ($appointment->status === Appointment::CANCELLED) {
            return back()->with('info', 'الحجز ملغي. مينفعش يتأكد.');
        }
        if ($appointment->status === Appointment::CONFIRMED) {
            return back();
        }

        $appointment->update(['status' => Appointment::CONFIRMED, 'confirmed_at' => now()]);
        $sent = $this->notifyPatient($appointment, Appointment::CONFIRMED);

        return back()->with('ok', 'تم تأكيد الحجز'.($sent ? ' وإشعار اتبعت للمريض.' : '. (الحجز ده من غير حساب، تواصل مع المريض واتساب.)'));
    }

    /** تسجيل إن المريض اتكشف (بيدخل في سجل الكشوفات بتاعه) */
    public function complete(Appointment $appointment)
    {
        if ($appointment->status !== Appointment::CONFIRMED) {
            return back()->with('info', 'بس الحجز المؤكد ينفع يتسجّل إنه اتكشف.');
        }
        $appointment->update(['status' => Appointment::COMPLETED]);

        return back()->with('ok', 'تم تسجيل الكشف في سجل المريض');
    }

    public function cancel(Appointment $appointment)
    {
        if (in_array($appointment->status, [Appointment::CANCELLED, Appointment::COMPLETED], true)) {
            return back();
        }

        // slot_key = null بيفضّي الميعاد يتحجز تاني
        $appointment->update(['status' => Appointment::CANCELLED, 'slot_key' => null, 'cancelled_by' => 'staff']);
        $this->notifyPatient($appointment, Appointment::CANCELLED);

        return back()->with('ok', 'تم إلغاء الحجز');
    }

    /** الحذف النهائي لصاحب العيادة بس */
    public function destroy(Appointment $appointment)
    {
        abort_unless(auth()->user()->isOwner(), 403);
        $appointment->delete();

        return back()->with('ok', 'تم حذف الحجز');
    }

    /** يبعت إشعار للمريض (جوا الموقع + إيميل). فشل الإيميل ما يوقفش العملية. */
    private function notifyPatient(Appointment $appointment, string $status): bool
    {
        $patient = $appointment->user;
        if (! $patient) {
            return false;
        }
        try {
            $patient->notify(new AppointmentStatusChanged($appointment->load('doctor'), $status));
        } catch (\Throwable $e) {
            Log::warning('Appointment notification mail failed: '.$e->getMessage());
        }

        return true;
    }
}
