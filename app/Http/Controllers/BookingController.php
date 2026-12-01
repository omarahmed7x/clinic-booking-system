<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Service;
use App\Services\SlotService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function create(Request $request)
    {
        return view('booking', [
            'doctors' => Doctor::where('is_active', true)->get(),
            'services' => Service::where('is_active', true)->get(),
            'selectedDoctor' => $request->integer('doctor'),
            'selectedService' => $request->integer('service'),
            'maxDate' => Carbon::today()->addDays(SlotService::MAX_DAYS_AHEAD)->toDateString(),
        ]);
    }

    /** JSON: المواعيد المتاحة لدكتور في يوم معين (بيستدعيها الجافاسكريبت) */
    public function slots(Request $request, SlotService $slots)
    {
        $data = $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'date' => 'required|date_format:Y-m-d',
        ]);

        $doctor = Doctor::where('is_active', true)->findOrFail($data['doctor_id']);

        return response()->json([
            'slots' => collect($slots->available($doctor, $data['date']))
                ->map(fn ($t) => ['value' => $t, 'label' => Appointment::arTime($t)])
                ->values(),
        ]);
    }

    public function store(Request $request, SlotService $slots)
    {
        $data = $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'service_id' => 'nullable|exists:services,id',
            'date' => 'required|date_format:Y-m-d',
            'time' => 'required|date_format:H:i',
            'patient_name' => 'required|string|min:3|max:100',
            'patient_phone' => ['required', 'regex:/^(\+?20|0)?1[0125][0-9]{8}$/'],
            'notes' => 'nullable|string|max:500',
        ], [
            'patient_phone.regex' => 'اكتب رقم موبايل مصري صحيح (مثال: 01012345678)',
            'time.required' => 'اختار ميعاد من المواعيد المتاحة',
            'date.required' => 'اختار يوم الحجز',
        ]);

        $doctor = Doctor::where('is_active', true)->findOrFail($data['doctor_id']);

        $appointment = DB::transaction(function () use ($data, $doctor, $slots) {
            if (! $slots->isAvailable($doctor, $data['date'], $data['time'])) {
                throw ValidationException::withMessages([
                    'time' => 'الميعاد ده اتحجز أو مش متاح، اختار ميعاد تاني.',
                ]);
            }

            $start = Carbon::createFromFormat('H:i', $data['time']);

            try {
                return Appointment::create([
                    'code' => Appointment::makeCode(),
                    'doctor_id' => $doctor->id,
                    'service_id' => $data['service_id'] ?? null,
                    'patient_name' => $data['patient_name'],
                    'patient_phone' => $this->normalizePhone($data['patient_phone']),
                    'notes' => $data['notes'] ?? null,
                    'date' => $data['date'],
                    'start_time' => $start->format('H:i:s'),
                    'end_time' => $start->copy()->addMinutes($doctor->slot_minutes)->format('H:i:s'),
                    'status' => Appointment::PENDING,
                    // الـ unique index هنا هو خط الدفاع الأخير ضد الحجز المزدوج
                    'slot_key' => Appointment::slotKey($doctor->id, $data['date'], $data['time']),
                ]);
            } catch (QueryException $e) {
                throw ValidationException::withMessages([
                    'time' => 'حد تاني حجز الميعاد ده من لحظات، اختار ميعاد تاني.',
                ]);
            }
        });

        return redirect()->route('booking.show', $appointment->code);
    }

    public function show(string $code)
    {
        $appointment = Appointment::with(['doctor', 'service'])->where('code', strtoupper($code))->firstOrFail();

        $text = "السلام عليكم، أنا {$appointment->patient_name}. حجزت ميعاد رقم {$appointment->code} "
            ."مع {$appointment->doctor->name} يوم {$appointment->date_label} الساعة {$appointment->time_label}. "
            .'عايز أأكد الحجز.';

        return view('confirmation', [
            'appointment' => $appointment,
            'whatsappUrl' => 'https://wa.me/'.config('clinic.whatsapp').'?text='.rawurlencode($text),
        ]);
    }

    /** 01012345678 / +201012345678 -> 01012345678 */
    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (str_starts_with($phone, '20')) {
            $phone = '0'.substr($phone, 2);
        }

        return str_starts_with($phone, '0') ? $phone : '0'.$phone;
    }
}
