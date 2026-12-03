<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Service;
use App\Models\Specialty;
use App\Services\SlotService;
use App\Support\Audit;
use App\Support\DoctorAlerts;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** حجز من الاستقبال: الموظف بيحجز للمريض، الحجز بيتأكد على طول */
class ReceptionBookingController extends Controller
{
    public function create(Request $request)
    {
        $user = $request->user();

        return view('admin.reception-booking', [
            // الدكتور بيحجز لنفسه بس — الاستقبال والإدارة لأي دكتور
            'doctors' => Doctor::where('is_active', true)->where('accepting_bookings', true)
                ->when($user->isDoctor(), fn ($q) => $q->where('user_id', $user->id))
                ->ordered()->get(['id', 'name', 'fee', 'specialty_id']),
            'services' => Service::where('is_active', true)->get(['id', 'name', 'price', 'is_checkup']),
            'specialties' => Specialty::activeCached(),
        ]);
    }

    public function store(Request $request, SlotService $slots)
    {
        $data = $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'service_id' => 'nullable|exists:services,id',
            'date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'time' => 'required|date_format:H:i',
            'patient_name' => 'required|string|min:3|max:100',
            'patient_phone' => ['required', 'regex:'.RegisterController::PHONE_REGEX],
            'staff_notes' => 'nullable|string|max:500',
            'specialty_id' => 'nullable|exists:specialties,id',
        ], [
            'patient_phone.regex' => 'اكتب رقم موبايل مصري صحيح (مثال: 01012345678)',
            'time.required' => 'اختار ميعاد من المواعيد المتاحة',
        ]);

        $doctor = Doctor::where('is_active', true)->where('accepting_bookings', true)->findOrFail($data['doctor_id']);
        // الدكتور ميحجزش لغيره — أي doctor_id تاني بيترفض
        abort_if($request->user()->isDoctor() && $doctor->user_id !== $request->user()->id, 403);
        // الدكتور لازم يكون من التخصص المختار (لو الموظف اختار تخصص)
        if ($request->filled('specialty_id') && (int) $doctor->specialty_id !== (int) $request->input('specialty_id')) {
            throw ValidationException::withMessages(['doctor_id' => 'الدكتور ده مش من التخصص المختار، اختار دكتور من نفس التخصص.']);
        }
        $phone = RegisterController::normalizePhone($data['patient_phone']);
        $staff = $request->user();

        $appointment = DB::transaction(function () use ($data, $doctor, $slots, $phone) {
            if (! $slots->isAvailable($doctor, $data['date'], $data['time'])) {
                throw ValidationException::withMessages(['time' => 'الميعاد ده اتحجز أو مش متاح، اختار ميعاد تاني.']);
            }
            $start = Carbon::createFromFormat('H:i', $data['time']);

            try {
                return Appointment::create([
                    'code' => Appointment::makeCode(),
                    'user_id' => null,
                    'doctor_id' => $doctor->id,
                    'service_id' => $data['service_id'] ?? null,
                    'patient_name' => $data['patient_name'],
                    'patient_phone' => $phone,
                    'staff_notes' => $data['staff_notes'] ?? null,
                    'amount_due' => Service::priceFor(isset($data['service_id']) ? Service::find($data['service_id']) : null, $doctor),
                    'payment_method' => 'cash',
                    'date' => $data['date'],
                    'start_time' => $start->format('H:i:s'),
                    'end_time' => $start->copy()->addMinutes($doctor->slot_minutes)->format('H:i:s'),
                    'status' => Appointment::CONFIRMED,
                    'confirmed_at' => now(),
                    'slot_key' => Appointment::slotKey($doctor->id, $data['date'], $data['time']),
                ]);
            } catch (QueryException $e) {
                throw ValidationException::withMessages(['time' => 'حد تاني حجز الميعاد ده من لحظات، اختار ميعاد تاني.']);
            }
        });

        DB::table('appointment_status_logs')->insert([
            'appointment_id' => $appointment->id, 'from_status' => null, 'to_status' => Appointment::CONFIRMED,
            'actor_type' => 'staff', 'actor_id' => $staff->id, 'created_at' => now(),
        ]);
        Audit::log('booking.reception_create', $appointment, null, 'code '.$appointment->code);

        // تنبيه الدكتور بحالة جديدة اتسجلت له (لو الدكتور هو اللي سجّلها مش هيتبعت له)
        DoctorAlerts::newCase($appointment, $staff->id);

        return redirect()->route('admin.dashboard', ['date' => $data['date']])
            ->with('ok', 'اتحجز واتأكد الميعاد رقم '.$appointment->code);
    }
}
