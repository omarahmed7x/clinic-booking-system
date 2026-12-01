<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Payment;
use App\Support\Audit;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** تقارير (صاحب العيادة/المدير). الإيراد = الكاش المسجّل فعلًا في المدفوعات، مش الحجوزات المؤكدة. */
class ReportController extends Controller
{
    private function range(Request $request): array
    {
        $r = $request->validate([
            'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
            'doctor' => 'nullable|integer',
        ]);
        $from = $r['from'] ?? Carbon::today()->startOfMonth()->toDateString();
        $to = $r['to'] ?? Carbon::today()->toDateString();

        return [$from, $to, $r['doctor'] ?? null];
    }

    private function base(string $from, string $to, ?int $doctor)
    {
        return Appointment::query()->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)
            ->when($doctor, fn ($q) => $q->where('doctor_id', $doctor));
    }

    public function index(Request $request)
    {
        [$from, $to, $doctor] = $this->range($request);
        $base = fn () => $this->base($from, $to, $doctor);

        $byStatus = $base()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $byDoctor = $base()->join('doctors', 'doctors.id', '=', 'appointments.doctor_id')
            ->selectRaw('doctors.name as name, count(*) as total, sum(case when appointments.status = ? then 1 else 0 end) as done, sum(case when appointments.status in (?, ?) then 1 else 0 end) as cancelled, sum(case when appointments.status = ? then 1 else 0 end) as no_show', ['completed', 'cancelled', 'rejected', 'no_show'])
            ->groupBy('doctors.id', 'doctors.name')->orderByDesc('total')->get();
        $bySpecialty = $base()->join('doctors', 'doctors.id', '=', 'appointments.doctor_id')
            ->selectRaw('doctors.specialty as name, count(*) as total')->groupBy('doctors.specialty')->orderByDesc('total')->get();
        $byService = $base()->leftJoin('services', 'services.id', '=', 'appointments.service_id')
            ->selectRaw("COALESCE(services.name, 'كشف عادي') as name, count(*) as total")->groupBy('services.name')->orderByDesc('total')->get();

        // مرضى جداد ولا راجعين: المريض (ببصمة موبايله) جديد لو مفيش له أي حجز قبل بداية الفترة
        $inRange = $base()->whereNotNull('patient_phone_hmac')->distinct()->pluck('patient_phone_hmac');
        $hadBefore = Appointment::whereNotNull('patient_phone_hmac')->whereDate('date', '<', $from)
            ->when($doctor, fn ($q) => $q->where('doctor_id', $doctor))
            ->distinct()->pluck('patient_phone_hmac')->flip();
        $returningPatients = $inRange->filter(fn ($h) => $hadBefore->has($h))->count();
        $newPatients = $inRange->count() - $returningPatients;

        $pay = Payment::query()->whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to)
            ->when($doctor, fn ($q) => $q->whereIn('appointment_id', Appointment::where('doctor_id', $doctor)->select('id')));

        return view('admin.reports', [
            'from' => $from, 'to' => $to, 'doctorId' => $doctor, 'doctors' => Doctor::orderBy('name')->get(),
            'total' => $base()->count(), 'byStatus' => $byStatus, 'byDoctor' => $byDoctor, 'bySpecialty' => $bySpecialty,
            'revenue' => (int) (clone $pay)->sum('amount'), 'paymentsCount' => (clone $pay)->count(),
            'due' => (int) $base()->whereNotIn('status', Appointment::FREES_SLOT)->sum('amount_due'),
            'byService' => $byService, 'newPatients' => $newPatients, 'returningPatients' => $returningPatients,
        ]);
    }

    /** CSV بترميز UTF-8 مع BOM: بيتفتح في Excel مباشرة. (مش ملف xlsx حقيقي.) */
    public function export(Request $request)
    {
        [$from, $to, $doctor] = $this->range($request);
        Audit::log('report.exported');
        $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : (string) $v;

        return response()->streamDownload(function () use ($from, $to, $doctor, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['الكود', 'التاريخ', 'الساعة', 'الدكتور', 'التخصص', 'الحالة', 'المطلوب', 'المدفوع كاش', 'المتبقي']);
            $this->base($from, $to, $doctor)->with(['doctor', 'payments'])->orderBy('date')->orderBy('start_time')->lazyById(200)->each(function ($a) use ($out, $safe) {
                fputcsv($out, [$a->code, $a->date->toDateString(), substr($a->start_time, 0, 5), $safe($a->doctor->name), $safe($a->doctor->specialty),
                    $a->status_label, $a->amount_due, $a->paid, in_array($a->status, Appointment::FREES_SLOT, true) ? 0 : $a->remaining]);
            });
            fclose($out);
        }, "report-{$from}-to-{$to}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
