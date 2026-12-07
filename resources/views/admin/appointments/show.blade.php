@extends('layouts.admin')
@section('title', auth('staff')->user()->isDoctor() ? 'تفاصيل الحجز' : 'حجز '.$a->code)

@section('content')
@php
    $me = auth('staff')->user();
    $canReschedule = in_array($a->status, ['pending', 'confirmed'], true) && $a->isUpcoming();
    // الروشتة: للدكتور صاحب الحجز (كتابة) وللمالك (عرض لو الإعداد متفعل) — السكرتير والمدير ممنوع
    $rx = \App\Models\Prescription::latestFor($a->id);
    $canRxWrite = \App\Support\Prescriptions::canWrite($me) && $me->isDoctor() && $a->doctor->user_id === $me->id && $a->status === 'completed';
    $canRxView = \App\Support\Prescriptions::canRead() && ($me->isDoctor() && $a->doctor->user_id === $me->id && $a->status === 'completed' || $me->isOwner() && \App\Models\Setting::get('owner_can_view_prescriptions', '0') === '1');
    $actorLabels = ['patient' => 'المريض', 'staff' => 'الموظفين', 'owner' => 'الإدارة', 'system' => 'النظام'];
@endphp

<div class="mb-5"><a href="{{ route('admin.dashboard') }}" class="btn btn-secondary btn-sm"><x-icon name="arrow-left" class="h-4 w-4" /> رجوع للحجوزات</a></div>

