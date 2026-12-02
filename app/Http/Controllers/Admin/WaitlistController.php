<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Setting;
use App\Models\WaitlistEntry;
use App\Services\SlotService;
use App\Support\Audit;
use App\Support\PhoneHash;
use App\Support\WhatsApp;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** قائمة الانتظار: مرضى عايزين ميعاد لما يتفضى */
class WaitlistController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $doctor = $user->isDoctor() ? $user->doctorProfile : null;

        $entries = WaitlistEntry::with('doctor:id,name,color')
            ->visibleTo($user)
                // الدكتور مش بيقدر يفلتر على دكتور تاني — الفلتر للإدارة والاستقبال بس
            ->when(! $user->isDoctor() && $request->query('doctor'), fn ($q) => $q->where('doctor_id', $request->query('doctor')))
            ->where('status', 'waiting')
            ->orderBy('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.waitlist', [
            'entries' => $entries,
            'offers' => $this->offers($entries->getCollection()),
            'doctors' => $user->isDoctor() ? collect() : Doctor::where('is_active', true)->ordered()->get(['id', 'name']),
            'ownDoctor' => $doctor,
        ]);
    }

    /**
     * مرشحين ذكيين: لكل منتظر أول ميعاد فاضي فعلًا مع دكتوره (في يومه المفضل، أو أول 3 أيام).
     * بنرجّع رابط واتساب جاهز بعرض الميعاد، والموظف هو اللي يبعت ويحجز.
     */
    private function offers($entries): array
    {
        $slots = app(SlotService::class);
        $doctors = Doctor::whereIn('id', $entries->pluck('doctor_id')->unique())->where('is_active', true)->where('accepting_bookings', true)->get()->keyBy('id');
        $memo = [];
        $out = [];
        foreach ($entries as $e) {
            $doctor = $doctors[$e->doctor_id] ?? null;
            if (! $doctor) {
                continue;
            }
            $days = $e->preferred_date
                ? [$e->preferred_date->toDateString()]
                : [today()->toDateString(), today()->addDay()->toDateString(), today()->addDays(2)->toDateString()];
            foreach ($days as $d) {
                $memo[$e->doctor_id.'|'.$d] ??= $slots->available($doctor, $d);
                if ($memo[$e->doctor_id.'|'.$d]) {
                    $time = $memo[$e->doctor_id.'|'.$d][0];
                    $label = Carbon::parse($d)->locale('ar')->isoFormat('dddd D MMMM').' الساعة '.Appointment::arTime($time);
                    $clinic = Setting::get('clinic_name', config('clinic.name'));
                    $msg = "أهلًا {$e->patient_name}، معاك {$clinic}. اتفضى ميعاد مع {$doctor->name} يوم {$label}. تحب نحجزهولك؟";
                    $out[$e->id] = [
                        'date' => $d, 'time' => $time, 'label' => $label,
                        'wa' => 'https://wa.me/'.WhatsApp::number((string) $e->patient_phone).'?text='.rawurlencode($msg),
                    ];
                    break;
                }
            }
        }

        return $out;
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            // لازم دكتور موجود وشغال فعلًا
            'doctor_id' => ['required', Rule::exists('doctors', 'id')->where('is_active', true)],
            'patient_name' => 'required|string|min:3|max:100',
            'patient_phone' => ['required', 'regex:'.RegisterController::PHONE_REGEX],
            'preferred_date' => 'nullable|date_format:Y-m-d|after_or_equal:today',
            'note' => 'nullable|string|max:300',
        ], [
            'patient_phone.regex' => 'اكتب رقم موبايل مصري صحيح (مثال: 01012345678)',
            'doctor_id.exists' => 'الدكتور ده مش متاح.',
        ]);

        // الدكتور بيضيف لقائمته هو بس — أي doctor_id جاي في الطلب بيتجاهل
        if ($user->isDoctor()) {
            $ownId = $user->doctorProfile?->id;
            abort_unless((bool) $ownId, 403);
            $data['doctor_id'] = $ownId;
        }

        // منع التكرار: نفس الرقم لنفس الدكتور وهو لسه مستني
        $phone = RegisterController::normalizePhone($data['patient_phone']);
        $hmac = PhoneHash::hash($phone);
        $exists = WaitlistEntry::where('doctor_id', $data['doctor_id'])->where('status', 'waiting')->where('patient_phone_hmac', $hmac)->exists();
        if ($exists) {
            return back()->withErrors(['patient_phone' => 'الرقم ده موجود بالفعل في قائمة الانتظار للدكتور ده.'])->withInput();
        }

        WaitlistEntry::create([...$data, 'patient_phone' => $phone, 'created_by' => $user->id]);
        Audit::log('waitlist.add', null, null, 'doctor '.$data['doctor_id']);

        return back()->with('ok', 'اتضاف لقائمة الانتظار.');
    }

    public function update(Request $request, WaitlistEntry $entry)
    {
        // الدكتور يعدّل مدخلاته هو بس (404 زي باقي الحجوزات)
        abort_unless(WaitlistEntry::visibleTo($request->user())->whereKey($entry->id)->exists(), 404);
        $data = $request->validate(['status' => 'required|in:booked,cancelled']);
        $entry->update(['status' => $data['status']]);
        Audit::log('waitlist.'.$data['status'], $entry);

        return back()->with('ok', $data['status'] === 'booked' ? 'اتعلّم كمحجوز (علامة بس — الحجز الفعلي بيتعمل من زرار "حجز ميعاد").' : 'اتشال من قائمة الانتظار.');
    }

    public function destroy(Request $request, WaitlistEntry $entry)
    {
        abort_unless(WaitlistEntry::visibleTo($request->user())->whereKey($entry->id)->exists(), 404);
        $entry->delete();
        Audit::log('waitlist.deleted', null, null, 'waitlist #'.$entry->id);

        return back()->with('ok', 'اتمسح من قائمة الانتظار نهائيًا.');
    }
}
