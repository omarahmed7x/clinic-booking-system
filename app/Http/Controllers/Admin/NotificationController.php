<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** إشعارات الموظف الداخلية (جرس الإشعارات). */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.notifications', [
            'items' => $request->user()->notifications()->latest()->paginate(20),
        ]);
    }

    /** فتح إشعار: يتعلّم كمقروء ويودّي على الحجز لو مرتبط بحجز */
    public function open(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->where('id', $id)->firstOrFail();
        $notification->markAsRead();
        $appointmentId = $notification->data['appointment_id'] ?? null;
        if ($appointmentId) {
            return redirect()->route('admin.appointments.show', $appointmentId);
        }

        return back();
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('ok', 'كل الإشعارات اتعلّمت كمقروءة.');
    }
}
