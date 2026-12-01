<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Notifications\AppointmentStatusChanged;
use App\Support\Audit;
use App\Support\PhoneHash;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->filtered($request)->with(['doctor', 'service']);

        return view('admin.dashboard', [
            'appointments' => $query->paginate(15)->withQueryString(),
            'doctors' => Doctor::all(),
            'stats' => $this->stats(),
        ]);
    }

    private function stats(): array
    {
        $today = Carbon::today();
        $byStatus = Appointment::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $daily = Appointment::selectRaw('date, count(*) as c')
            ->whereDate('date', '>=', $today->toDateString())->whereDate('date', '<=', $today->copy()->addDays(6)->toDateString())
            ->whereNotIn('status', Appointment::FREES_SLOT)->groupBy('date')->get()
            ->mapWithKeys(fn ($r) => [substr((string) $r->date, 0, 10) => $r->c]);
        $days = collect(range(0, 6))->map(function ($i) use ($today, $daily) {
            $d = $today->copy()->addDays($i);

            return ['label' => $d->locale('ar')->isoFormat('dd D/M'), 'count' => (int) ($daily[$d->toDateString()] ?? 0)];
        });

        return [
            'today' => Appointment::whereDate('date', $today)->whereNotIn('status', Appointment::FREES_SLOT)->count(),
            'pending' => Appointment::where('status', Appointment::PENDING)->whereDate('date', '>=', $today)->count(),
            'confirmed' => Appointment::where('status', Appointment::CONFIRMED)->whereDate('date', '>=', $today)->count(),
            'cancelled' => (int) ($byStatus[Appointment::CANCELLED] ?? 0) + (int) ($byStatus[Appointment::REJECTED] ?? 0),
            'by_status' => $byStatus,
            'month_total' => Appointment::whereDate('date', '>=', $today->copy()->startOfMonth()->toDateString())->whereDate('date', '<=', $today->copy()->endOfMonth()->toDateString())->count(),
            'days' => $days,
            'top_doctors' => Doctor::withCount(['appointments as c' => fn ($q) => $q->whereNotIn('status', Appointment::FREES_SLOT)])->orderByDesc('c')->limit(5)->get(['id', 'name', 'color']),
            'doctors_count' => Doctor::where('is_active', true)->count(),
        ];
    }

    private function filtered(Request $request, bool $all = false)
    {
        $query = Appointment::query()->orderBy('date')->orderBy('start_time');

        $status = $request->query('status');
        if (in_array($status, array_keys(Appointment::STATUS_LABELS), true)) {
            $query->where('status', $status);
        }
        if ($request->filled('doctor')) {
            $query->where('doctor_id', $request->integer('doctor'));
        }
        if ($request->filled('date')) {
            $query->whereDate('date', $request->query('date'));
        } elseif (! $all && ! $request->boolean('all')) {
            $query->whereDate('date', '>=', Carbon::today());
        }
        if ($request->filled('q')) {
            // الاسم والكود: بحث نصي عادي. الموبايل مشفّر فبنبحث عنه بالرقم الكامل عن طريق البصمة (HMAC).
            $q = trim((string) $request->query('q'));
            $like = addcslashes($q, '%_\\');
            $phoneHmac = preg_match('/^[0-9+\s-]{7,}$/', $q) ? PhoneHash::hash($q) : null;
            $query->where(function ($w) use ($like, $phoneHmac) {
                $w->where('patient_name', 'like', "%{$like}%")
                    ->orWhere('code', 'like', "%{$like}%");
                if ($phoneHmac) {
                    $w->orWhere('patient_phone_hmac', $phoneHmac);
                }
            });
        }

        return $query;
    }

    private const ACTIONS = [
        'confirm' => [Appointment::CONFIRMED, 'تم تأكيد الحجز'],
        'reject' => [Appointment::REJECTED, 'تم رفض الحجز'],
        'cancel' => [Appointment::CANCELLED, 'تم إلغاء الحجز'],
        'complete' => [Appointment::COMPLETED, 'تم تسجيل الكشف في سجل المريض'],
        'no-show' => [Appointment::NO_SHOW, 'تم تسجيل إن المريض ما حضرش'],
    ];

    /** كل تغييرات الحالة بتعدّي من هنا: جدول انتقالات + سجل + إشعار */
    public function transition(Request $request, Appointment $appointment, string $action)
    {
        abort_unless(isset(self::ACTIONS[$action]), 404);
        [$to, $okMessage] = self::ACTIONS[$action];
        $staff = $request->user();

        if (! $appointment->transitionTo($to, 'staff', $staff->id, $to === Appointment::CANCELLED ? 'staff' : null)) {
            return back()->with('info', 'مينفعش تعمل الإجراء ده على حجز حالته "'.$appointment->fresh()->status_label.'".');
        }
        Audit::log('appointment.'.$to, $appointment);

        $sent = in_array($to, [Appointment::CONFIRMED, Appointment::REJECTED, Appointment::CANCELLED], true)
            ? $this->notifyPatient($appointment, $to) : null;
        $extra = $sent === false && $to === Appointment::CONFIRMED ? ' (حجز زائر بدون حساب، أكّد معاه واتساب.)' : '';

        return back()->with('ok', $okMessage.$extra);
    }

    /** الحذف النهائي لصاحب العيادة بس (Route محمي بـ owner middleware) */
    public function destroy(Appointment $appointment)
    {
        Audit::log('appointment.deleted', $appointment);
        $appointment->delete();

        return back()->with('ok', 'تم حذف الحجز');
    }

    /** تصدير الحجوزات CSV بنفس الفلاتر. بيتسجّل في سجل النشاط. */
    public function export(Request $request)
    {
        $query = $this->filtered($request, true)->with(['doctor', 'service']);
        Audit::log('appointments.exported');
        $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : (string) $v; // حماية من CSV formula injection

        return response()->streamDownload(function () use ($query, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // عشان Excel يقرا العربي صح
            fputcsv($out, ['الكود', 'المريض', 'الموبايل', 'الدكتور', 'الخدمة', 'التاريخ', 'الساعة', 'الحالة', 'ملاحظات']);
            foreach ($query->lazyById(200) as $a) {
                fputcsv($out, [$a->code, $safe($a->patient_name), $safe($a->patient_phone), $a->doctor->name, $a->service?->name ?? 'كشف عادي',
                    $a->date->toDateString(), substr($a->start_time, 0, 5), $a->status_label, $safe($a->notes)]);
            }
            fclose($out);
        }, 'bookings-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** يبعت إشعار للمريض (جوا الموقع + إيميل). فشل الإيميل ما يوقفش العملية. */
    private function notifyPatient(Appointment $appointment, string $status): bool
    {
        $patient = $appointment->user;
        if (! $patient) {
            return false;
        }
        try {
            $patient->notify(new AppointmentStatusChanged($appointment->load('doctor'), $status));
        } catch (\Throwable $e) {
            Log::warning('Appointment notification mail failed: '.$e->getMessage());
        }

        return true;
    }
}
