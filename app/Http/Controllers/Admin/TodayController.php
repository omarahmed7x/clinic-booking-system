<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Support\Audit;
use App\Support\PhoneHash;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** شاشة «اليوم»: حجوزات النهاردة بالترتيب، وصول المريض، وعدّاد الانتظار. */
class TodayController extends Controller
{
    public const NO_SHOW_FLAG_AT = 3;

    public function index(Request $request)
    {
        $user = $request->user();
        $list = Appointment::visibleTo($user)->with(['doctor', 'service', 'payments', 'statusLogs.actor'])
            ->whereDate('date', Carbon::today())->whereNotIn('status', Appointment::FREES_SLOT)
            ->orderBy('start_time')->get();

        return view('admin.today', [
            'appointments' => $list,
            'waiting' => $list->filter(fn ($a) => $a->arrived_at && in_array($a->status, [Appointment::PENDING, Appointment::CONFIRMED], true))->count(),
            'done' => $list->where('status', Appointment::COMPLETED)->count(),
            // علامة «متكرر الغياب»: للموظفين بس (مش الدكتور)
            'flags' => $user->isDoctor() ? [] : self::noShowFlags($list->pluck('patient_phone_hmac')->filter()->unique()->all()),
        ]);
    }

    public function arrive(Appointment $appointment)
    {
        abort_unless(auth('staff')->user()->isDoctor() ? $appointment->doctor->user_id === auth('staff')->id() : true, 404);
        abort_unless($appointment->date->isToday() && in_array($appointment->status, [Appointment::PENDING, Appointment::CONFIRMED], true), 422);
        if (! $appointment->arrived_at) {
            $appointment->forceFill(['arrived_at' => now()])->save();
            Audit::log('appointment.arrived', $appointment, null, $appointment->code);
        }

        return redirect()->route('admin.today')->with('ok', 'اتسجّل وصول المريض.');
    }

    /** JSON: عدد مرات عدم حضور رقم (للموظفين وقت الحجز). مفيش بيانات تانية بتترجّع. */
    public function noShows(Request $request)
    {
        abort_if($request->user()->isDoctor(), 403);
        $phone = (string) $request->query('phone', '');
        $count = strlen(preg_replace('/\D/', '', $phone)) >= 8 ? (self::noShowFlags([PhoneHash::hash($phone)])[PhoneHash::hash($phone)] ?? 0) : 0;

        return response()->json(['count' => $count, 'flag' => $count >= self::NO_SHOW_FLAG_AT]);
    }

    /** @param  string[]  $hmacs
     * @return array<string,int> hmac => عدد مرات الغياب (للي وصل الحد بس) */
    public static function noShowFlags(array $hmacs): array
    {
        if (! $hmacs) {
            return [];
        }

        return Appointment::whereIn('patient_phone_hmac', $hmacs)->where('status', Appointment::NO_SHOW)
            ->selectRaw('patient_phone_hmac as h, count(*) as c')->groupBy('patient_phone_hmac')->havingRaw('count(*) >= ?', [self::NO_SHOW_FLAG_AT])
            ->pluck('c', 'h')->map(fn ($c) => (int) $c)->all();
    }
}
