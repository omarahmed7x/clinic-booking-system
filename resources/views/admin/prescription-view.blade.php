@extends('layouts.admin')
@section('title', 'الروشتة — حجز '.$a->code)

@section('content')
<div class="mx-auto max-w-2xl space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="text-sm font-bold text-slate-500">الروشتة بنفس الشكل اللي المريض بيشوفه في «تتبع علاجك»</div>
        @if ($canDeliver)
            <a href="{{ route('admin.appointments.rx-desk', $a) }}" class="btn btn-secondary btn-sm"><x-icon name="send" class="h-4 w-4" /> تعليمات الاستلام</a>
        @endif
    </div>

    @if ($p)
        @include('partials.prescription-card', ['p' => $p, 'a' => $a, 'attachmentUrl' => $attachmentUrl, 'attachmentDims' => $attachmentDims, 'pngPatient' => $pngPatient])
    @else
        <div class="card text-center">
            <p class="py-4 text-sm font-bold text-slate-600">لسه الدكتور ماكتبش روشتة للحجز ده.</p>
            <p class="pb-2 text-xs text-slate-400">أول ما الدكتور ينشر الروشتة هتظهر هنا بنفس الشكل اللي المريض بيشوفه.</p>
        </div>
    @endif
</div>
@endsection
