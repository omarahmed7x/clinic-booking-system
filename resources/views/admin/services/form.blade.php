@extends('layouts.admin')
@section('title', $service->exists ? 'تعديل خدمة' : 'خدمة جديدة')

@section('content')
<form method="POST" action="{{ $service->exists ? route('admin.services.update', $service) : route('admin.services.store') }}" class="card max-w-xl space-y-4">
    @csrf
    @if ($service->exists) @method('PUT') @endif
    <div><label class="label" for="f-name">اسم الخدمة</label><input id="f-name" name="name" class="input" value="{{ old('name', $service->name) }}" required>@error('name')<p class="err">{{ $message }}</p>@enderror</div>
    <div><label class="label" for="f-description">الوصف</label><textarea id="f-description" name="description" rows="3" class="input">{{ old('description', $service->description) }}</textarea>@error('description')<p class="err">{{ $message }}</p>@enderror</div>
    <div><label class="label" for="f-price">السعر (جنيه)</label><input type="number" min="0" id="f-price" name="price" class="input" value="{{ old('price', $service->price ?? 0) }}" required>@error('price')<p class="err">{{ $message }}</p>@enderror</div>
    <div>
        <label class="label">الأيقونة</label>
        @php $cur = old('icon', $service->icon ?: 'stethoscope'); @endphp
        <div class="grid grid-cols-4 gap-2 sm:grid-cols-6">
            @foreach (\App\Models\Service::ICONS as $key => $label)
                <label class="cursor-pointer" title="{{ $label }}">
                    <input type="radio" name="icon" value="{{ $key }}" class="peer sr-only" @checked($cur === $key)>
                    <span class="flex flex-col items-center gap-1 rounded-xl border border-slate-200 bg-white p-2.5 text-center text-[11px] font-semibold text-slate-500 transition peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400 hover:border-slate-300">
                        <x-icon :name="$key" class="h-6 w-6" /> <span class="leading-tight">{{ $label }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        @error('icon')<p class="err">{{ $message }}</p>@enderror
    </div>
    <label class="flex items-center gap-2 font-semibold"><input type="checkbox" name="is_active" value="1" class="h-5 w-5 accent-brand-600" @checked(old('is_active', $service->exists ? $service->is_active : true))> ظاهرة في الموقع</label>
    <div class="flex gap-3"><button class="btn btn-primary"><x-icon name="check" class="h-5 w-5" /> حفظ</button><a href="{{ route('admin.services.index') }}" class="btn btn-secondary">رجوع</a></div>
</form>
@endsection
