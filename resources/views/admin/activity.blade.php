@extends('layouts.admin')
@section('title', 'سجل النشاط')

@section('content')
<form method="GET" class="mb-5 flex flex-wrap items-center gap-3">
    <select name="action" class="input !w-auto">
        <option value="">كل الأحداث</option>
        @foreach ($labels as $k => $v)<option value="{{ $k }}" @selected(request('action') === $k)>{{ $v }}</option>@endforeach
    </select>
    <button class="btn btn-primary btn-sm">فلتر</button>
    <p class="text-xs text-slate-500">السجل بيسجّل مين عمل إيه وإمتى بس. مفيهوش كلمات سر ولا أرقام موبايل ولا ملاحظات.</p>
</form>
<div class="card overflow-hidden !p-0">
    <div class="overflow-x-auto">
    <table class="table-base">
        <thead><tr><th>الوقت</th><th>الحدث</th><th>المستخدم</th><th>العنصر</th><th>IP</th></tr></thead>
        <tbody>
        @forelse ($logs as $l)
            <tr>
                <td class="whitespace-nowrap text-xs text-slate-500" dir="ltr">{{ \Illuminate\Support\Carbon::parse($l->created_at)->format('Y-m-d H:i') }}</td>
                <td class="font-bold">{{ $labels[$l->action] ?? $l->action }}</td>
                <td dir="ltr" class="text-end">{{ $l->actor_label ?? '-' }}</td>
                <td class="text-xs text-slate-500">{{ $l->subject_type ? $l->subject_type.' #'.$l->subject_id : '-' }}</td>
                <td class="text-xs text-slate-400" dir="ltr">{{ $l->ip }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="!py-14 text-center text-slate-400">مفيش أحداث لسه</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
