@extends('layouts.admin')
@section('title', $doctor->exists ? 'تعديل دكتور' : 'دكتور جديد')

@section('content')
<h1 class="text-2xl font-extrabold">{{ $doctor->exists ? 'تعديل: '.$doctor->name : 'إضافة دكتور' }}</h1>

<form method="POST" action="{{ $doctor->exists ? route('admin.doctors.update', $doctor) : route('admin.doctors.store') }}" class="mt-6 max-w-3xl space-y-6">
    @csrf
    @if ($doctor->exists) @method('PUT') @endif

    <div class="card grid gap-4 sm:grid-cols-2">
        <div><label class="label">الاسم</label><input name="name" class="input" value="{{ old('name', $doctor->name) }}" required>@error('name')<p class="err">{{ $message }}</p>@enderror</div>
        <div><label class="label">التخصص</label><input name="specialty" class="input" value="{{ old('specialty', $doctor->specialty) }}" required>@error('specialty')<p class="err">{{ $message }}</p>@enderror</div>
        <div class="sm:col-span-2"><label class="label">نبذة</label><textarea name="bio" rows="3" class="input">{{ old('bio', $doctor->bio) }}</textarea></div>
        <div><label class="label">سعر الكشف (جنيه)</label><input type="number" min="0" name="fee" class="input" value="{{ old('fee', $doctor->fee ?? 0) }}" required></div>
        <div><label class="label">مدة الموعد (دقيقة)</label><input type="number" min="10" max="120" name="slot_minutes" class="input" value="{{ old('slot_minutes', $doctor->slot_minutes) }}" required></div>
        <div><label class="label">لون الأفاتار</label><input type="color" name="color" class="h-11 w-24 cursor-pointer rounded-lg border border-slate-300" value="{{ old('color', $doctor->color) }}"></div>
        <label class="flex items-center gap-2 self-end pb-2 font-semibold"><input type="checkbox" name="is_active" value="1" class="h-5 w-5 accent-brand-600" @checked(old('is_active', $doctor->is_active))> ظاهر في الموقع</label>
    </div>

    <div class="card">
        <h2 class="mb-1 text-lg font-extrabold">ساعات العمل</h2>
        <p class="mb-4 text-sm text-slate-500">المواعيد المتاحة بتتحسب تلقائيًا من هنا. علّم "إجازة" لو الدكتور مش موجود اليوم ده.</p>
        <div class="space-y-3">
            @foreach (\App\Models\WorkingHour::DAYS as $day => $label)
                @php $h = old("hours.$day", $hours[$day]); @endphp
                <div class="flex flex-wrap items-center gap-3 rounded-xl bg-slate-50 p-3">
                    <div class="w-24 font-bold">{{ $label }}</div>
                    <input type="time" name="hours[{{ $day }}][start_time]" value="{{ $h['start_time'] ?? '' }}" class="input !w-auto" dir="ltr">
                    <span class="text-slate-400">إلى</span>
                    <input type="time" name="hours[{{ $day }}][end_time]" value="{{ $h['end_time'] ?? '' }}" class="input !w-auto" dir="ltr">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="hours[{{ $day }}][is_off]" value="1" class="accent-brand-600" @checked(! empty($h['is_off']))> إجازة</label>
                </div>
            @endforeach
        </div>
    </div>

    <div class="flex gap-3">
        <button class="btn btn-primary">حفظ</button>
        <a href="{{ route('admin.doctors.index') }}" class="btn btn-outline">رجوع</a>
    </div>
</form>
@endsection
