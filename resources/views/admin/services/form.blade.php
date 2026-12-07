@extends('layouts.admin')
@section('title', $service->exists ? 'تعديل خدمة' : 'خدمة جديدة')

@section('content')
<form method="POST" action="{{ $service->exists ? route('admin.services.update', $service) : route('admin.services.store') }}" class="card max-w-2xl space-y-4">
    @csrf
    @if ($service->exists) @method('PUT') @endif
    <div><label class="label" for="f-name">اسم الخدمة</label><input id="f-name" name="name" class="input" value="{{ old('name', $service->name) }}" required>@error('name')<p class="err">{{ $message }}</p>@enderror</div>
    <div><label class="label" for="f-description">الوصف</label><textarea id="f-description" name="description" rows="3" class="input">{{ old('description', $service->description) }}</textarea>@error('description')<p class="err">{{ $message }}</p>@enderror</div>

    {{-- v53: التصنيف والخدمة الرئيسية (اختياريين — العيادة مش مجبرة تنشئ خدمات فرعية) --}}
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label class="label" for="f-category">تصنيف الخدمة (اختياري)</label>
            <input id="f-category" name="category" list="f-categories" class="input" value="{{ old('category', $service->category) }}" placeholder="مثال: تحاليل وأشعة">
            <datalist id="f-categories">
                @foreach ($categories as $c)<option value="{{ $c }}"></option>@endforeach
            </datalist>
            <p class="mt-1 text-xs text-slate-400">الخدمات اللي بنفس التصنيف بتظهر مع بعض في قايمة الحجز.</p>
            @error('category')<p class="err">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="f-parent">خدمة رئيسية (لو دي خدمة فرعية)</label>
            <select id="f-parent" name="parent_id" class="input">
                <option value="">— خدمة مستقلة —</option>
                @foreach ($parents as $p)<option value="{{ $p->id }}" @selected((string) old('parent_id', $service->parent_id) === (string) $p->id)>{{ $p->name }}</option>@endforeach
            </select>
            <p class="mt-1 text-xs text-slate-400">مثال: «تحاليل دم» تحت «تحاليل وأشعة». الخدمة الرئيسية نفسها مش بتتحجز، اللي بتتحجز هي الفرعية.</p>
            @error('parent_id')<p class="err">{{ $message }}</p>@enderror
        </div>
    </div>

    {{-- السعر --}}
    @if ($service->exists && $service->isCheckup())
        <div class="rounded-xl bg-slate-50 p-3 dark:bg-navy-800">
            <div class="mb-1 text-sm font-bold text-slate-700 dark:text-slate-200">سعر «كشف جديد» بيتحدد لكل دكتور</div>
            <p class="mb-2 text-xs leading-6 text-slate-500">مفيش سعر ثابت للكشف الجديد. السعر بيتاخد من سعر كشف كل دكتور، وتقدر تغيّره من صفحة الدكتور أو من قايمة مقدمي الخدمة تحت.</p>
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
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="f-price">السعر ({{ \App\Models\Setting::get('currency', 'جنيه') }})</label>
                <input type="number" min="0" id="f-price" name="price" class="input" value="{{ old('price', $service->price_set ? $service->price : '') }}" placeholder="سيبه فاضي لو السعر مش محدد">
                @error('price')<p class="err">{{ $message }}</p>@enderror
                <label class="mt-2 flex items-center gap-2 text-sm font-semibold"><input type="hidden" name="price_set" value="0"><input type="checkbox" name="price_set" value="1" class="h-5 w-5 accent-brand-600" @checked(old('price_set', $service->exists ? $service->price_set : true))> السعر محدد (شيل العلامة لو السعر لسه مش متحدد)</label>
                <p class="mt-1 text-xs text-slate-400">«غير محدد» ≠ «مجاني»: المجاني سعره 0، وغير المحدد معناه إن العيادة لسه ما حددتش.</p>
            </div>
            <div>
                <label class="label" for="f-duration">مدة الخدمة (دقيقة)</label>
                <input type="number" min="5" max="240" id="f-duration" name="duration_minutes" class="input" value="{{ old('duration_minutes', $service->duration_minutes) }}" placeholder="{{ __('اختياري — الافتراضي مدة موعد الدكتور') }}">
                @error('duration_minutes')<p class="err">{{ $message }}</p>@enderror
                <p class="mt-1 text-xs text-slate-400">المدة بتأثر على المواعيد المتاحة. لو سيبتها فاضية بياخد مدة موعد الدكتور.</p>
            </div>
        </div>
    @endif

    {{-- وضع الحجز --}}
    <div class="rounded-xl border border-slate-200 p-3 dark:border-navy-700">
        <div class="mb-2 text-sm font-bold text-slate-700 dark:text-slate-200">طريقة الحجز</div>
        <div class="space-y-2">
            <label class="flex items-center gap-2 text-sm font-semibold"><input type="hidden" name="requires_specialty" value="0"><input type="checkbox" name="requires_specialty" value="1" class="h-5 w-5 accent-brand-600" @checked(old('requires_specialty', $service->exists ? $service->requires_specialty : false))> الخدمة بتطلب اختيار تخصص</label>
            <label class="flex items-center gap-2 text-sm font-semibold"><input type="hidden" name="requires_doctor" value="0"><input type="checkbox" name="requires_doctor" value="1" class="h-5 w-5 accent-brand-600" @checked(old('requires_doctor', $service->exists ? $service->requires_doctor : true))> الخدمة بتطلب اختيار دكتور / مقدم خدمة</label>
            <label class="flex items-center gap-2 text-sm font-semibold"><input type="hidden" name="is_reexam" value="0"><input type="checkbox" name="is_reexam" value="1" class="h-5 w-5 accent-brand-600" @checked(old('is_reexam', $service->exists ? $service->is_reexam : false))> دي خدمة «إعادة كشف» (بتطلب كود الكشف السابق)</label>
        </div>
        <p class="mt-2 text-xs leading-6 text-slate-500">الأربع أنماط كلها متاحة: تخصص + دكتور، تخصص بس، دكتور بس، ولا واحد فيهم (زي تحاليل بتتعمل في العيادة من غير دكتور).</p>
    </div>

    {{-- التخصصات المرتبطة --}}
    <div>
        <label class="label">التخصصات المرتبطة بالخدمة (اختياري)</label>
        <div class="grid gap-2 sm:grid-cols-2">
            @foreach ($specialties as $sp)
                <label class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold dark:border-navy-700">
                    <input type="checkbox" name="specialty_ids[]" value="{{ $sp->id }}" class="h-5 w-5 accent-brand-600" @checked(in_array($sp->id, old('specialty_ids', $selectedSpecialties), false))>
                    <span>{{ $sp->name }}</span>
                    @unless ($sp->is_active)<span class="badge bg-slate-100 text-slate-500">مقفول</span>@endunless
                </label>
            @endforeach
        </div>
        <p class="mt-1 text-xs text-slate-400">مفيش اختيار = الخدمة متاحة لكل التخصصات. لو الخدمة مش بتطلب تخصص أصلًا، الاختيار ده بيتجاهل.</p>
        @error('specialty_ids')<p class="err">{{ $message }}</p>@enderror
    </div>

    {{-- مين بيقدّم الخدمة وبكام وفي قد إيه --}}
    <div>
        <label class="label">مقدمو الخدمة (اللي يقدّموها فعلاً)</label>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[26rem] text-xs">
                <thead><tr class="text-[11px] font-bold text-slate-400">
                    <th class="pb-1 text-start">مقدّم الخدمة</th><th class="pb-1">يقدّمها</th><th class="pb-1">سعر مخصوص</th><th class="pb-1">مدة مخصوصة</th>
                </tr></thead>
                <tbody>
                    @forelse ($providers as $pr)
                        @php $sel = $selectedProviders[$pr->id] ?? null; @endphp
                        <tr class="border-t border-slate-200/70 dark:border-navy-700">
                            <td class="py-1.5 font-bold text-slate-700 dark:text-slate-200">
                                {{ $pr->name }}
                                <span class="block text-[11px] font-semibold text-slate-400">{{ $pr->typeLabel() }}{{ $pr->is_active ? '' : ' · موقوف' }}</span>
                            </td>
                            <td class="py-1.5 text-center"><input type="checkbox" name="provider_ids[]" value="{{ $pr->id }}" class="h-5 w-5 accent-brand-600" @checked($sel !== null)></td>
                            <td class="py-1.5 text-center"><input type="number" min="0" name="provider_price[{{ $pr->id }}]" class="input !w-24 !px-2 text-center" value="{{ $sel['price'] ?? '' }}" placeholder="{{ $service->exists ? '' : '' }}"></td>
                            <td class="py-1.5 text-center"><input type="number" min="5" max="240" name="provider_duration[{{ $pr->id }}]" class="input !w-20 !px-2 text-center" value="{{ $sel['duration'] ?? '' }}" placeholder=""></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-2 text-center text-slate-400">مفيش مقدمي خدمة مسجلين.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="mt-1 text-xs text-slate-400">سيب السعر أو المدة فاضيين عشان ياخد الافتراضي. لو الخدمة مش بتطلب دكتور، الحجز بيتسجّل على «وحدة العيادة» تلقائيًا.</p>
        @error('provider_ids')<p class="err">{{ $message }}</p>@enderror
        @error('provider_price')<p class="err">{{ $message }}</p>@enderror
    </div>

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
    <label class="flex items-center gap-2 font-semibold"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="h-5 w-5 accent-brand-600" @checked(old('is_active', $service->exists ? $service->is_active : true))> ظاهرة في الموقع</label>
    <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4 dark:border-navy-800"><button class="btn btn-primary"><x-icon name="check" class="h-5 w-5" /> حفظ</button><a href="{{ route('admin.services.index') }}" class="btn btn-secondary">إغلاق</a></div>
</form>
@endsection
