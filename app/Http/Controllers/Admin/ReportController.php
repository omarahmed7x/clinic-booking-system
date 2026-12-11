<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Specialty;
use App\Support\Audit;
use App\Support\Revenue;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Reports: the number of completed examinations (examination recorded) per doctor in a period, each doctor's revenue
 * and the clinic's share of it. Amounts are for the clinic owner only; a manager and reception see counts only.
 * Every amount is computed when the report is opened, from the current clinic percentage (no stored figures).
 */
class ReportController extends Controller
{
    /** The requested period: one month (month=Y-m) or a range (from/to). Defaults to the current month. */
    private function period(Request $request): array
    {
        $r = $request->validate([
            'month' => 'nullable|date_format:Y-m',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
            'doctor' => 'nullable|integer',
            'specialty' => 'nullable|integer',
        ]);

        if (! empty($r['from']) || ! empty($r['to'])) {
            $from = Carbon::parse($r['from'] ?? $r['to'])->startOfDay();
            $to = Carbon::parse($r['to'] ?? $r['from'])->startOfDay();
            if ($to->lt($from)) {
                [$from, $to] = [$to, $from];
            }
        } else {
            $from = Carbon::createFromFormat('Y-m-d', ($r['month'] ?? today()->format('Y-m')).'-01')->startOfDay();
            $to = $from->copy()->endOfMonth()->startOfDay();
        }

        return [$from, $to, (int) ($r['doctor'] ?? 0), (int) ($r['specialty'] ?? 0)];
    }

    /**
     * Report rows: the number of examinations, their value, and the clinic's and the doctor's share (clinic owner only).
     *
     * @return Collection<int, \stdClass>
     */
    private function rows(Carbon $from, Carbon $to, bool $withMoney = false, int $doctorId = 0, int $specialtyId = 0)
    {
        $base = Appointment::query()->where('status', Appointment::COMPLETED)
            ->whereDate('date', '>=', $from->toDateString())->whereDate('date', '<=', $to->toDateString())
            ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
            ->when($specialtyId, fn ($q) => $q->whereHas('doctor', fn ($w) => $w->where('specialty_id', $specialtyId)));

        $counts = (clone $base)->selectRaw('doctor_id, count(*) as c')->groupBy('doctor_id')->pluck('c', 'doctor_id');

        $totals = [];
        if ($withMoney) {
            foreach ($base->with(['service:id,price', 'doctor:id,fee,clinic_percent'])->get(['id', 'doctor_id', 'service_id', 'amount_due']) as $a) {
                $totals[$a->doctor_id] = ($totals[$a->doctor_id] ?? 0) + Revenue::amountOf($a);
            }
        }

        return Doctor::query()
            ->when($doctorId, fn ($q) => $q->whereKey($doctorId))
            ->when($specialtyId, fn ($q) => $q->where('specialty_id', $specialtyId))
            ->orderBy('name')->get(['id', 'name', 'specialty', 'fee', 'clinic_percent'])
            ->map(function ($d) use ($counts, $totals, $withMoney): \stdClass {
                $row = new \stdClass;
                $row->id = (int) $d->id;
                $row->name = $d->displayName();
                $row->specialty = (string) $d->specialty;
                $row->done = (int) ($counts[$d->id] ?? 0);
                $row->revenue = $withMoney ? (float) ($totals[$d->id] ?? 0) : 0.0;
                $row->percent = Revenue::percentFor($d);
                $split = Revenue::split($row->revenue, $row->percent);
                $row->clinic = $split['clinic'];
                $row->doctorShare = $split['doctor'];

                return $row;
            })
            ->sortByDesc($withMoney ? 'revenue' : 'done')->values();
    }

    public function index(Request $request)
    {
        [$from, $to, $doctorId, $specialtyId] = $this->period($request);
        $showMoney = $request->user()->isOwner();
        $rows = $this->rows($from, $to, $showMoney, $doctorId, $specialtyId);
        $sumRevenue = $rows->sum('revenue');
        $total = (int) $rows->sum('done');

        return view('admin.reports', [
            'from' => $from, 'to' => $to,
            'isMonth' => $from->isSameMonth($to) && $from->isSameDay($from->copy()->startOfMonth()) && $to->isSameDay($to->copy()->endOfMonth()->startOfDay()),
            'month' => $from->format('Y-m'),
            'periodLabel' => $from->isSameDay($to) ? $from->locale('ar')->isoFormat('D MMMM YYYY')
                : ($from->isSameMonth($to) ? $from->locale('ar')->isoFormat('MMMM YYYY') : $from->locale('ar')->isoFormat('D MMM').' - '.$to->locale('ar')->isoFormat('D MMM YYYY')),
            'rows' => $rows, 'total' => $total,
            'showMoney' => $showMoney,
            'sumRevenue' => $sumRevenue,
            'sumClinic' => $rows->sum('clinic'),
            'sumDoctors' => $rows->sum('doctorShare'),
            'avgFee' => $total > 0 ? $sumRevenue / $total : 0.0,
            'defaultPercent' => Revenue::defaultPercent(),
            'doctorId' => $doctorId, 'specialtyId' => $specialtyId,
            'doctors' => Doctor::orderBy('name')->get(['id', 'name']),
            'specialties' => Specialty::orderBy('name')->get(['id', 'name']),
            'query' => array_filter(['month' => $from->format('Y-m'), 'from' => $request->query('from'), 'to' => $request->query('to'), 'doctor' => $doctorId ?: null, 'specialty' => $specialtyId ?: null]),
        ]);
    }

    /** CSV in UTF-8 with a BOM: it opens directly in Excel. */
    public function export(Request $request)
    {
        [$from, $to, $doctorId, $specialtyId] = $this->period($request);
        Audit::log('report.exported');
        $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : (string) $v;
        $showMoney = $request->user()->isOwner();
        $rows = $this->rows($from, $to, $showMoney, $doctorId, $specialtyId);

        return response()->streamDownload(function () use ($rows, $safe, $showMoney) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $head = ['الدكتور', 'التخصص', 'عدد الكشوفات (تم الكشف)'];
            if ($showMoney) {
                $head = array_merge($head, ['قيمة الكشوفات', 'نسبة العيادة %', 'نصيب العيادة', 'نصيب الدكتور']);
            }
            fputcsv($out, $head);
            foreach ($rows as $r) {
                $line = [$safe($r->name), $safe($r->specialty), $r->done];
                if ($showMoney) {
                    $line = array_merge($line, [$r->revenue, $r->percent, $r->clinic, $r->doctorShare]);
                }
                fputcsv($out, $line);
            }
            fclose($out);
        }, 'visits-'.$from->format('Y-m-d').'-'.$to->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
