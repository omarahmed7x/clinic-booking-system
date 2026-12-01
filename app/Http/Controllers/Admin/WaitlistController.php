<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\WaitlistEntry;
use App\Support\Audit;
use Illuminate\Http\Request;

/** قائمة الانتظار: مرضى عايزين ميعاد لما يتفضى */
class WaitlistController extends Controller
{
    public function index(Request $request)
    {
        $doctorId = $request->query('doctor');

        return view('admin.waitlist', [
            'entries' => WaitlistEntry::with('doctor:id,name,color')
                ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
                ->where('status', 'waiting')
                ->orderBy('created_at')
                ->paginate(20)
                ->withQueryString(),
            'doctors' => Doctor::where('is_active', true)->ordered()->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'patient_name' => 'required|string|min:3|max:100',
            'patient_phone' => ['required', 'regex:'.RegisterController::PHONE_REGEX],
            'preferred_date' => 'nullable|date_format:Y-m-d|after_or_equal:today',
            'note' => 'nullable|string|max:300',
        ], ['patient_phone.regex' => 'اكتب رقم موبايل مصري صحيح (مثال: 01012345678)']);

        // منع التكرار: نفس الرقم لنفس الدكتور وهو لسه مستني
        $phone = RegisterController::normalizePhone($data['patient_phone']);
        $hmac = \App\Support\PhoneHash::hash($phone);
        $exists = WaitlistEntry::where('doctor_id', $data['doctor_id'])->where('status', 'waiting')->where('patient_phone_hmac', $hmac)->exists();
        if ($exists) {
            return back()->withErrors(['patient_phone' => 'الرقم ده موجود بالفعل في قائمة الانتظار للدكتور ده.'])->withInput();
        }

        WaitlistEntry::create([...$data, 'patient_phone' => $phone, 'created_by' => $request->user()->id]);
        Audit::log('waitlist.add', null, null, 'doctor '.$data['doctor_id']);

        return back()->with('ok', 'اتضاف لقائمة الانتظار.');
    }

    public function update(Request $request, WaitlistEntry $entry)
    {
        $data = $request->validate(['status' => 'required|in:booked,cancelled']);
        $entry->update(['status' => $data['status']]);
        Audit::log('waitlist.'.$data['status'], $entry);

        return back()->with('ok', $data['status'] === 'booked' ? 'اتعلّم إنه اتحجز.' : 'اتشال من قائمة الانتظار.');
    }
}
