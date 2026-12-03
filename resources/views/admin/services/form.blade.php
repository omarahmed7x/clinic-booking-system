@extends('layouts.admin')
@section('title', $service->exists ? 'تعديل خدمة' : 'خدمة جديدة')

@section('content')
<form method="POST" action="{{ $service->exists ? route('admin.services.update', $service) : route('admin.services.store') }}" class="card max-w-2xl space-y-4">
    @csrf
    @if ($service->exists) @method('PUT') @endif
    <div><label class="label" for="f-name">اسم الخدمة</label><input id="f-name" name="name" class="input" value="{{ old('name', $service->name) }}" required>@error('name')<p class="err">{{ $message }}</p>@enderror</div>
    <div><label class="label" for="f-description">الوصف</label><textarea id="f-description" name="description" rows="3" class="input">{{ old('description', $service->description) }}</textarea>@error('description')<p class="err">{{ $message }}</p>@enderror</div>
    @if ($service->exists && $service->isCheckup())
        <div class="rounded-xl bg-slate-50 p-3 dark:bg-navy-800">
            <div class="mb-1 text-sm font-bold text-slate-700 dark:text-slate-200">سعر «كشف جديد» بيتحدد لكل دكتور</div>
            <p class="mb-2 text-xs leading-6 text-slate-500">مفيش سعر ثابت للكشف الجديد. السعر بيتاخد من سعر كشف كل دكتور، وتقدر تغيّره من صفحة الدكتور.</p>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[16rem] text-xs">
                    <thead><tr class="text-[11px] font-bold text-slate-400"><th class="pb-1 text-start">الدكتور</th><th class="pb-1 text-end">سعر الكشف</th></tr></thead>
                    <tbody>
                        @forelse (\App\Models\Doctor::orderBy('name')->get(['id', 'name', 'fee']) as $doc)
                            <tr class="border-t border-slate-200/70 dark:border-navy-700">
                                <td class="py-1.5 font-bold text-slate-700 dark:text-slate-200">{{ $doc->name }}</td>
                                <td class="py-1.5 text-end font-black text-brand-700 dark:text-brand-300">{{ number_format((float) $doc->fee, 0) }} جنيه</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="py-2 text-center text-slate-400">مفيش أطباء مسجلين.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div>
            <label class="label" for="f-price">السعر (جنيه)</label>
            <input type="number" min="1" id="f-price" name="price" class="input" value="{{ old('price', $service->price ?? '') }}" required>
            @error('price')<p class="err">{{ $message }}</p>@enderror
            <p class="mt-1 text-xs text-slate-400">السعر ده بيظهر على الموقع وفي الحجز، وأي تعديل هنا بيتطبّق فورًا.</p>
        </div>
    @endif
    <div>
        <label class="label">الأيقونة</label>
        @php $cur = old('icon', $service->icon ?: 'stethoscope'); @endphp
        <div class="grid grid-cols-4 gap-2 sm:grid-cols-6">
            @foreach (\App\Models\Service::ICONS as $key => $label)
                <label class="cursor-pointer" title="{{ $label }}">
                    <input type="radio" name="icon" value="{{ $key }}" class="peer peer-toggle" @checked($cur === $key)>
                    <span class="flex flex-col items-center gap-1 rounded-xl border border-slate-200 bg-white p-2.5 text-center text-[11px] font-semibold text-slate-500 transition peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400 hover:border-slate-300">
                        <x-icon :name="$key" class="h-6 w-6" /> <span class="leading-tight">{{ $label }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        @error('icon')<p class="err">{{ $message }}</p>@enderror
    </div>
    <label class="flex items-center gap-2 font-semibold"><input type="checkbox" name="is_active" value="1" class="h-5 w-5 accent-brand-600" @checked(old('is_active', $service->exists ? $service->is_active : true))> ظاهرة في الموقع</label>
    <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4 dark:border-navy-800"><button class="btn btn-primary"><x-icon name="check" class="h-5 w-5" /> حفظ</button><a href="{{ route('admin.services.index') }}" class="btn btn-secondary">إغلاق</a></div>
</form>
@endsection
