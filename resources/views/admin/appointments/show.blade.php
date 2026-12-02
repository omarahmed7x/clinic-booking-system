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
        {{-- بيانات الحجز --}}
        <div class="card">
            <div class="flex flex-wrap items-start justify-between gap-3">
                @unless ($me->isDoctor())
                <div>
                    <div class="text-xs text-slate-400">كود الحجز</div>
                    <div class="font-mono text-xl font-black" dir="ltr">{{ $a->code }}</div>
                </div>
                @endunless
                <span data-status-cell>@include('partials.status-badge', ['status' => $a->status, 'label' => $a->status_label])</span>
            </div>
            <dl class="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-3">
                <div><dt class="text-xs text-slate-400">المريض</dt><dd class="font-bold">{{ $a->patient_name }}</dd></div>
                @unless (auth('staff')->user()->isDoctor())<div><dt class="text-xs text-slate-400">الموبايل</dt><dd><a dir="ltr" class="font-semibold text-brand-700" href="{{ \App\Support\WhatsApp::telUrl($a->patient_phone) }}">{{ $a->patient_phone }}</a></dd></div>@endunless
                <div><dt class="text-xs text-slate-400">النوع</dt><dd class="font-semibold">{{ $a->user_id ? 'حجز بحساب' : 'حجز بدون حساب' }}</dd></div>
                <div><dt class="text-xs text-slate-400">الدكتور</dt><dd class="font-bold">{{ $a->doctor->name }}</dd></div>
                <div><dt class="text-xs text-slate-400">الخدمة</dt><dd class="font-semibold">{{ $a->service?->name ?? 'كشف عادي' }}</dd></div>
                <div><dt class="text-xs text-slate-400">الموعد</dt><dd class="font-bold" data-when-cell>{{ $a->date_label }} <span class="text-brand-700">{{ $a->time_label }}</span></dd></div>
                <div><dt class="text-xs text-slate-400">اتعمل</dt><dd class="font-semibold">{{ $a->created_at->format('Y-m-d h:i A') }}</dd></div>
            </dl>
            @if ($a->notes)<p class="mt-3 rounded-xl bg-slate-50 p-3 text-sm text-slate-600">ملاحظة: {{ $a->notes }}</p>@endif
            <div class="mt-4 border-t border-slate-100 pt-4" data-actions-cell>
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
                            <span class="text-slate-500">{{ \App\Models\Appointment::STATUS_LABELS[$h->from_status] ?? $h->from_status }}</span>
                            <x-icon name="chevron-left" class="h-4 w-4 text-slate-300" />
                        @endif
                        <span class="font-bold">{{ \App\Models\Appointment::STATUS_LABELS[$h->to_status] ?? $h->to_status }}</span>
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
