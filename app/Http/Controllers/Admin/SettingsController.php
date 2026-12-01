<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Audit;
use Illuminate\Http\Request;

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
            'pay_cash_enabled' => 'nullable|boolean',
            'pay_instapay_enabled' => 'nullable|boolean',
            'pay_instapay_address' => 'nullable|string|max:120',
            'pay_wallet_enabled' => 'nullable|boolean',
            'pay_wallet_name' => 'nullable|string|max:60',
            'pay_wallet_number' => ['nullable', 'regex:/^[0-9+\\s-]{6,20}$/'],
            'pay_instructions' => 'nullable|string|max:300',
            'cancel_hours_before' => 'required|integer|min:0|max:240',
            'reschedule_hours_before' => 'required|integer|min:0|max:240',
            'currency' => 'required|string|max:12',
            'reminder_template' => 'nullable|string|max:600',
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
        foreach (['pay_cash_enabled', 'pay_instapay_enabled', 'pay_wallet_enabled'] as $flag) {
            $d[$flag] = $request->boolean($flag) ? '1' : '0';
        }
        foreach ($d as $k => $v) {
            Setting::put($k, $v === null ? null : (string) $v);
        }
        Setting::put('notify_in_site', '1'); // الإشعار جوا الموقع دايمًا شغال
        Audit::log('settings.updated');

        return back()->with('ok', 'تم حفظ الإعدادات');
    }

    /** رفع لوجو العيادة (بيسافر في الموقع واللوحة وتسجيل الدخول والطباعة) */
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
            \Illuminate\Support\Facades\Storage::disk('local')->delete($old);
        }
        Audit::log('settings.updated');

        return back()->with('ok', 'تم تحديث لوجو العيادة');
    }

    public function logoDelete()
    {
        $old = Setting::get('clinic_logo');
        if ($old) {
            \Illuminate\Support\Facades\Storage::disk('local')->delete($old);
            Setting::put('clinic_logo', null);
        }
        Audit::log('settings.updated');

        return back()->with('ok', 'تم حذف اللوجو');
    }
}
