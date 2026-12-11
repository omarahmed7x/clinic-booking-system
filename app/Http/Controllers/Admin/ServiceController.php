<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\Service;
use App\Models\Specialty;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ServiceController extends Controller
{
    public function index()
    {
        return view('admin.services.index', [
            'services' => Service::with(['parent:id,name', 'specialties:id,name', 'providers:id,name'])
                ->withCount('children')
                ->orderBy('category')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.services.form', [
            'service' => new Service(['icon' => 'stethoscope', 'is_active' => true, 'requires_specialty' => false, 'requires_doctor' => true, 'price_set' => true]),
            'specialties' => Specialty::orderBy('name')->get(['id', 'name', 'is_active']),
            'parents' => Service::whereNull('parent_id')->orderBy('name')->get(['id', 'name']),
            'categories' => Service::whereNotNull('category')->orderBy('category')->pluck('category')->unique()->values(),
            'providers' => Doctor::orderBy('name')->get(['id', 'name', 'provider_type', 'fee', 'slot_minutes', 'is_active']),
            'selectedSpecialties' => [],
            'selectedProviders' => [],
        ]);
    }

    public function edit(Service $service)
    {
        $service->load(['specialties:id,name', 'providers']);

        return view('admin.services.form', [
            'service' => $service,
            'specialties' => Specialty::orderBy('name')->get(['id', 'name', 'is_active']),
            'parents' => Service::whereNull('parent_id')->whereKeyNot($service->id)->orderBy('name')->get(['id', 'name']),
            'categories' => Service::whereNotNull('category')->orderBy('category')->pluck('category')->unique()->values(),
            'providers' => Doctor::orderBy('name')->get(['id', 'name', 'provider_type', 'fee', 'slot_minutes', 'is_active']),
            'selectedSpecialties' => $service->specialties->pluck('id')->all(),
            'selectedProviders' => $service->providers->mapWithKeys(fn ($p) => [$p->id => [
                'price' => $p->pivot->price, 'duration' => $p->pivot->duration_minutes, 'active' => (bool) $p->pivot->is_active,
            ]])->all(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $service = Service::create($this->only($data));
        $this->syncLinks($service, $data);
        Audit::log('service.created', $service);

        return redirect()->route('admin.services.index')->with('ok', 'تمت إضافة الخدمة');
    }

    public function update(Request $request, Service $service)
    {
        $data = $this->validated($request, $service);
        $service->update($this->only($data, $service));
        $this->syncLinks($service, $data);
        Audit::log('service.updated', $service);

        return redirect()->route('admin.services.index')->with('ok', 'تم حفظ التعديلات');
    }

    public function destroy(Service $service)
    {
        // A service with appointments (patient history) or with sub-services cannot be deleted; disabling it is the alternative
        if ($service->appointments()->exists()) {
            return back()->with('info', 'الخدمة دي عليها حجوزات قديمة، مينفعش تتحذف. اقفل «ظاهرة في الموقع» بدل الحذف عشان تاريخ الحجوزات يفضل زي ما هو.');
        }
        if ($service->children()->exists()) {
            return back()->with('info', 'الخدمة دي فيها خدمات فرعية. انقل الخدمات الفرعية أو احذفها الأول.');
        }
        Audit::log('service.deleted', $service);
        $service->delete();

        return back()->with('ok', 'تم حذف الخدمة');
    }

    /** Is this service a new examination? (its price is per doctor) */
    private function isCheckupRequest(Request $request, ?Service $current = null): bool
    {
        $service = $current ?? $request->route('service');

        return $service instanceof Service && $service->isCheckup();
    }

    private function validated(Request $request, ?Service $current = null): array
    {
        // v37: on edit only the fields the form shows are required. Any field missing from the request keeps its value
        $editing = $current !== null;
        $data = $request->validate([
            'name' => [$editing ? 'nullable' : 'required', 'string', 'max:100'],
            'description' => 'nullable|string|max:500',
            'category' => 'nullable|string|max:60',
            'parent_id' => ['nullable', 'integer', Rule::exists('services', 'id')->whereNull('parent_id'), Rule::notIn([$current?->id])],
            'price' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'icon' => [$editing ? 'nullable' : 'required', Rule::in(array_keys(Service::ICONS))],
            'duration_minutes' => 'nullable|integer|min:5|max:240',
            'specialty_ids' => 'nullable|array',
            'specialty_ids.*' => 'integer|exists:specialties,id',
            'provider_ids' => 'nullable|array',
            'provider_ids.*' => 'integer|exists:doctors,id',
            'provider_price' => 'nullable|array',
            'provider_price.*' => 'nullable|integer|min:0|max:1000000',
            'provider_duration' => 'nullable|array',
            'provider_duration.*' => 'nullable|integer|min:5|max:240',
        ], [
            'parent_id.not_in' => 'الخدمة مش ممكن تبقى فرعية من نفسها.',
            'parent_id.exists' => 'الخدمة الرئيسية المختارة مش موجودة.',
        ]);

        $isCheckup = $this->isCheckupRequest($request, $current);
        $data = collect($data)->filter(fn ($v, $k) => $request->has($k))->all();
        if (! $editing || $request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }
        if (! $editing || $request->has('requires_specialty')) {
            $data['requires_specialty'] = $request->boolean('requires_specialty');
        }
        if (! $editing || $request->has('requires_doctor')) {
            $data['requires_doctor'] = $request->boolean('requires_doctor');
        }
        if (! $editing || $request->has('is_reexam')) {
            $data['is_reexam'] = $request->boolean('is_reexam');
        }

        // A new examination is priced per doctor (there is no fixed price), and any other service can have no price or be free
        if ($isCheckup) {
            $data['price'] = 0;
            $data['price_set'] = false;
        } elseif ($request->has('price_set') || ! $editing) {
            $set = $request->boolean('price_set');
            $data['price_set'] = $set;
            $data['price'] = $set ? (int) ($data['price'] ?? 0) : 0;
        }

        // Linking a provider who is not qualified for the service's specialties is not allowed
        $specialtyIds = array_map('intval', (array) ($data['specialty_ids'] ?? ($editing ? $current->specialties()->pluck('specialties.id')->all() : [])));
        if ($specialtyIds) {
            foreach (array_map('intval', (array) ($data['provider_ids'] ?? [])) as $pid) {
                $provider = Doctor::with('specialties:id')->find($pid);
                if ($provider && ! collect($specialtyIds)->contains(fn ($sid) => $provider->hasSpecialty($sid))) {
                    throw ValidationException::withMessages([
                        'provider_ids' => 'مقدم الخدمة «'.$provider->name.'» مش من تخصصات الخدمة دي، فمينفعش يتربط بيها.',
                    ]);
                }
            }
        }

        return $data;
    }

    /** The columns stored on the service itself */
    private function only(array $data, ?Service $current = null): array
    {
        $keys = ['name', 'description', 'category', 'parent_id', 'price', 'price_set', 'icon', 'is_active',
            'requires_specialty', 'requires_doctor', 'duration_minutes', 'is_reexam'];
        $out = array_intersect_key($data, array_flip($keys));
        if ($current === null) {
            $out += ['requires_specialty' => false, 'requires_doctor' => true, 'price_set' => true, 'is_reexam' => false];
        }

        return $out;
    }

    /** Update the specialties and the providers (price and duration for each of them) */
    private function syncLinks(Service $service, array $data): void
    {
        if (array_key_exists('specialty_ids', $data)) {
            $service->specialties()->sync(array_map('intval', (array) $data['specialty_ids']));
        }
        if (! array_key_exists('provider_ids', $data)) {
            return;
        }

        $ids = array_map('intval', (array) $data['provider_ids']);
        $service->providers()->detach(array_values(array_diff($service->providers()->pluck('doctors.id')->all(), $ids)));

        foreach ($ids as $id) {
            $price = $data['provider_price'][$id] ?? null;
            $duration = $data['provider_duration'][$id] ?? null;
            $service->providers()->syncWithoutDetaching([$id => [
                'price' => ($price === null || $price === '') ? null : (int) $price,
                'duration_minutes' => ($duration === null || $duration === '') ? null : (int) $duration,
                'is_active' => true,
            ]]);
        }
    }
}
