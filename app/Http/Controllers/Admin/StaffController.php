<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * إدارة موظفي العيادة (مدير العيادة أو صاحبها - middleware role:owner,admin).
 * صاحب العيادة يقدر يضيف مدير/استقبال/دكتور، المدير يضيف استقبال/دكتور بس.
 * المدير ميقدرش يعدّل أو يوقف أو يمسح حساب صاحب العيادة أو مدير تاني.
 * حسابات المرضى لا تظهر هنا ولا في أي مكان في اللوحة.
 */
class StaffController extends Controller
{
    public const USERNAME_REGEX = '/^[a-zA-Z0-9_.-]{3,30}$/';

    private function staffQuery()
    {
        return User::whereIn('role', [User::OWNER, User::ADMIN, User::SECRETARY, User::DOCTOR]);
    }

    /** الأدوار اللي يقدر المستخدم الحالي ينشئها أو يحوّل لها */
    private function allowedRoles(User $actor): array
    {
        return $actor->isOwner()
            ? [User::ADMIN, User::SECRETARY, User::DOCTOR]
            : [User::SECRETARY, User::DOCTOR];
    }

    /** هل يقدر الـ actor يعدّل/يوقف/يمسح الحساب ده؟ */
    private function canManage(User $actor, User $target): bool
    {
        if ($actor->isOwner()) {
            return true;
        }

        // المدير يدير الاستقبال والدكاترة بس
        return in_array($target->role, [User::SECRETARY, User::DOCTOR], true);
    }

    /** دكاترة متاحين للربط: ملهمش حساب، أو مربوطين بالحساب ده بالفعل */
    private function linkableDoctors(?User $member = null)
    {
        return Doctor::whereNull('user_id')
            ->when($member?->id, fn ($q) => $q->orWhere('user_id', $member->id))
            ->orderBy('name')->get(['id', 'name', 'user_id']);
    }

    public function index(Request $request)
    {
        $query = $this->staffQuery()->with('doctorProfile:id,user_id,name')->latest();

        if ($request->filled('q')) {
            $q = $request->query('q');
            $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('username', 'like', "%{$q}%"));
        }

