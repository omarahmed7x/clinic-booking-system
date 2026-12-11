<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Prescription;
use App\Models\PrescriptionRequest;
use App\Models\User;
use App\Notifications\PrescriptionUpdatedForReception;
use App\Support\Audit;
use App\Support\Media;
use App\Support\PrescriptionAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Prescriptions: only the doctor writes, edits and publishes, and only on their own appointments.
 * The owner can view (read only) when the owner_can_view_prescriptions setting is on. Off by default.
 */
class PrescriptionController extends Controller
{
    /** Shared check: returns [appointment, may-write?] or throws 403/404 */
    private function resolve(Request $request, int $appointmentId): array
    {
        $user = $request->user();
        $appointment = Appointment::with(['doctor', 'service'])->findOrFail($appointmentId);

        if ($user->isDoctor()) {
            // The appointment's own doctor only. Another doctor's appointment is a 404
            abort_unless($appointment->doctor->user_id === $user->id, 404);
        }

        // The rules are in PrescriptionPolicy: the doctor only after an examination is recorded, and the owner read-only with the setting on
        abort_unless(Gate::forUser($user)->allows('prescription.view', $appointment), 403);

        return [$appointment, Gate::forUser($user)->allows('prescription.write', $appointment)];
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
            'attachmentDims' => Media::dims($prescription?->attachment_path),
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

        // Publishing needs content: at least one medicine or an uploaded prescription image (checked before a new draft is created)
        $current = Prescription::latestFor($appointment->id);
        $hasItems = collect($data['items'] ?? [])->contains(fn ($i) => filled($i['drug_name'] ?? null));
        if ($data['action'] === 'publish' && ! $hasItems && ! ($current?->hasAttachment() ?? false)) {
            return back()->withInput()->withErrors(['items' => 'ضيف دواء واحد على الأقل أو ارفع صورة الروشتة قبل النشر.']);
        }
        $wasPublished = $current?->isPublished() ?? false; // Editing a published prescription?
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

        // Rebuild the medicines (only a draft is edited; a published one is copied into a new version on top)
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

        // The doctor edited a published prescription: notify reception (with no medical content) so they can tell the patient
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

    /** The prescription version the attachment will be attached to: the latest draft, or a new version on top of the published one */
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

    /** Upload or replace a handwritten prescription image. The appointment's own doctor only */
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

    /** Delete the prescription image */
    public function deleteAttachment(Request $request, Appointment $appointment)
    {
        [, $canWrite] = $this->resolve($request, $appointment->id);
        abort_unless($canWrite, 403);

        $p = Prescription::latestFor($appointment->id);
        abort_unless($p?->hasAttachment(), 404);
        $draft = $p->editableDraft(); // If it is published: the deletion happens on a new version, and the published one keeps its image
        PrescriptionAttachment::clear($draft);

        Audit::log('prescription.attachment_deleted', $appointment, null, $appointment->code.' v'.$draft->version);

        return redirect()->route('admin.appointments.prescription', $appointment)->with('ok', 'اتمسحت صورة الروشتة.');
    }

    /** View or download the image for staff who are allowed (the same resolve check) */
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
