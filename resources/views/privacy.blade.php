@extends('layouts.app')
@section('title', 'سياسة الخصوصية والشروط - '.config('clinic.name'))

@section('content')
<meta name="robots" content="noindex">
<div class="mx-auto max-w-3xl px-4 py-14">
    <div class="text-center">
        <span class="mx-auto grid h-16 w-16 place-items-center rounded-3xl bg-brand-50 text-brand-600 ring-1 ring-brand-100"><x-icon name="shield" class="h-7 w-7" /></span>
        <h1 class="mt-4 text-2xl font-black text-slate-900">سياسة الخصوصية والشروط</h1>
        <p class="mt-1.5 text-sm text-slate-500">{{ config('clinic.name') }}</p>
    </div>

    <div class="card mt-7 space-y-4 text-sm leading-7 text-slate-700 dark:text-slate-300">
        @if (filled($policy))
            <p class="whitespace-pre-line">{{ $policy }}</p>
        @else
            <h2 class="text-base font-extrabold text-slate-900 dark:text-white">البيانات اللي بنجمعها</h2>
            <p>عند الحجز أو إنشاء حساب بنخزّن: الاسم، رقم الموبايل، وتفاصيل الحجز (الدكتور، التاريخ، الساعة، ملاحظاتك للدكتور). ده كله لغرض إدارة حجزك والتواصل معاك بخصوصه بس.</p>
            <h2 class="text-base font-extrabold text-slate-900 dark:text-white">إزاي بنحمي بياناتك</h2>
            <p>رقم موبايلك وملاحظاتك والروشتة (لو الدكتور كتبها لك) متشفّرة في قاعدة البيانات. الوصول لها مقصور على العيادة، والروشتة تحديدًا يكتبها ويشوفها الدكتور المعالج بس (وتقدر تشوفها أنت بكود حجزك ورقم موبايلك).</p>
            <h2 class="text-base font-extrabold text-slate-900 dark:text-white">المشاركة والاحتفاظ</h2>
            <p>منشاركش بياناتك مع أي جهة خارجية، ومفيش إعلانات ولا تتبّع. بياناتك بتفضل محفوظة طول ما حسابك/حجوزاتك موجودة، وتقدر تطلب من العيادة مراجعة بياناتك أو تصحيحها.</p>
            <h2 class="text-base font-extrabold text-slate-900 dark:text-white">حقوقك</h2>
            <p>يحق لك طلب الاطلاع على بياناتك أو تصحيحها أو حذفها بالتواصل المباشر مع العيادة، وده وفق قانون حماية البيانات الشخصية المصري رقم 151 لسنة 2020.</p>
        @endif
    </div>
    <p class="mt-5 text-center text-xs text-slate-400">آخر تحديث: {{ now()->format('Y-m-d') }} — للاستفسار: {{ config('clinic.phone') }}</p>
</div>
@endsection
