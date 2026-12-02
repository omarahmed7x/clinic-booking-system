<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Support\Audit;
use App\Support\WhatsApp;
use Illuminate\Http\Request;

/**
 * تذكيرات اليوم: شاشة للسكرتارية فيها الحجوزات المؤكدة النهارده وبكرة.
 * لكل حجز زرار واتساب (رابط wa.me برسالة جاهزة، المراسلة يدوية) وزرار «اتبعت يدويًا» يعلّم الحجز.
 */
class ReminderController extends Controller
{
    public function index(Request $request)
    {
        $rows = Appointment::with('doctor:id,name,color')
            ->visibleTo($request->user())
            ->where('status', Appointment::CONFIRMED)
            ->whereDate('date', '>=', today())
            ->whereDate('date', '<=', today()->addDay())
            ->orderBy('date')->orderBy('start_time')
            ->get()
            ->map(function (Appointment $a) {
                $a->setAttribute('wa_url', WhatsApp::chatUrl($a, WhatsApp::reminderMessage($a)));

                return $a;
            });

        return view('admin.reminders', [
            'pending' => $rows->whereNull('reminder_sent_at')->values(),
            'done' => $rows->whereNotNull('reminder_sent_at')->values(),
        ]);
    }

    /** السكرتير بعت التذكير بنفسه (واتساب/اتصال): علّم الحجز عشان ميظهرش تاني ومتتكررش */
    public function markSent(Request $request, Appointment $appointment)
    {
        abort_unless(Appointment::visibleTo($request->user())->whereKey($appointment->id)->exists(), 404);
        abort_unless($appointment->status === Appointment::CONFIRMED, 422);

        if (! $appointment->reminder_sent_at) {
            $appointment->forceFill(['reminder_sent_at' => now()])->save();
            Audit::log('reminder.manual', $appointment, null, $appointment->code);
        }

        return back()->with('ok', 'اتسجّل إن التذكير اتبعت.');
    }
}
