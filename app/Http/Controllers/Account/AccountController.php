<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Prescription;
use App\Models\Setting;
use App\Support\Audit;
use App\Support\Media;
use App\Support\PrescriptionAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** Patient pages: my appointments, my notifications, my details. */
class AccountController extends Controller
{
    public function index(Request $request)
    {
        $all = $request->user()->appointments()->with(['doctor', 'service'])
            ->orderByDesc('date')->orderByDesc('start_time')->get();

        [$upcoming, $past] = $all->partition(fn ($a) => in_array($a->status, [Appointment::PENDING, Appointment::CONFIRMED], true) && $a->isUpcoming());

        return view('account.index', [
            'upcoming' => $upcoming->sortBy(fn ($a) => $a->date->toDateString().$a->start_time)->values(),
            'past' => $past->take(5)->values(),
            'total' => $all->count(),
        ]);
    }

    /** Examination history: every appointment of the patient (upcoming, past and cancelled) with a filter */
    public function history(Request $request)
    {
        $filter = $request->query('filter', 'all');
        $query = $request->user()->appointments()->with(['doctor', 'service'])
            ->orderByDesc('date')->orderByDesc('start_time');

        match ($filter) {
            'upcoming' => $query->whereIn('status', [Appointment::PENDING, Appointment::CONFIRMED])->whereDate('date', '>=', now()->toDateString()),
            'completed' => $query->where('status', Appointment::COMPLETED),
            'cancelled' => $query->where('status', Appointment::CANCELLED),
            default => $filter = 'all',
        };

        $mine = $request->user()->appointments();

        return view('account.history', [
            'items' => $query->paginate(10)->withQueryString(),
            'filter' => $filter,
            'summary' => [
                'all' => (clone $mine)->count(),
                'completed' => (clone $mine)->where('status', Appointment::COMPLETED)->count(),
                'cancelled' => (clone $mine)->where('status', Appointment::CANCELLED)->count(),
            ],
        ]);
    }

    /** A published prescription for the patient's own appointment (from their account) */
    public function prescription(Request $request, Appointment $appointment)
    {
        abort_unless($appointment->user_id === $request->user()->id, 404);
        $p = Prescription::publishedFor($appointment->id)?->load('items');
        abort_unless((bool) $p, 404);
        Audit::log('prescription.viewed', $appointment, null, $appointment->code.' (patient account)');

        $attachmentUrl = $p->hasAttachment()
            ? route('account.prescription.attachment', $appointment)
            : null;

        return view('account.prescription', ['a' => $appointment->load(['doctor', 'service']), 'p' => $p, 'attachmentUrl' => $attachmentUrl, 'attachmentDims' => Media::dims($p->attachment_path)]);
    }

    /** The published prescription image for the patient's own appointment */
    public function prescriptionAttachment(Request $request, Appointment $appointment)
    {
        abort_unless($appointment->user_id === $request->user()->id, 404);
        $p = Prescription::publishedFor($appointment->id);
        $file = $p ? PrescriptionAttachment::fetch($p) : null;
        abort_unless((bool) $file, 404);

        return response($file[0], 200, [
            'Content-Type' => $file[1],
            'Content-Disposition' => 'inline; filename="prescription.jpg"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function cancel(Request $request, Appointment $appointment)
    {
        // The patient cancels their own appointments only (404 for anyone else's appointment)
        abort_unless($appointment->user_id === $request->user()->id, 404);

        if (! in_array($appointment->status, [Appointment::PENDING, Appointment::CONFIRMED], true) || ! $appointment->isUpcoming()) {
            return back()->with('info', 'الحجز ده مينفعش يتلغى.');
        }

        $hours = (int) Setting::get('cancel_hours_before', '2');
        if ($hours > 0 && $appointment->startsAt()->lt(now()->addHours($hours))) {
            return back()->with('info', "الإلغاء متاح قبل الميعاد بـ {$hours} ساعة على الأقل. كلم العيادة لو محتاج مساعدة.");
        }

        $appointment->transitionTo(Appointment::CANCELLED, 'patient', $request->user()->id, 'patient');

        return back()->with('ok', 'تم إلغاء الحجز.');
    }

    /** The reschedule form for the patient (the same form as staff, but scoped to the patient) */
    public function rescheduleForm(Request $request, Appointment $appointment)
    {
        abort_unless($appointment->user_id === $request->user()->id, 404);
        if ($msg = $this->rescheduleBlockReason($appointment)) {
            return redirect()->route('account.index')->with('info', $msg);
        }

        return view('reschedule', [
            'a' => $appointment->load('doctor'), 'action' => route('account.reschedule.update', $appointment),
            'back' => route('account.index'), 'layout' => 'layouts.account',
        ]);
    }

    /** Performs the reschedule: the appointment goes back to under review until the clinic confirms it */
    public function rescheduleUpdate(Request $request, Appointment $appointment)
    {
        abort_unless($appointment->user_id === $request->user()->id, 404);
        if ($msg = $this->rescheduleBlockReason($appointment)) {
            return redirect()->route('account.index')->with('info', $msg);
        }

        $d = $request->validate(['date' => 'required|date_format:Y-m-d', 'time' => 'required|date_format:H:i']);
        $r = $appointment->reschedule($d['date'], $d['time'], 'patient', $request->user()->id);
        if ($r !== true) {
            return back()->withErrors(['time' => $r]);
        }

        return redirect()->route('account.index')->with('ok', 'تم تغيير الميعاد. حجزك رجع «تحت المراجعة» وهتوصلك رسالة تأكيد.');
    }

    private function rescheduleBlockReason(Appointment $appointment): ?string
    {
        if (! in_array($appointment->status, [Appointment::PENDING, Appointment::CONFIRMED], true) || ! $appointment->isUpcoming()) {
            return 'الحجز ده مينفعش يتغيّر ميعاده.';
        }
        $hours = (int) Setting::get('reschedule_hours_before', '12');
        if ($hours > 0 && $appointment->startsAt()->lt(now()->addHours($hours))) {
            return "تغيير الميعاد متاح قبل الموعد بـ {$hours} ساعة على الأقل. كلم العيادة لو محتاج مساعدة.";
        }

        return null;
    }

    public function notifications(Request $request)
    {
        $user = $request->user();
        $items = $user->notifications()->paginate(15);
        $unreadIds = $user->unreadNotifications()->pluck('id');
        // Show the new ones as unread, then mark everything read
        $view = view('account.notifications', ['items' => $items, 'unreadIds' => $unreadIds]);
        $user->unreadNotifications->markAsRead();

        return $view;
    }

    public function profile()
    {
        return view('account.profile');
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|min:3|max:100',
            'phone' => ['required', 'regex:'.RegisterController::PHONE_REGEX],
        ], ['phone.regex' => 'اكتب رقم موبايل مصري صحيح (مثال: 01012345678)']);

        $request->user()->update([
            'name' => $data['name'],
            'phone' => RegisterController::normalizePhone($data['phone']),
        ]);

        return back()->with('ok', 'تم حفظ بياناتك.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'current_password.required' => 'اكتب كلمة السر الحالية',
            'password.confirmed' => 'كلمتين السر مش متطابقين',
        ]);

        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'كلمة السر الحالية غلط']);
        }

        $user->update(['password' => $data['password']]);
        Auth::logoutOtherDevices($data['password']);

        return back()->with('ok', 'تم تغيير كلمة السر.');
    }
}
