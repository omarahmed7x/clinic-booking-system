<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\WaitlistEntry;
use App\Support\Audit;
use App\Support\PhoneHash;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** قائمة الانتظار: مرضى عايزين ميعاد لما يتفضى */
class WaitlistController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $doctor = $user->isDoctor() ? $user->doctorProfile : null;

        return view('admin.waitlist', [
            'entries' => WaitlistEntry::with('doctor:id,name,color')
                ->visibleTo($user)
                // الدكتور مش بيقدر يفلتر على دكتور تاني — الفلتر للإدارة والاستقبال بس
                ->when(! $user->isDoctor() && $request->query('doctor'), fn ($q) => $q->where('doctor_id', $request->query('doctor')))
                ->where('status', 'waiting')
                ->orderBy('created_at')
                ->paginate(20)
                ->withQueryString(),
            'doctors' => $user->isDoctor() ? collect() : Doctor::where('is_active', true)->ordered()->get(['id', 'name']),
            'ownDoctor' => $doctor,
        ]);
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
            abort_unless($ownId, 403);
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