<div class="grid gap-4 lg:grid-cols-3" data-appt-row>
    <div class="space-y-4 lg:col-span-2">
        {{-- بيانات الحجز — كارت حديث: المريض عنوان، والحالة والوقت جنبه، والباقي سطور هادية --}}
        <div class="card overflow-hidden !p-0">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4 dark:border-white/10 dark:bg-white/[.03]">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <h2 class="text-xl font-black leading-7 text-slate-900 dark:text-white">{{ $a->patient_name }}</h2>
                        <span data-status-cell>@include('partials.status-badge', ['status' => $a->status, 'label' => \App\Models\Appointment::labelForStatus($a->status, $me)])</span>
                    </div>
                    <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm font-bold text-slate-600 dark:text-slate-300" data-when-cell>
                        <span class="inline-flex items-center gap-1"><x-icon name="calendar" class="h-4 w-4 text-slate-400" /> {{ $a->date_label }}</span>
                        <span class="inline-flex items-center gap-1 text-brand-700 dark:text-brand-300"><x-icon name="clock" class="h-4 w-4" /> {{ $a->time_label }}</span>
                    </div>
                </div>
                @unless ($me->isDoctor())
                    <div class="text-end">
                        <div class="text-[11px] font-bold text-slate-400">كود الحجز</div>
                        <div class="font-mono text-base font-black text-slate-700 dark:text-slate-200" dir="ltr">{{ $a->code }}</div>
                    </div>
                @endunless
            </div>

            <div class="space-y-2 px-5 py-4">
                @unless ($me->isDoctor())
                    <div class="flex items-center gap-2 text-sm">
                        <x-icon name="stethoscope" class="h-4 w-4 shrink-0 text-slate-400" />
                        <span class="font-bold text-slate-800 dark:text-slate-100">{{ $a->doctor->name }}</span>
                        <span class="text-slate-300 dark:text-slate-600">·</span>
                        <span class="text-slate-500 dark:text-slate-400">{{ $a->specialty_label }}</span>
                    </div>
                    <div class="flex items-center gap-2 text-sm">
                        <x-icon name="wallet" class="h-4 w-4 shrink-0 text-slate-400" />
                        <span class="text-slate-500 dark:text-slate-400">الخدمة</span>
                        <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $a->service_label }}</span>
                        @if ($a->price_state === 'unset')
                            <span class="text-slate-300 dark:text-slate-600">·</span>
                            <span class="font-bold text-amber-700 dark:text-amber-300">السعر غير محدد</span>
                        @elseif ((int) $a->amount_due > 0)
                            <span class="text-slate-300 dark:text-slate-600">·</span>
                            <span class="font-bold text-slate-700 dark:text-slate-200">{{ (int) $a->amount_due }} جنيه</span>
                        @elseif ($a->price_state === 'free')
                            <span class="text-slate-300 dark:text-slate-600">·</span>
                            <span class="font-bold text-slate-700 dark:text-slate-200">مجاني</span>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                        <a dir="ltr" class="inline-flex items-center gap-1 font-semibold text-brand-700 dark:text-brand-300" href="{{ \App\Support\WhatsApp::telUrl($a->patient_phone) }}"><x-icon name="phone" class="h-4 w-4" /> {{ $a->patient_phone }}</a>
                        <span class="text-slate-300 dark:text-slate-600">·</span>
                        <span class="text-slate-500 dark:text-slate-400">{{ $a->user_id ? 'حجز بحساب' : 'حجز بدون حساب' }}</span>
                        <span class="text-slate-300 dark:text-slate-600">·</span>
                        <span class="text-slate-400">اتعمل {{ $a->created_at->format('Y-m-d h:i A') }}</span>
                    </div>
                @else
                    <div class="flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400">
                        <x-icon name="wallet" class="h-4 w-4 shrink-0" /> {{ $a->service_label }}
                    </div>
                @endunless
                @if ($a->notes)
                    <p class="mt-1 rounded-xl bg-slate-50 p-3 text-sm text-slate-600 dark:bg-white/5 dark:text-slate-300">ملاحظة: {{ $a->notes }}</p>
                @endif
            </div>

            <div class="border-t border-slate-100 bg-slate-50/40 px-5 py-3 dark:border-white/10 dark:bg-white/[.02]" data-actions-cell>
                @include('admin._actions', ['a' => $a, 'inPage' => true])
            </div>
            @if ($canRxView)
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-emerald-200 bg-emerald-50/50 px-4 py-3 dark:border-emerald-900 dark:bg-emerald-950/30">
                    <div class="flex items-center gap-2 text-sm font-extrabold text-emerald-800 dark:text-emerald-300">
                        <x-icon name="pill" class="h-5 w-5" /> الروشتة
                        @if ($rx)
                            <span class="badge {{ $rx->isPublished() ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-200' }}">{{ $rx->isPublished() ? 'منشورة · نسخة '.$rx->version : 'مسودة · نسخة '.$rx->version }}</span>
                        @else
                            <span class="text-xs font-bold text-slate-400">مفيش روشتة لسه</span>
                        @endif
                    </div>
                    <a href="{{ route('admin.appointments.prescription', $a) }}" class="btn {{ $canRxWrite ? 'btn-primary' : 'btn-secondary' }} btn-sm"><x-icon name="{{ $canRxWrite ? 'pencil' : 'eye' }}" class="h-4 w-4" /> {{ $canRxWrite ? ($rx ? 'تعديل الروشتة' : 'اكتب الروشتة') : 'عرض الروشتة' }}</a>
                </div>
            @endif
        </div>

        {{-- سجل الحالات --}}
        <div class="card">
            <h2 class="mb-3 flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="history" class="h-5 w-5 text-brand-600" /> سجل الحالات</h2>
            <ul class="space-y-2">
                @forelse ($history as $h)
                    <li class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-100 px-3 py-2 text-sm">
                        @if ($h->from_status)
                            <span class="text-slate-500">{{ \App\Models\Appointment::labelForStatus($h->from_status, $me) }}</span>
                            <x-icon name="chevron-left" class="h-4 w-4 text-slate-300" />
                        @endif
                        <span class="font-bold">{{ \App\Models\Appointment::labelForStatus($h->to_status, $me) }}</span>
                        @if ($h->note === 'rescheduled')<span class="badge bg-amber-50 text-amber-700 ring-1 ring-amber-200">تغيير ميعاد</span>@endif
                        <span class="text-xs text-slate-400">{{ $actorLabels[$h->actor_type] ?? $h->actor_type }}</span>
                        <span class="ms-auto font-mono text-xs text-slate-400" dir="ltr">{{ \Illuminate\Support\Carbon::parse($h->created_at)->format('Y-m-d H:i') }}</span>
                    </li>
                @empty
                    <li class="text-sm text-slate-400">مفيش حركات مسجلة.</li>
                @endforelse
            </ul>
        </div>
    </div>

    {{-- الدفع: كاش في العيادة عند الزيارة بس (من غير أي تتبّع) --}}
    <div class="card h-fit">
        <h2 class="mb-3 flex items-center gap-2 text-base font-extrabold text-slate-900"><x-icon name="wallet" class="h-5 w-5 text-emerald-600" /> الدفع</h2>
        <p class="rounded-xl bg-slate-50 p-3 text-sm font-bold leading-6 text-slate-600">الدفع كاش في العيادة عند الزيارة.</p>
    </div>
</div>
@include('admin._shared-modals')
@endsection
