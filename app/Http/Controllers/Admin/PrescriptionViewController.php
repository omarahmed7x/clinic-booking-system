<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Prescription;
use App\Support\Audit;
use App\Support\Media;
use App\Support\Prescriptions;
use Illuminate\Http\Request;

/**
 * v49: showing the prescription to staff in exactly the same layout as the patient's public page
 * (partials.prescription-card), the one track your treatment and the patient account use, so there are not two versions that drift apart.
 *
 * Permission: the owner always, the doctor on their own appointment, and reception or management only when the owner has turned on
 * receptionist_can_view_prescriptions (off by default). The check is here on the server;
 * hiding the element from the menu on its own is not security.
 */
class PrescriptionViewController extends Controller
{
    public function show(Request $request, Appointment $appointment)
    {
        $user = $request->user();

        abort_unless($user && $user->isStaff(), 403);   // Patients and guests have their own pages
        abort_unless(Prescriptions::canRead(), 403);    // The module is switched off, so there is nothing to show
        abort_unless(Appointment::visibleTo($user)->whereKey($appointment->id)->exists(), 404);
        abort_unless(Prescriptions::canSeeContent($user), 403); // Reception without the setting gets a 403

        $a = $appointment->load(['doctor', 'service']);

        if ($user->isDoctor()) { // Another doctor gets a 404, not a 403 (so the existence of the appointment is not revealed)
            abort_unless($a->doctor && $a->doctor->user_id === $user->id, 404);
        }

        $p = Prescription::publishedFor($a->id)?->load('items');

        if ($p) {
            $who = $user->isOwner() ? 'owner' : ($user->isDoctor() ? 'doctor' : 'reception');
            Audit::log('prescription.viewed', $a, null, $a->code.' ('.$who.')');
        }

        return view('admin.prescription-view', [
            'a' => $a,
            'p' => $p,
            'attachmentUrl' => $p?->hasAttachment() ? route('admin.appointments.prescription.attachment', $a) : null,
            'attachmentDims' => Media::dims($p?->attachment_path),
            'canDeliver' => ! $user->isDoctor() && Prescriptions::canDeliver($user),
            'pngPatient' => $a->patient_name,
        ]);
    }
}
