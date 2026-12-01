@extends('layouts.admin')
@section('title', $service->exists ? 'تعديل خدمة' : 'خدمة جديدة')

@section('content')
<h1 class="text-2xl font-extrabold">{{ $service->exists ? 'تعديل: '.$service->name : 'إضافة خدمة' }}</h1>
<form method="POST" action="{{ $service->exists ? route('admin.services.update', $service) : route('admin.services.store') }}" class="card mt-6 max-w-xl space-y-4">
    @csrf
    @if ($service->exists) @method('PUT') @endif
    <div><label class="label">اسم الخدمة</label><input name="name" class="input" value="{{ old('name', $service->name) }}" required>@error('name')<p class="err">{{ $message }}</p>@enderror</div>
    <div><label class="label">الوصف</label><textarea name="description" rows="3" class="input">{{ old('description', $service->description) }}</textarea></div>
    <div class="grid grid-cols-2 gap-4">
        <div><label class="label">السعر (جنيه)</label><input type="number" min="0" name="price" class="input" value="{{ old('price', $service->price ?? 0) }}" required></div>
        <div><label class="label">أيقونة (إيموجي)</label><input name="icon" class="input" value="{{ old('icon', $service->icon) }}" required></div>
    </div>
    <label class="flex items-center gap-2 font-semibold"><input type="checkbox" name="is_active" value="1" class="h-5 w-5 accent-brand-600" @checked(old('is_active', $service->is_active))> ظاهرة في الموقع</label>
    <div class="flex gap-3"><button class="btn btn-primary">حفظ</button><a href="{{ route('admin.services.index') }}" class="btn btn-outline">رجوع</a></div>
</form>
@endsection
