<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Prescription;
use App\Models\Setting;
use App\Support\Audit;
use Illuminate\Http\Request;

/**
 * الروشتة: الدكتور بس اللي يكتب ويعدّل وينشر، وعلى حجوزاته هو بس.
 * المالك يشوف (عرض بس) لو الإعداد owner_can_view_prescriptions متفعل — الافتراضي مقفول.
 */
class PrescriptionController extends Controller
{
    /** فحص مشترك: يرجع [الحجز, مسموح-كتابة؟] أو يرمي 403/404 */
    private function resolve(Request $request, int $appointmentId): array
    {
        $user = $request->user();
        $appointment = Appointment::with(['doctor', 'service'])->findOrFail($appointmentId);

        if ($user->isDoctor()) {
            // دكتور الحجز نفسه بس — حجز دكتور تاني 404
            abort_unless($appointment->doctor->user_id === $user->id, 404);
            // الكتابة مسموحة بس لما الحجز مؤكد أو تم الكشف
            abort_unless(in_array($appointment->status, [Appointment::CONFIRMED, Appointment::COMPLETED], true), 403);

            return [$appointment, true];
        }

        // المالك عرض فقط وبإعداد متفعل — غير كده (سكرتير/مدير) ممنوع نهائيًا
        abort_unless($user->isOwner() && Setting::get('owner_can_view_prescriptions', '0') === '1', 403);

        return [$appointment, false];
    }

    public function edit(Request $request, Appointment $appointment)
    {
        [$appointment, $canWrite] = $this->resolve($request, $appointment->id);
        $prescription = Prescription::latestFor($appointment->id)?->load('items');
        if ($canWrite) {
            Audit::log('prescription.viewed', $appointment, null, $appointment->code.' (doctor)');
        } else {
            Audit::log('prescription.viewed', $appointment, null, $appointment->code.' (owner read-only)');
        }

        return view('admin.prescription', [
            'a' => $appointment,
            'p' => $prescription,
            'canWrite' => $canWrite,
        ]);
    }

    public function store(Request $request, Appointment $appointment)
    {
        [$appointment, $canWrite] = $this->resolve($request, $appointment->id);
        abort_unless($canWrite, 403);

        $data = $request->validate([
            'diagnosis' => 'nullable|string|max:1000',
            'instructions' => 'nullable|string|max:2000',
            'follow_up_date' => 'nullable|date_format:Y-m-d|after_or_equal:today',
            'items' => 'nullable|array|max:30',
            'items.*.drug_name' => 'required_with:items|string|max:150',
            'items.*.dose' => 'nullable|string|max:100',
            'items.*.frequency' => 'nullable|string|max:100',
            'items.*.duration' => 'nullable|string|max:100',
            'items.*.instructions' => 'nullable|string|max:200',
            'action' => 'required|in:draft,publish',
        ], [
            'items.*.drug_name.required_with' => 'اسم الدواء مطلوب في كل سطر.',
        ]);

        $current = Prescription::latestFor($appointment->id);
        $p = $current ? $current->editableDraft() : new Prescription(['version' => 1]);
        $p->fill([
            'appointment_id' => $appointment->id,
            'doctor_id' => $appointment->doctor_id,
            'diagnosis' => $data['diagnosis'] ?? null,
            'instructions' => $data['instructions'] ?? null,
            'follow_up_date' => $data['follow_up_date'] ?? null,
        ]);
        if ($data['action'] === 'publish') {
            $p->status = 'published';
            $p->published_at = now();
        }
        $p->save();

        // إعادة بناء الأدوية (المسودة بس اللي بتتعدل، والمنشور بيتنسخ كنسخة جديدة فوق)
        $p->items()->delete();
        foreach (($data['items'] ?? []) as $i => $item) {
            if (! filled($item['drug_name'] ?? null)) {
                continue;
            }
            $p->items()->create([...$item, 'sort_order' => $i]);
        }

        Audit::log($data['action'] === 'publish' ? 'prescription.published' : 'prescription.saved', $appointment, null, $appointment->code.' v'.$p->version);

        return redirect()->route('admin.appointments.prescription', $appointment)
            ->with('ok', $data['action'] === 'publish' ? 'اتنشرت الروشتة — المريض يقدر يشوفها دلوقتي.' : 'اتحفظت المسودة.');
    }
}
