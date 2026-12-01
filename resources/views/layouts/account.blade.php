@extends('layouts.app')
@section('content')
<div class="mx-auto max-w-4xl px-4 py-10">
    <nav class="mb-6 flex gap-1 overflow-x-auto rounded-2xl bg-white p-1.5 ring-1 ring-slate-200" aria-label="حسابي">
        @foreach ([['account.index', 'حجوزاتي'], ['account.history', 'سجل الكشوفات'], ['account.notifications', 'الإشعارات'], ['account.profile', 'بياناتي']] as [$r, $l])
            <a href="{{ route($r) }}" class="whitespace-nowrap rounded-xl px-4 py-2 text-sm font-bold {{ request()->routeIs($r) ? 'bg-brand-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $l }}</a>
        @endforeach
        <form method="POST" action="{{ route('logout') }}" class="ms-auto">@csrf<button class="whitespace-nowrap rounded-xl px-4 py-2 text-sm font-bold text-red-700 hover:bg-red-50">خروج</button></form>
    </nav>
    @yield('account')
</div>
@endsection
