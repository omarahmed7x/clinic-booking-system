@extends('layouts.account')
@section('title', 'الإشعارات - '.config('clinic.name'))
@section('account')
<h1 class="text-2xl font-extrabold">الإشعارات</h1>
<div class="mt-5 space-y-3">
    @forelse ($items as $n)
        <div class="card !p-5 {{ $unreadIds->contains($n->id) ? 'ring-2 ring-brand-500' : '' }}">
            <div class="flex items-center justify-between gap-3">
                <div class="font-extrabold">{{ $n->data['title'] ?? 'إشعار' }}</div>
                <div class="shrink-0 text-xs text-slate-400">{{ $n->created_at->locale('ar')->diffForHumans() }}</div>
            </div>
            <p class="mt-2 text-sm leading-7 text-slate-600">{{ $n->data['body'] ?? '' }}</p>
        </div>
    @empty
        <div class="card text-center text-slate-500">مفيش إشعارات لسه.</div>
    @endforelse
</div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection
