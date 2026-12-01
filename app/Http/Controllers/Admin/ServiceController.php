<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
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
        \App\Support\Audit::log('service.created', $service);

        return redirect()->route('admin.services.index')->with('ok', 'تمت إضافة الخدمة');
    }

    public function edit(Service $service)
    {
        return view('admin.services.form', compact('service'));
    }

    public function update(Request $request, Service $service)
    {
        $service->update($this->validated($request));
        \App\Support\Audit::log('service.updated', $service);

        return redirect()->route('admin.services.index')->with('ok', 'تم حفظ التعديلات');
    }

    public function destroy(Service $service)
    {
        \App\Support\Audit::log('service.deleted', $service);
        $service->delete();

        return back()->with('ok', 'تم حذف الخدمة');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'price' => 'required|integer|min:0',
            'icon' => ['required', Rule::in(array_keys(Service::ICONS))],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
