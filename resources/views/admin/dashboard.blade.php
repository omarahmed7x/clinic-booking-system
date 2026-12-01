@extends('layouts.admin')
@section('title', 'الحجوزات')

@section('content')
<h1 class="text-2xl font-extrabold">الحجوزات</h1>

<div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    @foreach ([['حجوزات النهاردة', $stats['today'], 'text-brand-700'], ['قيد الانتظار', $stats['pending'], 'text-amber-600'], ['مؤكدة (جاية)', $stats['confirmed'], 'text-emerald-600'], ['ملغية', $stats['cancelled'], 'text-red-600']] as [$l, $n, $c])
        <div class="card !p-5"><div class="text-sm text-slate-500">{{ $l }}</div><div class="mt-1 text-3xl font-extrabold {{ $c }}">{{ $n }}</div></div>
    @endforeach
</div>

<form method="GET" class="card mt-6 grid gap-3 !p-4 sm:grid-cols-2 lg:grid-cols-6">
    <input name="q" value="{{ request('q') }}" placeholder="بحث بالاسم / الموبايل / الكود" class="input lg:col-span-2">
    <select name="doctor" class="input">
        <option value="">كل الأطباء</option>
        @foreach ($doctors as $d)<option value="{{ $d->id }}" @selected(request('doctor') == $d->id)>{{ $d->name }}</option>@endforeach
    </select>
    <select name="status" class="input">
        <option value="">كل الحالات</option>
        @foreach (\App\Models\Appointment::STATUS_LABELS as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
    </select>
    <input type="date" name="date" value="{{ request('date') }}" class="input">
    <div class="flex gap-2">
        <button class="btn btn-primary flex-1">بحث</button>
        <a href="{{ route('admin.dashboard', ['all' => 1]) }}" class="btn btn-outline" title="كل الحجوزات حتى القديمة">الكل</a>
    </div>
</form>

<div class="card mt-6 overflow-x-auto !p-0">
    <table class="w-full text-start text-sm">
        <thead class="bg-slate-50 text-slate-500">
            <tr>@foreach (['الكود', 'المريض', 'الدكتور', 'الموعد', 'الحالة', 'إجراءات'] as $h)<th class="px-4 py-3 text-start font-bold">{{ $h }}</th>@endforeach</tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($appointments as $a)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 font-mono font-bold" dir="ltr">{{ $a->code }}</td>
                    <td class="px-4 py-3">
                        <div class="font-bold">{{ $a->patient_name }}</div>
                        <a dir="ltr" class="text-xs text-slate-500" href="tel:{{ $a->patient_phone }}">{{ $a->patient_phone }}</a>
                        @if ($a->user_id)<div class="text-xs text-brand-700">👤 بحساب</div>@else<div class="text-xs text-slate-400">بدون حساب</div>@endif
                        @if ($a->notes)<div class="text-xs text-slate-400">📝 {{ $a->notes }}</div>@endif
                    </td>
                    <td class="px-4 py-3">{{ $a->doctor->name }}<div class="text-xs text-slate-500">{{ $a->service?->name ?? 'كشف عادي' }}</div></td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $a->date_label }}<div class="font-bold text-brand-700">{{ $a->time_label }}</div></td>
                    <td class="px-4 py-3">
                        @include('partials.status-badge', ['status' => $a->status])
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex flex-wrap gap-1.5">
                            @if ($a->status === 'pending')
                                <form method="POST" action="{{ route('admin.appointments.confirm', $a) }}">@csrf @method('PATCH')<button class="btn btn-primary btn-sm !shadow-none">تأكيد</button></form>
                            @endif
                            @if ($a->status === 'confirmed')
                                <form method="POST" action="{{ route('admin.appointments.complete', $a) }}">@csrf @method('PATCH')<button class="btn btn-outline btn-sm">تم الكشف</button></form>
                            @endif
                            @if (in_array($a->status, ['pending', 'confirmed']))
                                <form method="POST" action="{{ route('admin.appointments.cancel', $a) }}" onsubmit="return confirm('إلغاء الحجز؟')">@csrf @method('PATCH')<button class="btn btn-danger btn-sm">إلغاء</button></form>
                            @endif
                            @if (auth()->user()->isOwner() && $a->user_id)<a class="btn btn-outline btn-sm" href="{{ route('admin.users.show', $a->user_id) }}">الحساب</a>@endif
                            @if (auth()->user()->isOwner())
                                <form method="POST" action="{{ route('admin.appointments.destroy', $a) }}" onsubmit="return confirm('حذف الحجز نهائيًا؟')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">حذف</button></form>
                            @endif
                            <a target="_blank" rel="noopener" class="btn btn-outline btn-sm" href="https://wa.me/20{{ ltrim($a->patient_phone, "0") }}">واتساب</a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-12 text-center text-slate-400">مفيش حجوزات</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $appointments->links() }}</div>
@endsection
