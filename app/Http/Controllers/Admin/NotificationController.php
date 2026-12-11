<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** The staff member's in-app notifications (the notification bell). */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.notifications', [
            'items' => $request->user()->notifications()->latest()->paginate(20),
        ]);
    }

    /** Opening a notification marks it read and goes to the appointment when it is linked to one */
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
