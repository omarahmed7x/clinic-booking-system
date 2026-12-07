<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\Specialty;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SpecialtyController extends Controller
{
    public function index()
    {
        return view('admin.specialties.index', [
            'specialties' => Specialty::withCount('allDoctors')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.specialties.form', ['specialty' => new Specialty(['icon' => 'stethoscope', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $s = Specialty::create($this->validated($request));
        Audit::log('specialty.created', $s);

        return redirect()->route('admin.specialties.index')->with('ok', 'تمت إضافة التخصص');
    }

    public function edit(Specialty $specialty)
    {
        return view('admin.specialties.form', compact('specialty'));
    }

    public function update(Request $request, Specialty $specialty)
    {
        $specialty->update($this->validated($request, $specialty));
        // اسم التخصص النصي المنسوخ عند الدكاترة يتحدّث
        $specialty->doctors()->update(['specialty' => $specialty->name]);
        Audit::log('specialty.updated', $specialty);

        return redirect()->route('admin.specialties.index')->with('ok', 'تم حفظ التعديلات');
    }

    public function destroy(Specialty $specialty)
    {
        // v53: مينفعش نحذف تخصص عليه دكاترة، أو مرتبط بخدمات، أو عليه حجوزات قديمة.
        // التعطيل هو البديل الآمن (بيختفي من الحجز وتاريخ الحجوزات بيفضل زي ما هو).
        if ($specialty->allDoctors()->exists()) {
            return back()->with('info', 'مينفعش تحذف تخصص فيه دكاترة. اقفل التخصص بدل الحذف أو انقل الدكاترة لتخصص تاني الأول.');
        }
        if ($specialty->services()->exists()) {
            return back()->with('info', 'التخصص ده مربوط بخدمات. افصله من الخدمات الأول أو اقفله بدل الحذف.');
        }
        if ($specialty->appointments()->exists()) {
            return back()->with('info', 'التخصص ده عليه حجوزات قديمة، فمينفعش يتحذف. اقفله بدل الحذف عشان تاريخ الحجوزات يفضل زي ما هو.');
        }
        Audit::log('specialty.deleted', $specialty);
        $specialty->delete();

        return back()->with('ok', 'تم حذف التخصص');
    }

    private function validated(Request $request, ?Specialty $current = null): array
    {
        // v37: التعديل بيطلب بس الحقول اللي في الفورم، والباقي بيفضل زي ما هو
        $editing = $current !== null;
        $data = $request->validate([
            'name' => [$editing ? 'nullable' : 'required', 'string', 'max:80', Rule::unique('specialties', 'name')->ignore($current?->id)],
            'description' => 'nullable|string|max:255',
            'icon' => [$editing ? 'nullable' : 'required', Rule::in(array_keys(Service::ICONS))],
        ], ['name.unique' => 'التخصص ده موجود قبل كده.']);
        $data = collect($data)->filter(fn ($v, $k) => $request->has($k))->all();
        if (! $editing || $request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }

        return $data;
    }
}
