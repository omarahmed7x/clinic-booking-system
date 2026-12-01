@extends('layouts.app')
@section('title', 'كل الأطباء - '.config('clinic.name'))

@section('content')
<div class="mx-auto max-w-7xl px-4 py-12 sm:py-16">
    <div class="text-center">
        <span class="badge bg-brand-50 text-brand-700 ring-1 ring-brand-100"><x-icon name="stethoscope" class="h-4 w-4" /> فريقنا الطبي</span>
        <h1 class="mt-3 text-3xl font-black text-slate-900">كل الأطباء</h1>
        <p class="mt-2 text-slate-500">اختار الدكتور المناسب واحجز ميعادك معاه مباشرة</p>
    </div>

    @forelse ($doctors as $specialty => $group)
        <h2 class="mb-4 mt-10 flex items-center gap-2 text-xl font-black text-slate-900"><x-icon name="grid" class="h-5 w-5 text-brand-600" /> {{ $specialty }}</h2>
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($group as $doctor)
                <div class="card card-hover flex flex-col">
                    <div class="flex items-center gap-4">
                        @if ($doctor->photo_url)
                            <img src="{{ $doctor->photo_url }}" alt="" loading="lazy" class="h-14 w-14 shrink-0 rounded-2xl object-cover shadow-lg ring-1 ring-slate-200">
                        @else
                            <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl text-xl font-black text-white shadow-lg" style="background: {{ $doctor->color }}">{{ $doctor->initial }}</span>
                        @endif
                        <div>
                            <h3 class="font-extrabold text-slate-900">{{ $doctor->name }}</h3>
                            <p class="text-xs font-semibold text-brand-600">{{ $doctor->specialty }}</p>
                        </div>
                    </div>
                    <p class="mt-4 flex-1 text-sm leading-7 text-slate-500">{{ $doctor->bio }}</p>
                    <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-4">
                        <span class="text-sm font-extrabold text-slate-700">{{ $doctor->fee }} جنيه <span class="text-xs font-semibold text-slate-400">/ كشف</span></span>
                        <a href="{{ route('booking.create', ['doctor' => $doctor->id]) }}" class="btn btn-primary btn-sm">احجز معاه</a>
                    </div>
                </div>
            @endforeach
        </div>
    @empty
        <div class="card mt-10 py-14 text-center text-slate-400">مفيش أطباء متاحين حاليًا.</div>
    @endforelse
</div>
@endsection
