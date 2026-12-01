@extends('layouts.account')
@section('title', 'الإشعارات - '.config('clinic.name'))
@section('page_title', 'الإشعارات')
@section('page_subtitle', 'كل التحديثات على حجوزاتك')

@section('page')
    @forelse ($items as $n)
        @php $d = $n->data; @endphp
        <div class="card mb-3 flex items-start gap-4 {{ $unreadIds->contains($n->id) ? 'ring-brand-200 bg-brand-50/40' : '' }}">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl {{ in_array($d['status'] ?? '', ['cancelled', 'rejected'], true) ? 'bg-rose-50 text-rose-500 ring-1 ring-rose-100' : 'bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100' }}">
                <x-icon :name="in_array($d['status'] ?? '', ['cancelled', 'rejected'], true) ? 'x-circle' : 'check-circle'" class="h-5.5 w-5.5" />
            </span>
            <div class="flex-1">
                <p class="text-sm font-bold leading-7 text-slate-800">{{ $d['message'] ?? 'تحديث على حجزك' }}</p>
                <p class="mt-1 text-xs font-semibold text-slate-400">{{ $n->created_at->diffForHumans() }}</p>
            </div>
        </div>
    @empty
        <div class="card py-12 text-center">
            <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-slate-100 text-slate-400"><x-icon name="bell" class="h-8 w-8" /></span>
            <p class="mt-4 font-bold text-slate-500">مفيش إشعارات لسه — أول ما حجزك يتأكد هتلاقيه هنا</p>
        </div>
    @endforelse

    <div class="mt-5">{{ $items->links() }}</div>
@endsection
