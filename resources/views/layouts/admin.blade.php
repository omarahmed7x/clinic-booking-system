<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <title>@yield('title', 'لوحة التحكم') - {{ config('clinic.name') }}</title>
    {{-- v27: ألوان أفاتار الأطباء كـCSS classes بدل style مضمّن (CSP) --}}
    <style nonce="{{ request()->attributes->get('csp_nonce') }}">{!! \App\Support\DoctorColors::css() !!}</style>
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        // تطبيق الوضع الداكن المحفوظ قبل رسم الصفحة (بدون وميض)
        try { if (localStorage.getItem('clinic-theme') === 'dark') document.documentElement.classList.add('dark'); } catch (e) {}
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body data-time-format="{{ \App\Support\TimeFmt::is24() ? '24' : '12' }}" data-session-minutes="{{ config('session.lifetime') }}" class="admin-body overflow-x-hidden bg-slate-100">
@if (config('clinic.demo'))
    <div class="bg-amber-400 px-3 py-1.5 text-center text-xs font-bold text-amber-950" data-demo-bar>نسخة تجريبية: كل البيانات وهمية وبتتصفّر كل يوم. دخول الإدارة: owner / secretary / doctor وكلمة السر password123</div>
@endif
@php $me = auth('staff')->user(); $logo = \App\Models\Setting::logoUrl(); @endphp

