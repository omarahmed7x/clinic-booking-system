<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Prescription;
use App\Models\Setting;
use App\Models\User;
use App\Models\WorkingHour;
use App\Notifications\AppointmentStatusChanged;
use App\Services\Messaging\EmailChannel;
use App\Services\ReminderService;
use App\Support\Audit;
use App\Support\DoctorAlerts;
use App\Support\PhoneHash;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->filtered($request)->with(['doctor', 'service', 'statusLogs.actor']);

        return view('admin.dashboard', [
            'appointments' => $query->paginate(15)->withQueryString(),
            'doctors' => $request->user()->isDoctor() ? collect() : Doctor::all(),
            'stats' => $this->stats($request->user()),
        ]);
    }

    private function stats(User $user): array
    {
        $base = fn () => Appointment::visibleTo($user);
        $today = Carbon::today();
        $byStatus = $base()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $daily = $base()->selectRaw('date, count(*) as c')
            ->whereDate('date', '>=', $today->toDateString())->whereDate('date', '<=', $today->copy()->addDays(6)->toDateString())
            ->whereNotIn('status', Appointment::FREES_SLOT)->groupBy('date')->get()
            ->mapWithKeys(fn ($r) => [substr((string) $r->date, 0, 10) => $r->getAttribute('c')]);
        $days = collect(range(0, 6))->map(function ($i) use ($today, $daily) {
            $d = $today->copy()->addDays($i);

            $day = WorkingHour::DAYS[$d->dayOfWeek];

            return [
                'day' => $day,
                'date' => $d->format('j/n'),
                'label' => $day.' '.$d->locale('ar')->isoFormat('D MMMM'),
                'count' => (int) ($daily[$d->toDateString()] ?? 0),
            ];
        });

        return [
            'today' => $base()->whereDate('date', $today)->whereNotIn('status', Appointment::FREES_SLOT)->count(),
            'pending' => $base()->where('status', Appointment::PENDING)->whereDate('date', '>=', $today)->count(),
            'confirmed' => $base()->where('status', Appointment::CONFIRMED)->whereDate('date', '>=', $today)->count(),
            'cancelled' => (int) ($byStatus[Appointment::CANCELLED] ?? 0) + (int) ($byStatus[Appointment::REJECTED] ?? 0),
            'by_status' => $byStatus,
            'month_total' => $base()->whereDate('date', '>=', $today->copy()->startOfMonth()->toDateString())->whereDate('date', '<=', $today->copy()->endOfMonth()->toDateString())->count(),
            'days' => $days,
            'top_doctors' => $user->isDoctor() ? collect() : Doctor::withCount(['appointments as c' => fn ($q) => $q->whereNotIn('status', Appointment::FREES_SLOT)])->orderByDesc('c')->limit(5)->get(['id', 'name', 'color']),
            'doctors_count' => Doctor::where('is_active', true)->count(),
            // أقرب حجز جاي (لشريط «النهاردة»)
            'next' => $base()->whereDate('date', '>=', $today->toDateString())
                ->whereIn('status', [Appointment::PENDING, Appointment::CONFIRMED])
                ->orderBy('date')->orderBy('start_time')->first(),
        ];
    }

    private function filtered(Request $request, bool $all = false)
    {
        // الدكتور: مفيش بحث ولا فلاتر (اسم/كود/موبايل/دكتور/حالة/تاريخ) نهائيًا، السيرفر بيرفض الباراميترات دي
        abort_if($request->user()->isDoctor() && $request->hasAny(['q', 'doctor', 'status', 'date']), 403);
        $query = Appointment::visibleTo($request->user())->orderBy('date')->orderBy('start_time');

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
            // الدكتور مايقدرش يدوّر برقم المريض نهائيًا (قرار المالك)
            $phoneHmac = ! $request->user()->isDoctor() && preg_match('/^[0-9+\s-]{7,}$/', $q) ? PhoneHash::hash($q) : null;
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
    /** الدكتور يقفل الحالة بعد ما يخلص (لازم تكون روشتة منشورة)، فبتخرج من قائمته هو بس */
    public function closeCase(Request $request, Appointment $appointment)
    {
        $user = $request->user();
        // الأول: الحجز ظاهر للدور ده؟ (404) — بعدها: مسموح له الإجراء؟ (403)
        abort_unless(Appointment::visibleTo($user)->whereKey($appointment->id)->exists(), 404);
        abort_unless(Gate::forUser($user)->allows('closeCase', $appointment), 403);

        if ($appointment->status !== Appointment::COMPLETED || ! Prescription::publishedFor($appointment->id)) {
            $msg = 'مينفعش تقفل الحالة قبل ما تسجّل «تم الكشف» وتنشر الروشتة.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $msg], 422);
            }

            return back()->with('info', $msg);
        }

        $appointment->forceFill(['closed_by_doctor_at' => now()])->save();
        Audit::log('appointment.case_closed', $appointment, $user, $appointment->code);

        return back()->with('ok', 'اتقفلت الحالة وخرجت من قائمتك. لسه ظاهرة للاستقبال والإدارة.');
    }

    public function transition(Request $request, Appointment $appointment, string $action)
    {
        abort_unless(isset(self::ACTIONS[$action]), 404);
        [$to, $okMessage] = self::ACTIONS[$action];
        $staff = $request->user();
        abort_unless(Appointment::visibleTo($staff)->whereKey($appointment->id)->exists(), 404);
        // القواعد كلها في AppointmentPolicy (رفض الدكتور، «تم الكشف» للمالك أو صاحب الحالة)
        abort_unless(Gate::forUser($staff)->allows('transition', [$appointment, $action]), 403);

        // الدكتور مايسجّلش «تم الكشف» قبل ميعاد الكشف بـ 10 دقايق (الموظفين التانيين من غير قيد)
        if ($staff->isDoctor() && $action === 'complete' && now()->lt($appointment->completableAt())) {
            $msg = 'مينفعش تسجّل «تم الكشف» دلوقتي. هتقدر بعد الساعة '.$appointment->completableAt()->format('H:i').' (بعد ميعاد الكشف بـ '.Appointment::DOCTOR_COMPLETE_AFTER_MINUTES.' دقايق).';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $msg], 422);
            }

            return back()->with('info', $msg);
        }

        if (! $appointment->transitionTo($to, 'staff', $staff->id, $to === Appointment::CANCELLED ? 'staff' : null)) {
            $msg = 'مينفعش تعمل الإجراء ده على حجز حالته "'.$appointment->fresh()->status_label.'".';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $msg], 422);
            }

            return back()->with('info', $msg);
        }
        Audit::log('appointment.'.$to, $appointment);

        // حالة جديدة للدكتور: لما الحجز يتأكد (مش على كل حجز، ومش للدكتور اللي أكّد بنفسه)
        if ($to === Appointment::CONFIRMED) {
            DoctorAlerts::newCase($appointment, $staff->id);
        }

        $sent = in_array($to, [Appointment::CONFIRMED, Appointment::REJECTED, Appointment::CANCELLED], true)
            ? $this->notifyPatient($appointment, $to) : null;

        // تأكيد الحجز بالإيميل (+ ملف تقويم) للزائر اللي كتب إيميله. المسجّل بيتبلّغ بإشعار الحساب.
        if ($to === Appointment::CONFIRMED && filled($appointment->patient_email)) {
            EmailChannel::confirmation($appointment->load('doctor'));
        }

        // تأكيد حجز داخل نافذة التذكير؟ ابعت التذكير فورًا بدل ما يستنى الجدولة
        if ($to === Appointment::CONFIRMED) {
            try {
                $appointment->refresh();
                if (ReminderService::inWindow($appointment)) {
                    ReminderService::send($appointment);
                }
            } catch (\Throwable $e) {
                Log::warning('reminder on confirm failed: '.$e->getMessage());
            }
        }

        $extra = '';
        $extra .= $sent === false && $to === Appointment::CONFIRMED ? ' (حجز زائر بدون حساب، أكّد معاه واتساب.)' : '';

        // طلب Ajax: رجّع الصف الجديد (الحالة + الأزرار) من غير إعادة تحميل الصفحة
        if ($request->expectsJson()) {
            $a = $appointment->fresh(['doctor', 'service']);

            return response()->json([
                'ok' => true,
                'message' => $okMessage.$extra,
                'badge_html' => view('partials.status-badge', ['status' => $a->status, 'label' => $a->status_label])->render(),
                'actions_html' => view('admin._actions', ['a' => $a])->render(),
            ]);
        }

        return back()->with('ok', $okMessage.$extra);
    }

    /** تفاصيل حجز: سجل الحالات + المدفوعات + تغيير الميعاد */
    public function staffNotes(Request $request, Appointment $appointment)
    {
        abort_unless(Appointment::visibleTo($request->user())->whereKey($appointment->id)->exists(), 404);
        $data = $request->validate(['staff_notes' => 'nullable|string|max:500']);
        $appointment->update(['staff_notes' => $data['staff_notes'] ?? null]);
        Audit::log('appointment.staff_notes', $appointment, null, $appointment->code);

        return back()->with('ok', 'اتحفظت الملاحظة الداخلية.');
    }

    public function slip(Appointment $appointment)
    {
        abort_unless(Appointment::visibleTo(request()->user())->whereKey($appointment->id)->exists(), 404);
        $appointment->load(['doctor', 'service']);

        return view('admin.slip', ['a' => $appointment, 'clinic' => Setting::get('clinic_name', config('clinic.name'))]);
    }

    /** نافذة التفاصيل / تغيير الميعاد بتتحمّل عند الفتح بس (HTML جزئي) بدل ما تتحط في كل صف. */
    public function panel(Request $request, Appointment $appointment, string $panel)
    {
        abort_unless(Appointment::visibleTo($request->user())->whereKey($appointment->id)->exists(), 404);
        $appointment->load(['doctor', 'service', 'statusLogs.actor']);
        if ($panel === 'reschedule') {
            abort_unless(in_array($appointment->status, ['pending', 'confirmed'], true) && $appointment->isUpcoming(), 404);
        }

        return response()->view('admin.appointments._panel-'.$panel, ['a' => $appointment])->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, Appointment $appointment)
    {
        abort_unless(Appointment::visibleTo($request->user())->whereKey($appointment->id)->exists(), 404);
        $appointment->load(['doctor', 'service']);

        return view('admin.appointments.show', [
            'a' => $appointment,
            'history' => DB::table('appointment_status_logs')->where('appointment_id', $appointment->id)->orderBy('id')->get(),
        ]);
    }

    /** الحذف النهائي لصاحب العيادة بس (Route محمي بـ owner middleware) */
    public function destroy(Appointment $appointment)
    {
        Audit::log('appointment.deleted', $appointment);
        // v36: حذف ناعم — الميعاد بيتفضّى عشان يتحجز تاني، والسجل يقدر يستعيده
        $appointment->update(['slot_key' => null]);
        $appointment->delete();

        return back()->with('ok', 'تم حذف الحجز — تقدر تستعيده من «السجل»');
    }

    /** تصدير الحجوزات CSV بنفس الفلاتر. بيتسجّل في سجل النشاط. */
    public function export(Request $request)
    {
        abort_if($request->user()->isDoctor(), 403); // الدكتور ما بيصدّرش بيانات
        $query = $this->filtered($request, true)->with(['doctor', 'service']);
        Audit::log('appointments.exported');
        $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : (string) $v; // حماية من CSV formula injection

        // التصدير للإدارة بس (الدكتور بيترفض قبل كده)، فالموبايل بيظهر دايمًا هنا
        return response()->streamDownload(function () use ($query, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // عشان Excel يقرا العربي صح
            fputcsv($out, ['الكود', 'المريض', 'الموبايل', 'الدكتور', 'الخدمة', 'التاريخ', 'الساعة', 'الحالة', 'ملاحظات']);
            foreach ($query->lazyById(200) as $a) {
                fputcsv($out, [$a->code, $safe($a->patient_name), $safe($a->patient_phone), $a->doctor->name, $a->service->name ?? 'كشف عادي',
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
