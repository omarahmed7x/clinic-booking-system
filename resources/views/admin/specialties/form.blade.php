@extends('layouts.admin')
@section('title', $specialty->exists ? 'تعديل تخصص' : 'تخصص جديد')

@section('content')
<form method="POST" action="{{ $specialty->exists ? route('admin.specialties.update', $specialty) : route('admin.specialties.store') }}" class="card max-w-2xl space-y-4">
    @csrf
    @if ($specialty->exists) @method('PUT') @endif
    <div><label class="label" for="f-name">اسم التخصص</label><input id="f-name" name="name" class="input" value="{{ old('name', $specialty->name) }}" required>@error('name')<p class="err">{{ $message }}</p>@enderror</div>
    <div><label class="label" for="f-description">الوصف (اختياري)</label><textarea id="f-description" name="description" rows="2" class="input">{{ old('description', $specialty->description) }}</textarea>@error('description')<p class="err">{{ $message }}</p>@enderror</div>
    <div>
        <label class="label">الأيقونة</label>
        @php $cur = old('icon', $specialty->icon ?: 'stethoscope'); @endphp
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
    <label class="flex items-center gap-2 font-semibold"><input type="checkbox" name="is_active" value="1" class="h-5 w-5 accent-brand-600" @checked(old('is_active', $specialty->exists ? $specialty->is_active : true))> ظاهر في الموقع</label>
    <div class="flex gap-3"><button class="btn btn-primary"><x-icon name="check" class="h-5 w-5" /> حفظ</button><a href="{{ route('admin.specialties.index') }}" class="btn btn-secondary">رجوع</a></div>
</form>
@endsection
