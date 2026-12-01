<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'لوحة التحكم') - {{ config('clinic.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="overflow-x-hidden bg-slate-100">
@php $me = auth('staff')->user(); @endphp

<div class="flex min-h-screen">
    {{-- السايدبار --}}
    <aside id="sidebar" class="fixed inset-y-0 right-0 z-50 flex w-64 translate-x-full flex-col bg-gradient-to-b from-navy-900 to-navy-950 text-white transition-transform duration-300 lg:static lg:translate-x-0">
        <div class="flex h-16 items-center gap-2.5 border-b border-white/10 px-5">
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-white/10 ring-1 ring-white/15"><x-icon name="building" class="h-5 w-5 text-cyan-300" /></span>
            <div class="leading-tight">
                <div class="text-sm font-extrabold">{{ config('clinic.name') }}</div>
                <div class="text-[10px] font-semibold text-slate-400">لوحة إدارة العيادة</div>
            </div>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto p-3">
            <a href="{{ route('admin.dashboard') }}" class="side-link {{ request()->routeIs('admin.dashboard') ? 'side-link-active' : '' }}">
                <x-icon name="grid" class="h-5 w-5" /> الحجوزات
            </a>
            @if ($me->isAdminLevel())
                <a href="{{ route('admin.doctors.index') }}" class="side-link {{ request()->routeIs('admin.doctors.*') ? 'side-link-active' : '' }}">
                    <x-icon name="stethoscope" class="h-5 w-5" /> الأطباء
                </a>
                <a href="{{ route('admin.specialties.index') }}" class="side-link {{ request()->routeIs('admin.specialties.*') ? 'side-link-active' : '' }}">
                    <x-icon name="grid" class="h-5 w-5" /> التخصصات
                </a>
                <a href="{{ route('admin.services.index') }}" class="side-link {{ request()->routeIs('admin.services.*') ? 'side-link-active' : '' }}">
                    <x-icon name="sparkles" class="h-5 w-5" /> الخدمات
                </a>
                <a href="{{ route('admin.staff.index') }}" class="side-link {{ request()->routeIs('admin.staff.*') ? 'side-link-active' : '' }}">
                    <x-icon name="users" class="h-5 w-5" /> الموظفون
                </a>
                <a href="{{ route('admin.reports.index') }}" class="side-link {{ request()->routeIs('admin.reports.*') ? 'side-link-active' : '' }}">
                    <x-icon name="chart" class="h-5 w-5" /> التقارير
                </a>
                <a href="{{ route('admin.settings.edit') }}" class="side-link {{ request()->routeIs('admin.settings.*') ? 'side-link-active' : '' }}">
                    <x-icon name="sliders" class="h-5 w-5" /> الإعدادات
                </a>
            @endif
            @if ($me->isOwner())
                <a href="{{ route('admin.activity') }}" class="side-link {{ request()->routeIs('admin.activity') ? 'side-link-active' : '' }}">
                    <x-icon name="clipboard-check" class="h-5 w-5" /> سجل النشاط
                </a>
            @endif
            @if ($me->isDoctor() && $me->doctorProfile)
                <a href="{{ route('admin.schedule.show', $me->doctorProfile) }}" class="side-link {{ request()->routeIs('admin.schedule.*') ? 'side-link-active' : '' }}">
                    <x-icon name="calendar" class="h-5 w-5" /> جدولي
                </a>
            @endif
            <a href="{{ route('admin.2fa') }}" class="side-link {{ request()->routeIs('admin.2fa*') ? 'side-link-active' : '' }}">
                <x-icon name="shield" class="h-5 w-5" /> التحقق بخطوتين
            </a>
            <a href="{{ route('admin.password') }}" class="side-link {{ request()->routeIs('admin.password') ? 'side-link-active' : '' }}">
                <x-icon name="key" class="h-5 w-5" /> تغيير كلمة السر
            </a>
        </nav>

        <div class="border-t border-white/10 p-4">
            <div class="flex items-center gap-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-cyan-500 text-sm font-black">{{ mb_substr($me->name, 0, 1) }}</span>
                <div class="min-w-0 flex-1 leading-tight">
                    <div class="truncate text-sm font-extrabold">{{ $me->name }}</div>
                    <div class="text-[11px] font-semibold text-slate-400">{{ $me->role_label }}</div>
                </div>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="grid h-9 w-9 place-items-center rounded-lg text-slate-400 transition hover:bg-white/10 hover:text-white" title="تسجيل الخروج">
                        <x-icon name="logout" class="h-5 w-5" />
                    </button>
                </form>
            </div>
        </div>
    </aside>
    <div id="sidebarOverlay" class="fixed inset-0 z-40 hidden bg-navy-950/60 backdrop-blur-sm lg:hidden"></div>

    {{-- المحتوى --}}
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/85 px-4 backdrop-blur-lg sm:px-6">
            <button id="sidebarToggle" class="icon-btn lg:hidden"><x-icon name="menu" class="h-6 w-6" /></button>
            <h1 class="text-lg font-black text-slate-900">@yield('title', 'لوحة التحكم')</h1>
            <div class="ms-auto flex items-center gap-2">
                <a href="{{ route('home') }}" target="_blank" class="btn btn-ghost btn-sm hidden sm:inline-flex"><x-icon name="home" class="h-4 w-4" /> الموقع</a>
                <span class="badge bg-brand-50 text-brand-700 ring-1 ring-brand-100">{{ $me->role_label }}</span>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>

<script nonce="{{ request()->attributes->get('csp_nonce') }}">
    const sb = document.getElementById('sidebar');
    const ov = document.getElementById('sidebarOverlay');
    const toggle = () => { sb.classList.toggle('translate-x-full'); ov.classList.toggle('hidden'); };
    document.getElementById('sidebarToggle')?.addEventListener('click', toggle);
    ov?.addEventListener('click', toggle);
</script>
</body>
</html>