        return view('admin.staff.index', [
            'members' => $query->paginate(15)->withQueryString(),
            'total' => $this->staffQuery()->count(),
            'me' => $request->user(),
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.staff.form', [
            'member' => new User,
            'roles' => $this->allowedRoles($request->user()),
            'labels' => User::ROLE_LABELS,
            'doctors' => $this->linkableDoctors(),
        ]);
    }

    /** إضافة موظف جديد باسم مستخدم + كلمة سر + دور */
    public function store(Request $request)
    {
        $allowed = $this->allowedRoles($request->user());
        $data = $request->validate([
            'name' => 'required|string|min:3|max:100',
            'username' => ['required', 'regex:'.self::USERNAME_REGEX, Rule::unique('users', 'username')],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'role' => ['required', Rule::in($allowed)],
            'doctor_id' => ['nullable', 'integer', Rule::exists('doctors', 'id')->whereNull('user_id')],
        ], [
            'username.regex' => 'اسم المستخدم حروف إنجليزية أو أرقام من 3 لـ 30 (بدون مسافات)',
            'username.unique' => 'اسم المستخدم ده مستخدم قبل كده.',
            'password.confirmed' => 'كلمتين السر مش متطابقين',
            'role.in' => 'الدور ده مش مسموح ليك تنشئه.',
        ]);

        if ($data['role'] !== User::DOCTOR) {
            $data['doctor_id'] = null;
        }
        if ($data['role'] === User::DOCTOR && empty($data['doctor_id'])) {
            return back()->withInput()->withErrors(['doctor_id' => 'اختار ملف الدكتور اللي هيترابط بالحساب ده.']);
        }

        $created = DB::transaction(function () use ($data) {
            $user = User::createWithRole([
                'name' => $data['name'],
                'username' => strtolower($data['username']),
                'password' => $data['password'],
            ], $data['role']);
            if (! empty($data['doctor_id'])) {
                Doctor::whereKey($data['doctor_id'])->whereNull('user_id')->update(['user_id' => $user->id]);
            }

            return $user;
        });
        Audit::log('staff.created', $created);

        return redirect()->route('admin.staff.index')->with('ok', 'تمت إضافة الموظف');
    }

    public function edit(Request $request, User $staff)
    {
        abort_unless($staff->isStaff(), 404);
        abort_unless($this->canManage($request->user(), $staff), 403);

        return view('admin.staff.form', [
            'member' => $staff,
            'roles' => $staff->isOwner() ? [] : $this->allowedRoles($request->user()),
            'labels' => User::ROLE_LABELS,
            'doctors' => $this->linkableDoctors($staff),
        ]);
    }

    public function update(Request $request, User $staff)
    {
        abort_unless($staff->isStaff(), 404);
        abort_unless($this->canManage($request->user(), $staff), 403);

        // حساب صاحب العيادة: اسمه واسم مستخدمه وكلمة سره بس، دوره ثابت
        $roleRules = $staff->isOwner()
            ? []
            : ['role' => ['required', Rule::in($this->allowedRoles($request->user()))]];

        $data = $request->validate(array_merge([
            'name' => 'required|string|min:3|max:100',
            'username' => ['required', 'regex:'.self::USERNAME_REGEX, Rule::unique('users', 'username')->ignore($staff->id)],
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
            'doctor_id' => ['nullable', 'integer', Rule::exists('doctors', 'id')],
        ], $roleRules), [
            'username.regex' => 'اسم المستخدم حروف إنجليزية أو أرقام من 3 لـ 30 (بدون مسافات)',
            'username.unique' => 'اسم المستخدم ده مستخدم قبل كده.',
            'password.confirmed' => 'كلمتين السر مش متطابقين',
            'role.in' => 'الدور ده مش مسموح ليك.',
        ]);

        DB::transaction(function () use ($staff, $data, $request) {
            $staff->name = $data['name'];
            $staff->username = strtolower($data['username']);
            if (! empty($data['password'])) {
                $staff->password = $data['password'];
                // تغيير كلمة السر بيبطّل الجلسات المفتوحة للحساب ده
                $staff->remember_token = null;
            }
            if (! $staff->isOwner() && isset($data['role'])) {
                $staff->role = $data['role'];
            }
            $staff->save();

            // ربط حساب الدكتور بملف دكتور (أو فك الربط)
            if ($staff->role === User::DOCTOR) {
                $newId = $data['doctor_id'] ?? null;
                Doctor::where('user_id', $staff->id)->when($newId, fn ($q) => $q->where('id', '!=', $newId))->update(['user_id' => null]);
                if ($newId) {
                    $taken = Doctor::whereKey($newId)->whereNotNull('user_id')->where('user_id', '!=', $staff->id)->exists();
                    abort_if($taken, 422, 'ملف الدكتور ده مربوط بحساب تاني.');
                    Doctor::whereKey($newId)->update(['user_id' => $staff->id]);
                }
            } else {
                Doctor::where('user_id', $staff->id)->update(['user_id' => null]);
            }
            if (! empty($data['password'])) {
                DB::table('sessions')->where('user_id', $staff->id)->delete();
            }
        });
        Audit::log('staff.updated', $staff);

        return redirect()->route('admin.staff.index')->with('ok', 'تم حفظ التعديلات');
    }

    /** إيقاف / تفعيل حساب موظف */
    public function toggle(Request $request, User $staff)
    {
        abort_unless($staff->isStaff(), 404);
        abort_unless($this->canManage($request->user(), $staff), 403);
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

    /** تصفير التحقق بخطوتين لموظف تاني (لو ضاع منه الموبايل مثلاً) */
    public function resetTwoFactor(Request $request, User $staff)
    {
        abort_unless($staff->isStaff(), 404);
        abort_unless($this->canManage($request->user(), $staff), 403);
        if ($staff->is($request->user())) {
            return back()->with('info', 'تقدر توقف التحقق بخطوتين لنفسك من صفحة الأمان بكلمة سرك.');
        }

        $staff->forceFill([
            'two_factor_secret' => null, 'two_factor_recovery' => null,
            'two_factor_confirmed_at' => null, 'two_factor_last_step' => null,
        ])->save();
        Audit::log('staff.2fa_reset', $staff);

        return back()->with('ok', 'تم تصفير التحقق بخطوتين للحساب ده');
    }

    public function destroy(Request $request, User $staff)
    {
        abort_unless($staff->isStaff(), 404);
        abort_unless($this->canManage($request->user(), $staff), 403);
        if ($staff->is($request->user()) || $staff->isOwner()) {
            return back()->with('info', 'مينفعش تحذف الحساب ده.');
        }
        DB::transaction(function () use ($staff) {
            Doctor::where('user_id', $staff->id)->update(['user_id' => null]);
            Audit::log('staff.deleted', $staff);
            $staff->delete();
        });

        return redirect()->route('admin.staff.index')->with('ok', 'تم حذف الحساب');
    }
}
