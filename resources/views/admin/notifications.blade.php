@extends('layouts.admin')
@section('title', 'الإشعارات')

@section('content')
<div class="flex items-center justify-between gap-3">
    <h1 class="text-xl font-black text-slate-900 dark:text-white">الإشعارات</h1>
    @if (auth('staff')->user()->unreadNotifications()->exists())
        <form method="POST" action="{{ route('admin.notifications.read-all') }}">
            @csrf
            <button class="btn btn-secondary btn-sm">تعليم الكل كمقروء</button>
        </form>
    @endif
</div>

<div class="card mt-4 !p-0 overflow-hidden">
    @forelse ($items as $n)
        <a href="{{ route('admin.notifications.open', $n->id) }}" class="flex items-start gap-3 border-b border-slate-100 px-4 py-3 transition last:border-0 hover:bg-slate-50 dark:border-navy-800 dark:hover:bg-navy-800/60 {{ $n->unread() ? 'bg-brand-50/50 dark:bg-brand-500/5' : '' }}">
            <span class="mt-1 grid h-9 w-9 shrink-0 place-items-center rounded-xl {{ $n->unread() ? 'bg-brand-100 text-brand-700 dark:bg-brand-500/20 dark:text-brand-300' : 'bg-slate-100 text-slate-400 dark:bg-navy-800 dark:text-slate-500' }}"><x-icon name="bell" class="h-5 w-5" /></span>
            <span class="min-w-0 flex-1">
                @php($nText = \App\Support\BellText::for($n, auth('staff')->user()))
                <span class="block font-bold text-slate-900 dark:text-white">{{ $nText['title'] }}</span>
                <span class="block text-sm text-slate-500 dark:text-slate-400">{{ $nText['body'] }}</span>
                <span class="mt-0.5 block text-xs text-slate-400 dark:text-slate-500">{{ $n->created_at->locale('ar')->diffForHumans() }}</span>
            </span>
            @if ($n->unread())<span class="mt-2 h-2.5 w-2.5 shrink-0 rounded-full bg-brand-500" title="جديد"></span>@endif
        </a>
    @empty
        <div class="py-14 text-center text-slate-400">مفيش إشعارات لسه</div>
    @endforelse
</div>

<div class="mt-4">{{ $items->links() }}</div>
@endsection
