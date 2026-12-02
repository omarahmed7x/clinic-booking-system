@extends('layouts.admin')
@section('title', 'النسخ الاحتياطي')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-black text-slate-900 dark:text-white">النسخ الاحتياطي لقاعدة البيانات</h1>
        <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">نسخة كاملة من كل بيانات النظام (حجوزات، أطباء، موظفين، إعدادات، روشتات). نسخة تلقائية يومية 3:00 ص بالـ scheduler مع تنضيف القديم حسب مدة الاحتفاظ في الإعدادات. <b>انقل النسخ لمكان بره السيرفر</b> (تحميل من هنا أو نسخ فولدر storage/app/backups).</p>
    </div>
    <form method="POST" action="{{ route('admin.backups.store') }}">
        @csrf
        <div class="flex flex-wrap items-center gap-4">
            <button class="btn btn-primary"><x-icon name="database" class="h-4 w-4" /> إنشاء نسخة الآن</button>
            <label class="flex cursor-pointer items-center gap-2 text-sm font-bold text-slate-600 dark:text-slate-300">
                <input type="checkbox" name="include_uploads" value="1" class="h-4 w-4 rounded border-slate-300 text-brand-600">
                تضمين الملفات المرفوعة (إيصالات/صور/لوجو) — النتيجة zip بدل json.gz
            </label>
        </div>
    </form>
</div>

<div class="card mt-4 !p-0 overflow-hidden">
    <div class="border-b border-slate-100 px-4 py-3 font-extrabold dark:border-navy-800">النسخ الموجودة على السيرفر</div>
    @forelse ($backups as $b)
        <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-4 py-3 last:border-0 dark:border-navy-800">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300"><x-icon name="database" class="h-5 w-5" /></span>
            <div class="min-w-0 flex-1">
                <div class="truncate font-mono text-sm font-bold" dir="ltr">{{ $b['name'] }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400">{{ $b['modified']->locale('ar')->isoFormat('D MMMM YYYY - h:mm A') }} — {{ number_format($b['size'] / 1024, 1) }} ك.ب</div>
            </div>
            <a href="{{ route('admin.backups.download', $b['name']) }}" class="btn btn-secondary btn-sm"><x-icon name="send" class="h-4 w-4 rotate-180" /> تحميل</a>
            <form method="POST" action="{{ route('admin.backups.destroy', $b['name']) }}" data-confirm="تمسح النسخة دي نهائي؟ مفيش تراجع.">
                @csrf @method('DELETE')
                <button class="btn btn-secondary btn-sm text-rose-600">مسح</button>
            </form>
        </div>
    @empty
        <div class="py-12 text-center text-slate-400">لسه مفيش نسخ — اعمل أول واحدة دلوقتي</div>
    @endforelse
</div>

<div class="card mt-4">
    <h2 class="font-extrabold text-slate-900 dark:text-white">استعادة من نسخة</h2>
    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">ارفع ملف نسخة (.json.gz) نزّلته قبل كده. النظام هياخد <b>نسخة أمان تلقائية</b> من الوضع الحالي قبل ما يبدّل البيانات، فتقدر ترجع لو حصل غلط.</p>
    <form method="POST" action="{{ route('admin.backups.restore') }}" enctype="multipart/form-data" class="mt-3 space-y-3">
        @csrf
        <input type="file" name="backup" accept=".gz,.json.gz" required class="block w-full rounded-xl border border-slate-200 bg-white p-2.5 text-sm file:me-3 file:rounded-lg file:border-0 file:bg-brand-600 file:px-4 file:py-2 file:text-sm file:font-bold file:text-white dark:border-navy-700 dark:bg-navy-900">
        <label class="flex items-start gap-2 text-sm font-semibold text-slate-700 dark:text-slate-300">
            <input type="checkbox" name="confirm" value="1" class="mt-1" required>
            <span>فاهم إن كل البيانات الحالية هتتبدل ببيانات النسخة دي، والصفحة هتسجّل خروجي لو حسابي اتغيّر.</span>
        </label>
        <button class="btn btn-primary bg-rose-600 hover:bg-rose-700">استعادة النسخة</button>
    </form>
</div>
@endsection
