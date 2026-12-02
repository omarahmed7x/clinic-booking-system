<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Prescription;
use App\Models\PrescriptionRequest;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\PrescriptionUpdatedForReception;
use App\Support\Audit;
use App\Support\PrescriptionAttachment;
use App\Support\Prescriptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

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
            // الروشتة للدكتور بعد «تم الكشف» بس (مش قبل: لا معلق ولا مؤكد)
            abort_unless($appointment->status === Appointment::COMPLETED, 403);

            return [$appointment, Prescriptions::canWrite($user)];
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
            'attachmentUrl' => $prescription?->hasAttachment()
                ? route('admin.appointments.prescription.attachment', $appointment)
                : null,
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

        // النشر محتاج محتوى: دواء واحد على الأقل أو صورة روشتة مرفوعة (الفحص قبل إنشاء مسودة جديدة)
        $current = Prescription::latestFor($appointment->id);
        $hasItems = collect($data['items'] ?? [])->contains(fn ($i) => filled($i['drug_name'] ?? null));
        if ($data['action'] === 'publish' && ! $hasItems && ! ($current?->hasAttachment() ?? false)) {
            return back()->withInput()->withErrors(['items' => 'ضيف دواء واحد على الأقل أو ارفع صورة الروشتة قبل النشر.']);
        }
        $wasPublished = $current?->isPublished() ?? false; // تعديل روشتة منشورة؟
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

        if ($data['action'] === 'publish') {
            PrescriptionRequest::where('appointment_id', $appointment->id)->where('status', 'pending')
                ->update(['status' => 'fulfilled', 'resolved_by' => $request->user()->id, 'resolved_at' => now()]);
        }

        // الدكتور عدّل روشتة منشورة: إشعار للاستقبال (من غير محتوى طبي) عشان يبلّغ المريض
        if ($data['action'] === 'publish' && $wasPublished) {
            try {
                Notification::send(User::where('role', User::SECRETARY)->where('is_active', true)->get(), new PrescriptionUpdatedForReception($appointment));
                Audit::log('prescription.updated_notice', $appointment, null, $appointment->code.' v'.$p->version);
            } catch (\Throwable $e) {
                Log::warning('Rx-updated notification failed: '.$e->getMessage());
            }
        }

        Audit::log($data['action'] === 'publish' ? 'prescription.published' : 'prescription.saved', $appointment, null, $appointment->code.' v'.$p->version);

        return redirect()->route('admin.appointments.prescription', $appointment)
            ->with('ok', $data['action'] === 'publish' ? 'اتنشرت الروشتة — المريض يقدر يشوفها دلوقتي.' : 'اتحفظت المسودة.')
            ->with('rx_published', $data['action'] === 'publish');
    }

    /** نسخة الروشتة اللي هيتعلّق عليها المرفق: آخر مسودة أو نسخة جديدة فوق المنشور */
    private function attachableDraft(Appointment $appointment): Prescription
    {
        $current = Prescription::latestFor($appointment->id);
        if ($current) {
            return $current->editableDraft();
        }
        $p = new Prescription(['version' => 1, 'status' => 'draft']);
        $p->fill(['appointment_id' => $appointment->id, 'doctor_id' => $appointment->doctor_id])->save();

        return $p;
    }

    /** رفع/استبدال صورة روشتة مكتوبة بخط اليد — دكتور الحجز بس */
    public function uploadAttachment(Request $request, Appointment $appointment)
    {
        [, $canWrite] = $this->resolve($request, $appointment->id);
        abort_unless($canWrite, 403);

        $data = $request->validate([
            'image' => 'required|image|mimes:'.PrescriptionAttachment::MIMES.'|max:'.PrescriptionAttachment::MAX_KB,
        ], [
            'image.required' => 'اختار صورة الروشتة الأول.',
            'image.image' => 'الملف لازم يكون صورة.',
            'image.mimes' => 'الصيغ المسموحة: JPG أو PNG أو WebP.',
            'image.max' => 'حجم الصورة أكبر من 5 ميجا.',
        ]);

        $p = $this->attachableDraft($appointment);
        $path = PrescriptionAttachment::store($p, $data['image']);
        $p->forceFill([
            'attachment_path' => $path,
            'attachment_mime' => $data['image']->getMimeType(),
            'attachment_name' => $data['image']->getClientOriginalName(),
        ])->save();

        Audit::log('prescription.attachment_uploaded', $appointment, null, $appointment->code.' v'.$p->version);

        return redirect()->route('admin.appointments.prescription', $appointment)
            ->with('ok', 'اترفعت صورة الروشتة. متنساش تنشرها للمريض لو عايزه يشوفها.');
    }

    /** مسح صورة الروشتة */
    public function deleteAttachment(Request $request, Appointment $appointment)
    {
        [, $canWrite] = $this->resolve($request, $appointment->id);
        abort_unless($canWrite, 403);

        $p = Prescription::latestFor($appointment->id);
        abort_unless($p?->hasAttachment(), 404);
        $draft = $p->editableDraft(); // لو منشورة: المسح بيحصل على نسخة جديدة والمنشورة بتحتفظ بصورتها
        PrescriptionAttachment::clear($draft);

        Audit::log('prescription.attachment_deleted', $appointment, null, $appointment->code.' v'.$draft->version);

        return redirect()->route('admin.appointments.prescription', $appointment)->with('ok', 'اتمسحت صورة الروشتة.');
    }

    /** عرض/تحميل الصورة للموظفين المسموح لهم (نفس فحص resolve) */
    public function attachment(Request $request, Appointment $appointment)
    {
        $this->resolve($request, $appointment->id);
        $p = Prescription::latestFor($appointment->id);
        $file = $p ? PrescriptionAttachment::fetch($p) : null;
        abort_unless((bool) $file, 404);

        return response($file[0], 200, [
            'Content-Type' => $file[1],
            'Content-Disposition' => 'inline; filename="prescription.jpg"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
