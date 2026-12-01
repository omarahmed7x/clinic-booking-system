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
            'cancel_hours_before' => 'required|integer|min:0|max:240',
            'reschedule_hours_before' => 'required|integer|min:0|max:240',
            'currency' => 'required|string|max:12',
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
        foreach ($d as $k => $v) {
            Setting::put($k, $v === null ? null : (string) $v);
        }
        Setting::put('notify_in_site', '1'); // الإشعار جوا الموقع دايمًا شغال
        Audit::log('settings.updated');

        return back()->with('ok', 'تم حفظ الإعدادات');
    }
}
