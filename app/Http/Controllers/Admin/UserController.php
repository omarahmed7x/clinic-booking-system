<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

/** الحسابات: صاحب العيادة بس (middleware owner). السكرتير مبيشوفهاش خالص. */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab') === 'staff' ? 'staff' : 'patients';
        $query = User::query()->withCount('appointments')->latest();

        $tab === 'staff'
            ? $query->whereIn('role', [User::OWNER, User::SECRETARY])
            : $query->where('role', User::PATIENT);

        if ($request->filled('q')) {
            $q = $request->query('q');
            $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%"));
        }

        return view('admin.users.index', [
            'users' => $query->paginate(15)->withQueryString(),
            'tab' => $tab,
            'counts' => [
                'patients' => User::where('role', User::PATIENT)->count(),
                'staff' => User::whereIn('role', [User::OWNER, User::SECRETARY])->count(),
            ],
        ]);
    }

    public function show(User $user)
    {
        return view('admin.users.show', [
            'user' => $user,
            'appointments' => $user->appointments()->with(['doctor', 'service'])->orderByDesc('date')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.users.create');
    }

    /** إضافة سكرتير جديد */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|min:3|max:100',
            'email' => 'required|email:rfc|max:150|unique:users,email',
            'phone' => ['nullable', 'regex:'.RegisterController::PHONE_REGEX],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'email.unique' => 'الإيميل ده مستخدم قبل كده.',
            'phone.regex' => 'اكتب رقم موبايل مصري صحيح',
            'password.confirmed' => 'كلمتين السر مش متطابقين',
        ]);

        User::createWithRole([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'phone' => ! empty($data['phone']) ? RegisterController::normalizePhone($data['phone']) : null,
            'password' => $data['password'],
        ], User::SECRETARY);

        return redirect()->route('admin.users.index', ['tab' => 'staff'])->with('ok', 'تمت إضافة السكرتير');
    }

    /** إيقاف / تفعيل الحساب */
    public function toggle(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('info', 'مينفعش توقف حسابك انت.');
        }
        $user->forceFill(['is_active' => ! $user->is_active])->save();
        if (! $user->is_active) {
            // يطلّع الحساب من أي جلسة مفتوحة
            $user->forceFill(['remember_token' => null])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        return back()->with('ok', $user->is_active ? 'تم تفعيل الحساب' : 'تم إيقاف الحساب');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user()) || $user->isOwner()) {
            return back()->with('info', 'مينفعش تحذف حساب صاحب العيادة.');
        }
        $tab = $user->isPatient() ? 'patients' : 'staff';
        $user->delete(); // حجوزاته بتفضل في السجل بدون ربط بالحساب

        return redirect()->route('admin.users.index', ['tab' => $tab])->with('ok', 'تم حذف الحساب');
    }
}
