<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index()
    {
        return view('admin.services.index', ['services' => Service::all()]);
    }

    public function create()
    {
        return view('admin.services.form', ['service' => new Service(['icon' => '🩺', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        Service::create($this->validated($request));

        return redirect()->route('admin.services.index')->with('ok', 'تمت إضافة الخدمة');
    }

    public function edit(Service $service)
    {
        return view('admin.services.form', compact('service'));
    }

    public function update(Request $request, Service $service)
    {
        $service->update($this->validated($request));

        return redirect()->route('admin.services.index')->with('ok', 'تم حفظ التعديلات');
    }

    public function destroy(Service $service)
    {
        $service->delete();

        return back()->with('ok', 'تم حذف الخدمة');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'price' => 'required|integer|min:0',
            'icon' => 'required|string|max:10',
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
