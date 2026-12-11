<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Clinic staff management (clinic manager or owner; middleware role:owner,admin).
 * The owner can add a manager or reception, a manager adds reception only.
 * Doctor accounts are created from the doctors page (profile and account in one form), v5.
 * A manager cannot edit, disable or delete the owner's account or another manager's.
 * Patient accounts do not appear here or anywhere else in the panel.
 */
class StaffController extends Controller
{
    public const USERNAME_REGEX = '/^[a-zA-Z0-9_.-]{3,30}$/';

    private function staffQuery()
    {
        return User::whereIn('role', [User::OWNER, User::ADMIN, User::SECRETARY, User::DOCTOR]);
    }

    /** The roles the signed-in user can create or switch someone to */
    private function allowedRoles(User $actor): array
    {
        // A doctor is not added from here: their profile and account are created together from the doctors page
        return $actor->isOwner() ? [User::ADMIN, User::SECRETARY] : [User::SECRETARY];
    }

    /** Can the actor edit, disable or delete this account? */
    private function canManage(User $actor, User $target): bool
    {
        if ($actor->isOwner()) {
            return true;
        }

        // A manager manages reception and doctors only
        return in_array($target->role, [User::SECRETARY, User::DOCTOR], true);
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
        ]);
    }

    /** Adding a new staff member with a username, a password and a role */
    public function store(Request $request)
    {
        $allowed = $this->allowedRoles($request->user());
        $data = $request->validate([
            'name' => 'required|string|min:3|max:100',
            'username' => ['required', 'regex:'.self::USERNAME_REGEX, Rule::unique('users', 'username')],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
            'role' => ['required', Rule::in($allowed)],
        ], [
            'username.regex' => 'اسم المستخدم حروف إنجليزية أو أرقام من 3 لـ 30 (بدون مسافات)',
            'username.unique' => 'اسم المستخدم ده مستخدم قبل كده.',
            'password.confirmed' => 'كلمتين السر مش متطابقين',
            'role.in' => 'الدور ده مش مسموح ليك تنشئه.',
        ]);

        $created = User::createWithRole([
            'name' => $data['name'],
            'username' => strtolower($data['username']),
            'password' => $data['password'],
        ], $data['role']);
        Audit::log('staff.created', $created);

        return redirect()->route('admin.staff.index')->with('ok', 'تمت إضافة الموظف');
    }

    public function edit(Request $request, User $staff)
    {
        abort_unless($staff->isStaff(), 404);
        abort_unless($this->canManage($request->user(), $staff), 403);

        return view('admin.staff.form', [
            'member' => $staff,
            'roles' => ($staff->isOwner() || $staff->isDoctor()) ? [] : $this->allowedRoles($request->user()),
            'labels' => User::ROLE_LABELS,
        ]);
    }

    public function update(Request $request, User $staff)
    {
        abort_unless($staff->isStaff(), 404);
        abort_unless($this->canManage($request->user(), $staff), 403);

        // The clinic owner and doctor accounts: name, username and password only, and the role is fixed
        $fixedRole = $staff->isOwner() || $staff->isDoctor();
        $roleRules = $fixedRole
            ? []
            : ['role' => ['required', Rule::in($this->allowedRoles($request->user()))]];

        $data = $request->validate(array_merge([
            'name' => 'required|string|min:3|max:100',
            'username' => ['required', 'regex:'.self::USERNAME_REGEX, Rule::unique('users', 'username')->ignore($staff->id)],
            'password' => ['nullable', 'confirmed', Password::min(12)->letters()->numbers()],
        ], $roleRules), [
            'username.regex' => 'اسم المستخدم حروف إنجليزية أو أرقام من 3 لـ 30 (بدون مسافات)',
            'username.unique' => 'اسم المستخدم ده مستخدم قبل كده.',
            'password.confirmed' => 'كلمتين السر مش متطابقين',
            'role.in' => 'الدور ده مش مسموح ليك.',
        ]);

        DB::transaction(function () use ($staff, $data, $fixedRole) {
            $staff->name = $data['name'];
            $staff->username = strtolower($data['username']);
            if (! empty($data['password'])) {
                $staff->password = $data['password'];
                // Changing the password signs out any open sessions for that account
                $staff->remember_token = null;
            }
            if (! $fixedRole && isset($data['role'])) {
                $staff->role = $data['role'];
            }
            $staff->save();

            if (! empty($data['password'])) {
                DB::table('sessions')->where('user_id', $staff->id)->delete();
            }
        });
        Audit::log('staff.updated', $staff);

        return redirect()->route('admin.staff.index')->with('ok', 'تم حفظ التعديلات');
    }

    /** Disabling or enabling a staff account */
    /** Upload or change a staff photo. Clinic owner only (owner route), and the file is validated strictly */
    public function avatarUpdate(Request $request, User $staff)
    {
        abort_unless($this->staffQuery()->whereKey($staff->id)->exists(), 404);
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=100,min_height=100,max_width=4000,max_height=4000'],
        ], [
            'avatar.required' => 'اختار صورة الأول.',
            'avatar.image' => 'الملف لازم يكون صورة.',
            'avatar.mimes' => 'الصيغ المسموحة: JPG أو PNG أو WebP.',
            'avatar.max' => 'حجم الصورة لازم يكون أقل من 2 ميجا.',
            'avatar.dimensions' => 'أبعاد الصورة مش مناسبة (من 100×100 لـ 4000×4000).',
        ]);

        $old = $staff->avatar_path;
        $path = $request->file('avatar')->store('avatars', 'local');
        $staff->forceFill(['avatar_path' => $path])->save();
        if ($old) {
            Storage::disk('local')->delete($old);
        }
        Audit::log('staff.avatar', $staff);

        return back()->with('ok', 'تم تحديث صورة '.$staff->name);
    }

    /** Delete a staff photo. Clinic owner only */
    public function avatarDelete(Request $request, User $staff)
    {
        abort_unless($this->staffQuery()->whereKey($staff->id)->exists(), 404);
        if ($staff->avatar_path) {
            Storage::disk('local')->delete($staff->avatar_path);
            $staff->forceFill(['avatar_path' => null])->save();
            Audit::log('staff.avatar', $staff);
        }

        return back()->with('ok', 'تم حذف الصورة');
    }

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
            // Sign the account out of any open session
            $staff->forceFill(['remember_token' => null])->save();
            DB::table('sessions')->where('user_id', $staff->id)->delete();
        }

        return back()->with('ok', $staff->is_active ? 'تم تفعيل الحساب' : 'تم إيقاف الحساب');
    }

    /** Reset two-factor for another staff member (if their phone is lost, for example) */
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
