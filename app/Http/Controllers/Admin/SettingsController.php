<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Audit;
use App\Support\Prescriptions;
use App\Support\Retention;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SettingsController extends Controller
{
    public function edit()
    {
        return view('admin.settings', ['s' => fn ($k, $d = '') => Setting::get($k, $d)]);
    }

    public function update(Request $request)
    {
        $d = $request->validate([
            'clinic_name' => 'nullable|string|max:80',
            'clinic_tagline' => 'nullable|string|max:150',
            'clinic_phone' => ['nullable', 'regex:/^[0-9+\s-]{6,20}$/'],
            'clinic_whatsapp' => ['nullable', 'regex:/^[0-9]{8,15}$/'],
            'clinic_address' => 'nullable|string|max:200',
            'clinic_hours_text' => 'nullable|string|max:120',
            'owner_can_view_prescriptions' => 'nullable|boolean',
            'receptionist_can_view_prescriptions' => 'nullable|boolean',
            'cancel_hours_before' => 'required|integer|min:0|max:240',
            'reschedule_hours_before' => 'required|integer|min:0|max:240',
            'currency' => 'required|string|max:12',
            'reminder_template' => 'nullable|string|max:600',
            'reminder_hours_before' => 'required|integer|min:1|max:168',
            'booking_otp_enabled' => 'nullable|boolean',
            'backup_retention_days' => 'required|integer|min:1|max:365',
            'vacation_max_days' => 'sometimes|required|integer|min:1|max:30',
            'vacation_monthly_cap' => 'sometimes|required|integer|min:0|max:31',
            'vacation_overlap_scope' => 'sometimes|required|in:same_specialty,all,off',
            'schedule_lock_all' => 'sometimes|boolean',
            'doctors_edit_hours' => 'sometimes|boolean',
            'clinic_share_percent' => 'sometimes|required|integer|min:0|max:100',
            'time_format' => 'sometimes|required|in:12,24',
            // v53: re-examination rules
            'reexam_enabled' => 'sometimes|boolean',
            'reexam_validity_days' => 'sometimes|required|integer|min:0|max:365',
            'reexam_link_previous_doctor' => 'sometimes|boolean',
            'reexam_require_completed' => 'sometimes|boolean',
            'backup_include_uploads' => 'nullable|boolean',
            'privacy_policy' => 'nullable|string|max:5000',
            'closed_weekdays' => 'nullable|array',
            'closed_weekdays.*' => 'integer|between:0,6',
            'holidays' => ['nullable', 'string', 'max:3000', function ($attr, $value, $fail) {
                foreach (array_filter(preg_split('/[\s,]+/', (string) $value)) as $day) {
                    $dt = \DateTime::createFromFormat('Y-m-d', $day);
                    if (! $dt || $dt->format('Y-m-d') !== $day) {
                        $fail('الإجازات لازم تكون تواريخ بصيغة 2026-12-25 (واحد في كل سطر).');

                        return;
                    }
                }
            }],
        ], [
            'clinic_whatsapp.regex' => 'رقم الواتساب أرقام بس بالصيغة الدولية بدون + (مثال 201012345678)',
        ]);
        $d['holidays'] = implode("\n", array_filter(preg_split('/[\s,]+/', (string) ($d['holidays'] ?? ''))));
        $d['closed_weekdays'] = implode(' ', array_map('intval', $d['closed_weekdays'] ?? []));
        $this->saveRetention($request);

        // Leave settings for the owner only (a manager cannot change them even with a direct request)
        $ownerOnly = ['vacation_max_days', 'vacation_monthly_cap', 'vacation_overlap_scope', 'vacation_self_enabled', 'schedule_lock_all', 'clinic_share_percent', 'doctors_edit_hours', 'vacation_self_enabled', 'time_format', 'receptionist_can_view_prescriptions'];
        if (! $request->user()->isOwner()) {
            $d = array_diff_key($d, array_flip($ownerOnly));
        }
        foreach (['owner_can_view_prescriptions', 'receptionist_can_view_prescriptions', 'booking_otp_enabled', 'backup_include_uploads', 'vacation_self_enabled', 'schedule_lock_all', 'doctors_edit_hours', 'reexam_enabled', 'reexam_link_previous_doctor', 'reexam_require_completed'] as $flag) {
            if (in_array($flag, $ownerOnly, true) && ! $request->user()->isOwner()) {
                continue;
            }
            $d[$flag] = $request->boolean($flag) ? '1' : '0';
        }
        foreach ($d as $k => $v) {
            Setting::put($k, $v === null ? null : (string) $v);
        }
        Setting::put('notify_in_site', '1'); // The in-site notification is always on
        Audit::log('settings.updated');

        return back()->with('ok', 'تم حفظ الإعدادات');
    }

    /** Upload the clinic logo (it travels across the site, the panel, sign-in and printing) */
    public function logoUpdate(Request $request)
    {
        $request->validate([
            'logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024', 'dimensions:min_width=60,min_height=60,max_width=2000,max_height=2000'],
        ], [
            'logo.required' => 'اختار ملف اللوجو الأول.',
            'logo.image' => 'الملف لازم يكون صورة.',
            'logo.mimes' => 'الصيغ المسموحة: JPG أو PNG أو WebP.',
            'logo.max' => 'حجم اللوجو لازم يكون أقل من 1 ميجا.',
            'logo.dimensions' => 'أبعاد اللوجو مش مناسبة (من 60×60 لـ 2000×2000).',
        ]);
        $old = Setting::get('clinic_logo');
        $path = $request->file('logo')->store('logo', 'local');
        Setting::put('clinic_logo', $path);
        Setting::put('clinic_logo_v', (string) time());
        if ($old) {
            Storage::disk('local')->delete($old);
        }
        Audit::log('settings.updated');

        return back()->with('ok', 'تم تحديث لوجو العيادة');
    }

    public function logoDelete()
    {
        $old = Setting::get('clinic_logo');
        if ($old) {
            Storage::disk('local')->delete($old);
            Setting::put('clinic_logo', null);
        }
        Audit::log('settings.updated');

        return back()->with('ok', 'تم حذف اللوجو');
    }

    /** The prescription module card (owner only): the mode plus a mandatory reason. Switching it off needs the word off typed in. */
    public function prescriptionsMode(Request $request)
    {
        $d = $request->validate([
            'mode' => ['required', Rule::in(Prescriptions::MODES)],
            'reason' => 'required_unless:mode,on|nullable|string|min:3|max:200',
            'confirm_word' => 'nullable|string|max:20',
        ], ['reason.required_unless' => 'اكتب سبب التجميد أو الإيقاف.']);
        if (! Prescriptions::layer1()) {
            return back()->withErrors(['mode' => 'الوحدة متوقفة من مفتاح المطوّر (.env) ومينفعش تتفتح من هنا.']);
        }
        if ($d['mode'] === 'off' && trim((string) ($d['confirm_word'] ?? '')) !== 'إيقاف') {
            return back()->withErrors(['confirm_word' => 'اكتب كلمة «إيقاف» بالظبط لتأكيد الإيقاف.'])->withInput();
        }
        Prescriptions::setMode($d['mode'], (string) ($d['reason'] ?? ''), $request->user()->username);

        return back()->with('ok', 'وضع الروشتات بقى: '.Prescriptions::label($d['mode']));
    }

    /** Data retention policy: owner only, off by default, and any enabling or permanent deletion needs written confirmation. */
    private function saveRetention(Request $request): void
    {
        if (! $request->user()->isOwner() || ! $request->has('retention_form')) {
            return;
        }
        $rules = ['retention_confirm' => 'nullable|string|max:20'];
        foreach (array_keys(Retention::TYPES) as $t) {
            $rules["retention_{$t}_days"] = 'required|integer|min:30|max:3650';
            $rules["retention_{$t}_mode"] = 'nullable|in:archive,delete';
        }
        $d = $request->validate($rules, [
            'retention_confirm.max' => 'كلمة التأكيد طويلة.',
        ]);
        $wasOn = Retention::enabled();
        $nowOn = $request->boolean('retention_enabled');
        $needsConfirm = ($nowOn && ! $wasOn);
        foreach (array_keys(Retention::TYPES) as $t) {
            $new = Retention::TYPES[$t][2] ? ($d["retention_{$t}_mode"] ?? 'archive') : 'delete';
            if ($nowOn && $new === 'delete' && $new !== Retention::mode($t)) {
                $needsConfirm = true;
            }
        }
        if ($needsConfirm && trim((string) ($d['retention_confirm'] ?? '')) !== 'حذف') {
            throw ValidationException::withMessages(['retention_confirm' => 'الحذف نهائي ولا يمكن التراجع عنه. اكتب كلمة «حذف» للتأكيد عشان نفعّل السياسة.']);
        }
        Setting::put('retention_enabled', $nowOn ? '1' : '0');
        foreach (array_keys(Retention::TYPES) as $t) {
            Setting::put("retention_{$t}_days", (string) $d["retention_{$t}_days"]);
            if (Retention::TYPES[$t][2]) {
                Setting::put("retention_{$t}_mode", $d["retention_{$t}_mode"] ?? 'archive');
            }
        }
        Audit::log('retention.settings_changed', null, null, $nowOn ? 'مفعّلة' : 'مقفولة');
    }
}
