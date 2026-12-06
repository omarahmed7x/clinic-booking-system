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
 * v49: عرض الروشتة للطاقم بنفس شكل صفحة المريض العامة — نفس الـpartial بالظبط
 * (partials.prescription-card) اللي «تتبع علاجك» وحساب المريض بيستخدموه، فمفيش نسختين يفرقوا عن بعض.
 *
 * الصلاحية: المالك دايمًا، الدكتور على حجزه هو، والاستقبال/الإدارة بس لو المالك فعّل
 * receptionist_can_view_prescriptions (الافتراضي مقفول). الفحص هنا في السيرفر —
 * إخفاء العنصر من القائمة لوحده مش أمان.
 */
class PrescriptionViewController extends Controller
{
    public function show(Request $request, Appointment $appointment)
    {
        $user = $request->user();

        abort_unless($user && $user->isStaff(), 403);   // المريض/الزائر ليهم صفحاتهم
        abort_unless(Prescriptions::canRead(), 403);    // الوحدة متوقفة = مفيش عرض
        abort_unless(Appointment::visibleTo($user)->whereKey($appointment->id)->exists(), 404);
        abort_unless(Prescriptions::canSeeContent($user), 403); // الاستقبال من غير الإعداد = 403

        $a = $appointment->load(['doctor', 'service']);

        if ($user->isDoctor()) { // دكتور تاني = 404 مش 403 (مايكشفش وجود الحجز)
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
