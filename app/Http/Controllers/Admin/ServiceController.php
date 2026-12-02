<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServiceController extends Controller
{
    public function index()
    {
        return view('admin.services.index', ['services' => Service::all()]);
    }

    public function create()
    {
        return view('admin.services.form', ['service' => new Service(['icon' => 'stethoscope', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $service = Service::create($this->validated($request));
        Audit::log('service.created', $service);

        return redirect()->route('admin.services.index')->with('ok', 'تمت إضافة الخدمة');
    }

    public function edit(Service $service)
    {
        return view('admin.services.form', compact('service'));
    }

    public function update(Request $request, Service $service)
    {
        $service->update($this->validated($request));
        Audit::log('service.updated', $service);

        return redirect()->route('admin.services.index')->with('ok', 'تم حفظ التعديلات');
    }

    public function destroy(Service $service)
    {
        Audit::log('service.deleted', $service);
        $service->delete();

        return back()->with('ok', 'تم حذف الخدمة');
    }

    /** الخدمة دي «كشف جديد»؟ (سعرها لكل دكتور) */
    private function isCheckupRequest(Request $request): bool
    {
        $service = $request->route('service');

        return $service instanceof Service && $service->isCheckup();
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'price' => ['nullable', 'integer', 'min:1', Rule::requiredIf(fn () => ! $this->isCheckupRequest($request))],
            'icon' => ['required', Rule::in(array_keys(Service::ICONS))],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        // «كشف جديد» سعره لكل دكتور (مفيش سعر ثابت)، وأي خدمة تانية سعرها واحد بيتحدد هنا
        $data['price'] = $this->isCheckupRequest($request) ? 0 : (int) $data['price'];

        return $data;
    }
}
