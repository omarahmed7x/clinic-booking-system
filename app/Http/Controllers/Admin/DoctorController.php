<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\WorkingHour;
use Illuminate\Http\Request;

class DoctorController extends Controller
{
    public function index()
    {
        return view('admin.doctors.index', ['doctors' => Doctor::withCount('appointments')->get()]);
    }

    public function create()
    {
        return view('admin.doctors.form', ['doctor' => new Doctor(['slot_minutes' => 30, 'color' => '#0d9488', 'is_active' => true]), 'hours' => $this->defaultHours()]);
    }

    public function store(Request $request)
    {
        $doctor = Doctor::create($this->validated($request));
        \App\Support\Audit::log('doctor.created', $doctor);
        $this->saveHours($doctor, $request);

        return redirect()->route('admin.doctors.index')->with('ok', 'تمت إضافة الدكتور');
    }

    public function edit(Doctor $doctor)
    {
        $hours = $this->defaultHours();
        foreach ($doctor->workingHours as $h) {
            $hours[$h->weekday] = [
                'start_time' => $h->start_time ? substr($h->start_time, 0, 5) : '',
                'end_time' => $h->end_time ? substr($h->end_time, 0, 5) : '',
                'is_off' => $h->is_off,
            ];
        }

        return view('admin.doctors.form', compact('doctor', 'hours'));
    }

    public function update(Request $request, Doctor $doctor)
    {
        $doctor->update($this->validated($request));
        \App\Support\Audit::log('doctor.updated', $doctor);
        $this->saveHours($doctor, $request);

        return redirect()->route('admin.doctors.index')->with('ok', 'تم حفظ التعديلات');
    }

    public function destroy(Doctor $doctor)
    {
        \App\Support\Audit::log('doctor.deleted', $doctor);
        $doctor->delete();

        return back()->with('ok', 'تم حذف الدكتور');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'specialty_id' => 'required|exists:specialties,id',
            'max_per_day' => 'nullable|integer|min:1|max:200',
            'bio' => 'nullable|string|max:1000',
            'fee' => 'required|integer|min:0',
            'slot_minutes' => 'required|integer|min:10|max:120',
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'hours.*.start_time' => 'nullable|date_format:H:i',
            'hours.*.end_time' => 'nullable|date_format:H:i',
        ]);
        unset($data['hours']);
        $data['specialty'] = \App\Models\Specialty::findOrFail($data['specialty_id'])->name; // نسخة نصية للعرض
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function saveHours(Doctor $doctor, Request $request): void
    {
        foreach (array_keys(WorkingHour::DAYS) as $day) {
            $row = $request->input("hours.$day", []);
            $off = ! empty($row['is_off']) || empty($row['start_time']) || empty($row['end_time'])
                || $row['end_time'] <= $row['start_time'];

            WorkingHour::updateOrCreate(
                ['doctor_id' => $doctor->id, 'weekday' => $day],
                [
                    'start_time' => $off ? null : $row['start_time'],
                    'end_time' => $off ? null : $row['end_time'],
                    'is_off' => $off,
                ]
            );
        }
    }

    private function defaultHours(): array
    {
        $h = [];
        foreach (array_keys(WorkingHour::DAYS) as $day) {
            $off = $day === 5; // الجمعة إجازة
            $h[$day] = ['start_time' => $off ? '' : '10:00', 'end_time' => $off ? '' : '18:00', 'is_off' => $off];
        }

        return $h;
    }
}
