<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Specialty;
use App\Services\SlotService;
use App\Support\Audit;
use App\Support\BookingRules;
use App\Support\DoctorAlerts;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Booking from reception: a staff member books for the patient, and the appointment is confirmed immediately */
class ReceptionBookingController extends Controller
{
    public function create(Request $request)
    {
        $user = $request->user();

        $services = BookingRules::bookableServices();
        $doctors = Doctor::with(['specialties:id,name', 'services' => fn ($w) => $w->wherePivot('is_active', true)])
            ->where('is_active', true)->where('accepting_bookings', true)
            ->where('provider_type', '<>', Doctor::TYPE_UNIT)
            // A doctor books for themselves only. Reception and management can book for any doctor
            ->when($user->isDoctor(), fn ($q) => $q->where('user_id', $user->id))
            ->ordered()->get();

        $serviceConfig = [];
        foreach ($services as $s) {
            $serviceConfig[$s->id] = [
                'spec' => (bool) $s->requires_specialty,
                'doc' => (bool) $s->requires_doctor,
                'reexam' => (bool) $s->is_reexam,
                'price' => $s->price_set ? (int) $s->price : null,
                'state' => $s->price_set ? (((int) $s->price) > 0 ? 'paid' : 'free') : 'unset',
                'duration' => $s->duration_minutes ? (int) $s->duration_minutes : null,
                'specialties' => $s->specialties->pluck('id')->map(fn ($i) => (int) $i)->values()->all(),
                'providers' => $s->providers->pluck('id')->map(fn ($i) => (int) $i)->values()->all(),
            ];
        }

        return view('admin.reception-booking', [
            'doctors' => $doctors,
            'services' => $services,
            'serviceConfig' => $serviceConfig,
            'specialties' => Specialty::activeList(),
        ]);
    }

    public function store(Request $request, SlotService $slots)
    {
        $data = $request->validate([
            'doctor_id' => 'nullable|exists:doctors,id',
            'service_id' => 'nullable|exists:services,id',
            'specialty_id' => 'nullable|exists:specialties,id',
            'previous_code' => 'nullable|string|max:12',
            'date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'time' => 'required|date_format:H:i',
            'patient_name' => 'required|string|min:3|max:100',
            'patient_phone' => ['required', 'regex:'.RegisterController::PHONE_REGEX],
            'staff_notes' => 'nullable|string|max:500',
        ], [
            'patient_phone.regex' => 'اكتب رقم موبايل مصري صحيح (مثال: 01012345678)',
            'time.required' => 'اختار ميعاد من المواعيد المتاحة',
        ]);

        $phone = RegisterController::normalizePhone($data['patient_phone']);
        $staff = $request->user();

        // Exactly the same booking rules as the site (service, specialty, doctor, re-examination), with no duplicated logic
        $ctx = BookingRules::prepare($data + ['patient_phone' => $phone], null);
        $doctor = $ctx['doctor'];
        // A doctor cannot book for anyone else: any other doctor_id is refused
        abort_if($staff->isDoctor() && $doctor->user_id !== $staff->id, 403);

        $service = $ctx['service'];
        $duration = max(5, (int) $ctx['duration']);

        $appointment = DB::transaction(function () use ($data, $ctx, $doctor, $service, $duration, $slots, $phone) {
            if (! $slots->isAvailable($doctor, $data['date'], $data['time'], $duration, $service?->id)) {
                throw ValidationException::withMessages(['time' => 'الميعاد ده اتحجز أو مش متاح، اختار ميعاد تاني.']);
            }
            $start = Carbon::createFromFormat('H:i', $data['time']);
            $end = $start->copy()->addMinutes($duration);

            // v53: overlap is prevented by the time range, not by matching the start time
            $overlapQuery = Appointment::where('doctor_id', $doctor->id)
                ->whereDate('date', $data['date'])
                ->whereNotIn('status', Appointment::FREES_SLOT)
                ->where('start_time', '<', $end->format('H:i:s'))
                ->where('end_time', '>', $start->format('H:i:s'));
            if ($doctor->isUnit()) {
                $overlapQuery->where('service_id', $service?->id);
            }
            $overlap = $overlapQuery->lockForUpdate()->exists();
            if ($overlap) {
                throw ValidationException::withMessages(['time' => 'الميعاد ده بيتعارض مع حجز موجود، اختار ميعاد تاني.']);
            }

            try {
                return Appointment::create([
                    'code' => Appointment::makeCode(),
                    'user_id' => null,
                    'doctor_id' => $doctor->id,
                    'service_id' => $service?->id,
                    'patient_name' => $data['patient_name'],
                    'patient_phone' => $phone,
                    'staff_notes' => $data['staff_notes'] ?? null,
                    'amount_due' => (int) ($ctx['amount'] ?? 0),
                    'service_name' => $service?->name,
                    'provider_name' => $doctor->name,
                    'specialty_name' => BookingRules::specialtyName($ctx['specialty_id'], $doctor),
                    'specialty_id' => $ctx['specialty_id'],
                    'duration_minutes' => $duration,
                    'price_state' => $ctx['price_state'],
                    'reexam_of_id' => $ctx['previous']?->id,
                    'payment_method' => 'cash',
                    'date' => $data['date'],
                    'start_time' => $start->format('H:i:s'),
                    'end_time' => $end->format('H:i:s'),
                    'status' => Appointment::CONFIRMED,
                    'confirmed_at' => now(),
                    'slot_key' => Appointment::slotKey($doctor->id, $data['date'], $data['time'], $doctor->isUnit() ? $service?->id : null),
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

        // Notify the doctor of a new appointment recorded for them (not sent when the doctor recorded it themselves)
        DoctorAlerts::newCase($appointment, $staff->id);

        return redirect()->route('admin.dashboard', ['date' => $data['date']])
            ->with('ok', 'اتحجز واتأكد الميعاد رقم '.$appointment->code);
    }
}
