<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * إدارة موظفي العيادة: صاحب العيادة بس (middleware owner).
 * بيضيف سكرتير باسم مستخدم + كلمة سر، يعدّل بياناتهم، يوقف/يفعّل حساب.
 * حسابات المرضى لا تظهر هنا ولا في أي مكان في اللوحة.
 */
class StaffController extends Controller
{
    public const USERNAME_REGEX = '/^[a-zA-Z0-9_.-]{3,30}$/';

    private function staffQuery()
    {
        return User::whereIn('role', [User::OWNER, User::SECRETARY]);
    }

    public function index(Request $request)
    {
        $query = $this->staffQuery()->latest();

        if ($request->filled('q')) {
            $q = $request->query('q');
            $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('username', 'like', "%{$q}%"));
        }

        return view('admin.staff.index', [
            'members' => $query->paginate(15)->withQueryString(),
            'total' => $this->staffQuery()->count(),
        ]);
    }

    public function create()
    {
        return view('admin.staff.form', ['member' => new User]);
    }

    /** إضافة سكرتير جديد باسم مستخدم + كلمة سر */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|min:3|max:100',
            'username' => ['required', 'regex:'.self::USERNAME_REGEX, Rule::unique('users', 'username')],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'username.regex' => 'اسم المستخدم حروف إنجليزية أو أرقام من 3 لـ 30 (بدون مسافات)',
            'username.unique' => 'اسم المستخدم ده مستخدم قبل كده.',
            'password.confirmed' => 'كلمتين السر مش متطابقين',
        ]);

        $created = User::createWithRole([
            'name' => $data['name'],
            'username' => strtolower($data['username']),
            'password' => $data['password'],
        ], User::SECRETARY);
        Audit::log('staff.created', $created);

        return redirect()->route('admin.staff.index')->with('ok', 'تمت إضافة الموظف');
    }

    public function edit(User $staff)
    {
        abort_unless($staff->isStaff(), 404);

        return view('admin.staff.form', ['member' => $staff]);
    }

    public function update(Request $request, User $staff)
    {
        abort_unless($staff->isStaff(), 404);

        // صاحب العيادة مبيتحولش لسكرتير ولا حد غيره يعدّل دوره
        $data = $request->validate([
            'name' => 'required|string|min:3|max:100',
            'username' => ['required', 'regex:'.self::USERNAME_REGEX, Rule::unique('users', 'username')->ignore($staff->id)],
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'username.regex' => 'اسم المستخدم حروف إنجليزية أو أرقام من 3 لـ 30 (بدون مسافات)',
            'username.unique' => 'اسم المستخدم ده مستخدم قبل كده.',
            'password.confirmed' => 'كلمتين السر مش متطابقين',
        ]);

        $staff->name = $data['name'];
        $staff->username = strtolower($data['username']);
        if (! empty($data['password'])) {
            $staff->password = $data['password'];
        }
        $staff->save();
        Audit::log('staff.updated', $staff);

        return redirect()->route('admin.staff.index')->with('ok', 'تم حفظ التعديلات');
    }

    /** إيقاف / تفعيل حساب موظف */
    public function toggle(Request $request, User $staff)
    {
        abort_unless($staff->isStaff(), 404);
        if ($staff->is($request->user())) {
            return back()->with('info', 'مينفعش توقف حسابك انت.');
        }
        if ($staff->isOwner()) {
            return back()->with('info', 'مينفعش إيقاف حساب صاحب العيادة.');
        }

        $staff->forceFill(['is_active' => ! $staff->is_active])->save();
        Audit::log('staff.toggled', $staff);
        if (! $staff->is_active) {
            // يطلّع الحساب من أي جلسة مفتوحة
            $staff->forceFill(['remember_token' => null])->save();
            DB::table('sessions')->where('user_id', $staff->id)->delete();
        }

        return back()->with('ok', $staff->is_active ? 'تم تفعيل الحساب' : 'تم إيقاف الحساب');
    }

    public function destroy(Request $request, User $staff)
    {
        abort_unless($staff->isStaff(), 404);
        if ($staff->is($request->user()) || $staff->isOwner()) {
            return back()->with('info', 'مينفعش تحذف الحساب ده.');
        }
        Audit::log('staff.deleted', $staff);
        $staff->delete();

        return redirect()->route('admin.staff.index')->with('ok', 'تم حذف الحساب');
    }
}
