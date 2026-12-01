<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Payment;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** تسجيل تحصيل فعلي (كاش / إنستاباي / محفظة). مفيش بوابة إلكترونية حقيقية ولا بيانات كروت. "مؤكد" مش معناها "مدفوع". */
class PaymentController extends Controller
{
    public function store(Request $request, Appointment $appointment)
    {
        abort_if($request->user()->isDoctor(), 403);

        $d = $request->validate([
            'amount' => 'required|integer|min:1|max:1000000',
            'method' => ['nullable', Rule::in(['cash', 'instapay', 'wallet'])],
        ]);

        $result = DB::transaction(function () use ($appointment, $d, $request) {
            $a = Appointment::whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            if (in_array($a->status, [Appointment::CANCELLED, Appointment::REJECTED], true)) {
                return 'مينفعش تسجّل دفع على حجز ملغي أو مرفوض.';
            }
            $remaining = $a->remaining;
            if ($d['amount'] > $remaining) {
                return "المبلغ أكبر من المتبقي ({$remaining}).";
            }
            Payment::create(['appointment_id' => $a->id, 'amount' => $d['amount'], 'method' => $d['method'] ?? 'cash', 'received_by' => $request->user()->id]);

            return true;
        });

        if ($result !== true) {
            return back()->with('info', $result);
        }
        Audit::log('payment.recorded', $appointment);

        return back()->with('ok', 'تم تسجيل الدفع');
    }
}
