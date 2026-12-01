<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** صفحات المريض: حجوزاتي، إشعاراتي، بياناتي. */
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

    /** سجل الكشوفات: كل حجوزات المريض (جاية وسابقة وملغية) مع فلتر */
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

    public function cancel(Request $request, Appointment $appointment)
    {
        // المريض يلغي حجوزاته هو بس (404 لو حجز حد تاني)
        abort_unless($appointment->user_id === $request->user()->id, 404);

        if (! in_array($appointment->status, [Appointment::PENDING, Appointment::CONFIRMED], true) || ! $appointment->isUpcoming()) {
            return back()->with('info', 'الحجز ده مينفعش يتلغى.');
        }

        $appointment->update(['status' => Appointment::CANCELLED, 'slot_key' => null, 'cancelled_by' => 'patient']);

        return back()->with('ok', 'تم إلغاء الحجز.');
    }

    public function notifications(Request $request)
    {
        $user = $request->user();
        $items = $user->notifications()->paginate(15);
        $unreadIds = $user->unreadNotifications()->pluck('id');
        // نعرض الجديد متعلّم، وبعدين نعلّم الكل مقروء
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
