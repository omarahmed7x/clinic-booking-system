@extends('layouts.app')

@section('inplace', '1')
@section('noindex', '1')
@section('content')
<div class="mx-auto max-w-5xl px-4 py-8 sm:py-10">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900">@yield('page_title', 'حسابي')</h1>
            <p class="mt-0.5 text-sm text-slate-500">@yield('page_subtitle')</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('booking.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="h-4 w-4" /> حجز جديد</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn btn-ghost btn-sm" title="تسجيل الخروج"><x-icon name="logout" class="h-4.5 w-4.5" /></button>
            </form>
        </div>
    </div>

    <nav class="mb-8 flex gap-1.5 overflow-x-auto rounded-2xl bg-white p-1.5 ring-1 ring-slate-200/70">
        @foreach ([
            ['account.index', 'grid', 'حجوزاتي'],
            ['account.history', 'history', 'سجل الكشوفات'],
            ['account.notifications', 'bell', 'الإشعارات'],
            ['account.profile', 'user', 'بياناتي'],
        ] as [$r, $icon, $label])
            <a href="{{ route($r) }}" class="pill-tab flex shrink-0 items-center gap-1.5 {{ request()->routeIs($r) ? 'pill-tab-active' : '' }}">
                <x-icon :name="$icon" class="h-4 w-4" /> {{ $label }}
            </a>
        @endforeach
    </nav>

    @yield('page')
</div>
@endsection
