@extends('layouts.admin')
@section('title', 'التحقق بخطوتين')

@section('content')
<div class="max-w-xl space-y-4">

    @if ($recovery)
        <div class="card border-2 border-amber-300 bg-amber-50">
            <h2 class="flex items-center gap-2 text-base font-extrabold text-amber-900"><x-icon name="warning" class="h-5 w-5" /> اكواد الاسترداد - بتظهر مرة واحدة بس</h2>
            <p class="mt-2 text-sm font-semibold text-amber-800">احفظ الاكواد دي في مكان آمن دلوقتي. لو ضاع منك الموبايل، كل كود يدخّلك مرة واحدة. مش هتقدر تشوفها تاني بعد ما تقفل الصفحة دي.</p>
            <div class="mt-3 grid grid-cols-2 gap-2">
                @foreach ($recovery as $c)
                    <code class="rounded-lg bg-white px-3 py-2 text-center font-mono text-sm font-bold ring-1 ring-amber-200" dir="ltr">{{ $c }}</code>
                @endforeach
            </div>
        </div>
    @endif

    <div class="card space-y-4">
        <div class="flex items-center gap-3">
            <span class="grid h-11 w-11 place-items-center rounded-xl {{ $enabled ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-400' }}"><x-icon name="shield" class="h-6 w-6" /></span>
            <div>
                <div class="font-extrabold text-slate-900">التحقق بخطوتين {{ $enabled ? 'شغال' : 'مش شغال' }}</div>
                <div class="text-sm text-slate-500">{{ $enabled ? 'حسابك محمي بكود من تطبيق التحقق عند كل دخول.' : 'زوّد حماية حسابك بكود يتغير كل 30 ثانية من موبايلك.' }}</div>
            </div>
        </div>

        @if (! $enabled)
            <ol class="list-decimal space-y-2 ps-5 text-sm font-semibold text-slate-600">
                <li>نزّل تطبيق تحقق على موبايلك (مثل Google Authenticator أو Microsoft Authenticator أو أي تطبيق TOTP).</li>
                <li>ضيف حساب جديد في التطبيق واختار «إدخال مفتاح يدوي» واكتب المفتاح ده:</li>
            </ol>
            <div class="rounded-xl bg-slate-50 p-4 text-center">
                <code class="select-all font-mono text-lg font-black tracking-[0.2em] text-slate-900" dir="ltr">{{ $secret }}</code>
            </div>
            <details class="text-xs text-slate-500">
                <summary class="cursor-pointer font-bold">رابط الإعداد الكامل (للتطبيقات اللي بتدعمه)</summary>
                <code class="mt-2 block select-all break-all rounded-lg bg-slate-50 p-3 font-mono" dir="ltr">{{ $uri }}</code>
            </details>
            <form method="POST" action="{{ route('admin.2fa.enable') }}" class="space-y-3 border-t border-slate-100 pt-4">
                @csrf
                <div>
                    <label class="label" for="f-code">اكتب الكود الحالي من التطبيق عشان نتأكد إنه ظبط</label>
                    <input id="f-code" name="code" inputmode="numeric" dir="ltr" autocomplete="one-time-code" class="input text-center font-mono text-xl tracking-[0.3em]" maxlength="10" required>
                    @error('code')<p class="err">{{ $message }}</p>@enderror
                </div>
                <button class="btn btn-primary"><x-icon name="check" class="h-5 w-5" /> تفعيل التحقق بخطوتين</button>
            </form>
        @else
            <div class="rounded-xl bg-slate-50 p-3 text-sm dark:bg-slate-800/60">
                <div class="font-bold text-slate-700 dark:text-slate-200">اكواد الاسترداد المتبقية: <span class="{{ $remaining <= 2 ? 'text-red-600' : 'text-emerald-600' }}">{{ $remaining }}</span> من 8</div>
                <form method="POST" action="{{ route('admin.2fa.recovery') }}" class="mt-3 flex flex-wrap items-end gap-2">
                    @csrf
                    <div class="flex-1">
                        <label class="label" for="f-password">اكتب كلمة سر حسابك لتجديد الاكواد (القديمة هتتلغي)</label>
                        <input type="password" id="f-password" name="password" dir="ltr" autocomplete="current-password" class="input" required>
                        @error('regen_password')<p class="err">{{ $message }}</p>@enderror
                    </div>
                    <button class="btn btn-secondary">تجديد الاكواد</button>
                </form>
            </div>
            <form method="POST" action="{{ route('admin.2fa.disable') }}" class="space-y-3 border-t border-slate-100 pt-4">
                @csrf
                <div>
                    <label class="label" for="f-password">لإيقاف التحقق بخطوتين اكتب كلمة سر حسابك</label>
                    <input type="password" id="f-password" name="password" dir="ltr" autocomplete="current-password" class="input" required>
                    @error('password')<p class="err">{{ $message }}</p>@enderror
                </div>
                <button class="btn btn-danger" data-confirm="إيقاف التحقق بخطوتين؟ حسابك هيبقى أقل أمانًا."><x-icon name="ban" class="h-5 w-5" /> إيقاف</button>
            </form>
        @endif
    </div>

    <p class="text-xs text-slate-400">لو فقدت الموبايل ومعاكش كود استرداد، صاحب العيادة أو المدير يقدر يصفّر التحقق من صفحة الموظفين.</p>
</div>
@endsection