<div class="flex min-h-screen items-start">
    {{-- السايدبار: ثابت ومش بيتحرك مع السكرول --}}
    <aside id="sidebar" class="fixed inset-y-0 right-0 z-50 flex h-screen w-64 translate-x-full flex-col border-l border-slate-200/80 bg-white/95 transition-transform duration-300 lg:sticky lg:top-0 lg:translate-x-0 dark:border-navy-800 dark:bg-navy-900/95">
        <div class="flex h-16 shrink-0 items-center gap-2.5 border-b border-slate-200/70 px-5 dark:border-navy-800">
            @if ($logo)
                <img src="{{ $logo }}" alt="لوجو العيادة" width="36" height="36" class="h-9 w-9 rounded-xl object-contain ring-1 ring-slate-200 dark:ring-navy-700">
            @else
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-md shadow-brand-600/25"><x-icon name="building" class="h-5 w-5" /></span>
            @endif
            <div class="leading-tight">
                <div class="text-sm font-extrabold text-slate-900 dark:text-white">{{ config('clinic.name') }}</div>
                <div class="text-[10px] font-semibold text-slate-400">لوحة إدارة العيادة</div>
            </div>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto p-3">
            <div class="px-3 pb-1 pt-3 text-[10px] font-black uppercase tracking-wider text-slate-400">التشغيل</div>
            <a href="{{ route('admin.dashboard') }}" class="side-link {{ request()->routeIs('admin.dashboard') || request()->routeIs('admin.appointments.*') ? 'side-link-active' : '' }}">
                <x-icon name="grid" class="h-5 w-5" /> الحجوزات
            </a>
            <a href="{{ route('admin.calendar') }}" class="side-link {{ request()->routeIs('admin.calendar') ? 'side-link-active' : '' }}">
                <x-icon name="calendar-days" class="h-5 w-5" /> التقويم
            </a>
            @unless ($me->isDoctor())
            <a href="{{ route('admin.bookings.create') }}" class="side-link {{ request()->routeIs('admin.bookings.*') ? 'side-link-active' : '' }}">
                <x-icon name="plus" class="h-5 w-5" /> حجز جديد
            </a>
            @endunless
            @if ($me->isAdminLevel())
            <div class="px-3 pb-1 pt-3 text-[10px] font-black uppercase tracking-wider text-slate-400">الأطباء والخدمات</div>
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
            <div class="px-3 pb-1 pt-3 text-[10px] font-black uppercase tracking-wider text-slate-400">التقارير والإعدادات</div>
                <a href="{{ route('admin.reports.index') }}" class="side-link {{ request()->routeIs('admin.reports.*') ? 'side-link-active' : '' }}">
                    <x-icon name="chart" class="h-5 w-5" /> التقارير
                </a>
                <a href="{{ route('admin.settings.edit') }}" class="side-link {{ request()->routeIs('admin.settings.*') ? 'side-link-active' : '' }}">
                    <x-icon name="sliders" class="h-5 w-5" /> الإعدادات
                </a>
            @endif
            @if ($me->isOwner())
                <a href="{{ route('admin.registry') }}" class="side-link {{ request()->routeIs('admin.registry*') ? 'side-link-active' : '' }}">
                    <x-icon name="history" class="h-5 w-5" /> السجل
                </a>
            @endif
            @if ($me->isDoctor() && $me->doctorProfile)
                <a href="{{ route('admin.schedule.show', $me->doctorProfile) }}" class="side-link {{ request()->routeIs('admin.schedule.*') ? 'side-link-active' : '' }}">
                    <x-icon name="calendar" class="h-5 w-5" /> جدولي
                </a>
            @endif
            <div class="px-3 pb-1 pt-3 text-[10px] font-black uppercase tracking-wider text-slate-400">حسابي</div>
            <a href="{{ route('admin.2fa') }}" class="side-link {{ request()->routeIs('admin.2fa*') ? 'side-link-active' : '' }}">
                <x-icon name="shield" class="h-5 w-5" /> التحقق بخطوتين
            </a>
            <a href="{{ route('admin.password') }}" class="side-link {{ request()->routeIs('admin.password') || request()->routeIs('admin.avatar.*') ? 'side-link-active' : '' }}">
                <x-icon name="user" class="h-5 w-5" /> حسابي
            </a>
        </nav>

        <div class="shrink-0 border-t border-slate-200/70 p-4 dark:border-navy-800">
            <div class="flex items-center gap-3">
                @if ($me->avatar_url)
                    <img src="{{ $me->avatar_url }}" alt="" width="40" height="40" class="h-10 w-10 shrink-0 rounded-full object-cover">
                @else
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-gradient-to-br from-brand-500 to-cyan-500 text-sm font-black text-white">{{ mb_substr($me->name, 0, 1) }}</span>
                @endif
                <div class="min-w-0 flex-1 leading-tight">
                    <div class="truncate text-sm font-extrabold text-slate-900 dark:text-white">{{ $me->name }}</div>
                    <div class="text-[11px] font-semibold text-slate-400">{{ $me->role_label }}</div>
                </div>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="grid h-9 w-9 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white" data-tip="تسجيل الخروج" aria-label="تسجيل الخروج">
                        <x-icon name="logout" class="h-5 w-5" />
                    </button>
                </form>
            </div>
        </div>
    </aside>
    <div id="sidebarOverlay" class="fixed inset-0 z-40 hidden bg-navy-950/60 lg:hidden"></div>

    {{-- المحتوى --}}
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-[60] flex h-16 items-center gap-3 border-b border-slate-200/80 bg-white/95 px-4 sm:px-6">
            <button id="sidebarToggle" class="icon-btn lg:hidden" aria-label="القايمة"><x-icon name="menu" class="h-6 w-6" /></button>
            <h1 class="text-lg font-black text-slate-900 dark:text-white">@yield('title', 'لوحة التحكم')</h1>
            {{-- البحث العام اتشال من الترويسة (كل صفحة عندها بحثها وفلاترها) — المجموعة دايمًا على الشمال --}}
            <div class="ms-auto flex items-center gap-2">
                @php
                    $unreadCount = $me->unreadNotifications()->count();
                    $bellItems = $me->notifications()->latest()->limit(6)->get();
                @endphp
                <div class="relative" data-menu>
                    <button type="button" class="icon-btn relative" data-menu-toggle aria-expanded="false" aria-controls="bellPanel" aria-label="الإشعارات{{ $unreadCount ? ' ('.$unreadCount.' جديد)' : '' }}">
                        <x-icon name="bell" class="h-5 w-5" />
                        @if ($unreadCount)
                            <span class="absolute -top-1 -start-1 grid h-4.5 min-w-[1.125rem] place-items-center rounded-full bg-rose-500 px-1 text-[10px] font-black leading-4 text-white ring-2 ring-white dark:ring-navy-900" data-bell-count>{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                        @endif
                    </button>
                    <div id="bellPanel" class="menu-panel hidden w-[23rem] max-w-[calc(100vw-1.5rem)] !p-0" data-bell-panel>
                        <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-3 py-2 dark:border-navy-800">
                            <span class="text-sm font-black text-slate-900 dark:text-white">الإشعارات</span>
                            @if ($unreadCount)
                                <form method="POST" action="{{ route('admin.notifications.read-all') }}">
                                    @csrf
                                    <button class="text-xs font-bold text-brand-700 hover:underline dark:text-brand-300">تعليم الكل كمقروء</button>
                                </form>
                            @endif
                        </div>
                        <div class="relative">
                        <div class="overflow-visible">
                            @forelse (collect($bellItems)->take(2) as $n)
                                <a href="{{ route('admin.notifications.open', $n->id) }}" class="flex items-start gap-2.5 border-b border-slate-100 px-3 py-2.5 transition last:border-0 hover:bg-slate-50 dark:border-navy-800 dark:hover:bg-navy-800/60 {{ $n->unread() ? 'bg-brand-50/60 dark:bg-brand-500/5' : '' }}">
                                    <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-full {{ $n->unread() ? 'bg-brand-100 text-brand-700 dark:bg-brand-500/20 dark:text-brand-300' : 'bg-slate-100 text-slate-400 dark:bg-navy-800 dark:text-slate-500' }}"><x-icon name="bell" class="h-4 w-4" /></span>
                                    <span class="min-w-0 flex-1 text-start">
                                        @php($bellText = \App\Support\BellText::for($n, $me))
                                        <?php                                            // نفصل اسم الدكتور والتاريخ/الوقت والكود في سطور مستقلة بدل باراجراف واحد
                                            $parts = preg_split('/\s+يوم\s+/u', trim($bellText['body']), 2);
                                            $who = $parts[0] ?? '';
                                            $rest = $parts[1] ?? '';
                                            $code = '';
                                            if ($rest !== '' && preg_match('/^(.*?)\s*\((كود[^)]*)\)\s*$/u', $rest, $m)) {
                                                $rest = trim($m[1]);
                                                $code = $m[2];
                                            }
                                        ?>
                                        <span class="block break-words text-[13px] font-bold leading-5 text-slate-900 dark:text-white">{{ $bellText['title'] }}</span>
                                        @if ($who !== '')
                                            <span class="mt-0.5 block break-words text-[11px] font-bold text-slate-600 dark:text-slate-300">{{ $who }}</span>
                                        @endif
                                        @if ($rest !== '')
                                            <span class="block break-words text-[11px] text-slate-500 dark:text-slate-400">يوم {{ $rest }}</span>
                                        @endif
                                        <span class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[10px] text-slate-400 dark:text-slate-500">
                                            @if ($code !== '')
                                                <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono font-bold text-slate-500 dark:bg-white/5 dark:text-slate-400">{{ $code }}</span>
                                            @endif
                                            <span>{{ $n->created_at->locale('ar')->diffForHumans() }}</span>
                                        </span>
                                    </span>
                                    @if ($n->unread())<span class="mt-2 h-2 w-2 shrink-0 rounded-full bg-brand-500" aria-label="جديد"></span>@endif
                                </a>
                            @empty
                                <div class="px-3 py-8 text-center text-sm text-slate-400">مفيش إشعارات لسه</div>
                            @endforelse
                        </div>
                        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-6 bg-gradient-to-t from-white to-transparent dark:from-[#0f1b33]"></div>
                        </div>
                        <a href="{{ route('admin.notifications.index') }}" class="block border-t border-slate-100 px-3 py-2.5 text-center text-sm font-bold text-brand-700 hover:bg-slate-50 dark:border-navy-800 dark:text-brand-300 dark:hover:bg-navy-800/60">عرض كل الإشعارات</a>
                    </div>
                </div>
                <button id="themeToggle" class="icon-btn" aria-label="تبديل الوضع الداكن">
                    <span id="themeIconMoon" data-theme-moon><x-icon name="moon" class="h-5 w-5" /></span>
                    <span id="themeIconSun" data-theme-sun class="hidden"><x-icon name="sun" class="h-5 w-5" /></span>
                </button>
                <a href="{{ route('home') }}" target="_blank" class="btn btn-ghost btn-sm hidden sm:inline-flex"><x-icon name="home" class="h-4 w-4" /> الموقع</a>
                <span class="badge bg-brand-50 text-brand-700 ring-1 ring-brand-100">{{ $me->role_label }}</span>
            </div>
        </header>

        <main id="app-main" class="flex-1 p-4 sm:p-6">
            @include('partials.flash')
            @if (\App\Support\Prescriptions::mode() !== 'on' && ($me->isOwner() || $me->isDoctor()))
                <div class="mb-4 rounded-xl bg-amber-50 p-3 text-sm font-bold text-amber-900 ring-1 ring-amber-200" role="status">وحدة الروشتات {{ \App\Support\Prescriptions::label(\App\Support\Prescriptions::mode()) }} دلوقتي.@if ($me->isOwner()) <a class="underline" href="{{ route('admin.settings.edit') }}#rx-module">تغيير الوضع</a>@endif</div>
            @endif
            @yield('content')
        </main>
    </div>
</div>

<div id="toasts"></div>

<script nonce="{{ request()->attributes->get('csp_nonce') }}">
    const sb = document.getElementById('sidebar');
    const ov = document.getElementById('sidebarOverlay');
    const toggle = () => { sb.classList.toggle('translate-x-full'); ov.classList.toggle('hidden'); };
    document.getElementById('sidebarToggle')?.addEventListener('click', toggle);
    ov?.addEventListener('click', toggle);
</script>
@include('partials.confirm-modal')

{{-- v8: تحذير انتهاء الجلسة --}}
<div id="idleModal" class="modal-backdrop hidden" role="alertdialog" aria-modal="true" aria-label="تنبيه الجلسة">
    <div class="modal-card">
        <div class="flex items-center gap-3">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-amber-50 text-amber-600 ring-1 ring-amber-200"><x-icon name="clock" class="h-5 w-5" /></span>
            <h3 class="font-extrabold">لسه موجود؟</h3>
        </div>
        <p class="mt-3 rounded-xl bg-slate-50 p-3 text-sm leading-6 text-slate-600 dark:bg-navy-800 dark:text-slate-300">شكل الجلسة هتنتهي قريب عشان الأمان. لو بتشتغل دلوقتي دوس "مكمل"، ولو اتسجّل خروجك سجّل دخول تاني (الشغل المفتوح مش محفوظ).</p>
        <button data-idle-ok class="btn btn-primary mt-4 w-full">مكمل شغل</button>
    </div>
</div>
{{-- v8: اختصارات الكيبورد --}}
<div id="shortcutsModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-label="اختصارات الكيبورد">
    <div class="modal-card !max-w-sm">
        <h3 class="font-extrabold">اختصارات الكيبورد</h3>
        <ul class="mt-3 space-y-2 text-sm">
            <li class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2 dark:bg-navy-800"><span>البحث في الحجوزات</span><kbd class="kbd">/</kbd></li>
            <li class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2 dark:bg-navy-800"><span>قفل أي نافذة</span><kbd class="kbd">Esc</kbd></li>
            <li class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2 dark:bg-navy-800"><span>الاختصارات دي</span><kbd class="kbd">؟</kbd></li>
        </ul>
        <button class="btn btn-secondary mt-4 w-full" data-modal-close>قفل</button>
    </div>
</div>
    {{-- نافذة الإضافة/التعديل: صفحات النماذج بتتفتح هنا بدل ما المستخدم يسيب الصفحة --}}
    <div id="m-page" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-label="نموذج">
        <div class="modal-card !max-w-2xl max-h-[92vh] overflow-y-auto" data-page-body></div>
    </div>
</body>
</html>
