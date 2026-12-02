<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Support\Audit;
use App\Support\Revenue;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * التقارير: عدد الكشوفات المكتملة («تم الكشف») لكل دكتور في شهر.
 * المبالغ (إيراد كل دكتور ونصيب العيادة) لصاحب العيادة بس — المدير بيشوف أعداد بس.
 */
class ReportController extends Controller
{
    /** الشهر المطلوب بصيغة Y-m (الافتراضي الشهر الحالي). */
    private function month(Request $request): Carbon
    {
        $r = $request->validate(['month' => 'nullable|date_format:Y-m']);

        return Carbon::createFromFormat('Y-m-d', ($r['month'] ?? today()->format('Y-m')).'-01')->startOfDay();
    }

    /**
     * صفوف التقرير: عدد الكشوفات، وقيمة الكشوفات ونصيب العيادة والدكتور (لصاحب العيادة بس).
     *
     * @return Collection<int, \stdClass>
     */
    private function rows(Carbon $m, bool $withMoney = false)
    {
        $base = Appointment::query()->where('status', Appointment::COMPLETED)
            ->whereDate('date', '>=', $m->toDateString())->whereDate('date', '<=', $m->copy()->endOfMonth()->toDateString());

        $counts = (clone $base)->selectRaw('doctor_id, count(*) as c')->groupBy('doctor_id')->pluck('c', 'doctor_id');

        $totals = [];
        if ($withMoney) {
            $appts = $base->with(['service:id,price', 'doctor:id,fee,clinic_percent'])->get(['id', 'doctor_id', 'service_id']);
            foreach ($appts as $a) {
                $totals[$a->doctor_id] = ($totals[$a->doctor_id] ?? 0) + Revenue::amountOf($a);
            }
        }

        return Doctor::orderBy('name')->get(['id', 'name', 'specialty', 'fee', 'clinic_percent'])
            ->map(function ($d) use ($counts, $totals, $withMoney): \stdClass {
                $row = new \stdClass;
                $row->name = (string) $d->name;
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
        $m = $this->month($request);
        $showMoney = $request->user()->isOwner();
        $rows = $this->rows($m, $showMoney);

        return view('admin.reports', [
            'month' => $m->format('Y-m'), 'monthLabel' => $m->locale('ar')->isoFormat('MMMM YYYY'),
            'rows' => $rows, 'total' => $rows->sum('done'),
            'showMoney' => $showMoney,
            'sumRevenue' => $rows->sum('revenue'),
            'sumClinic' => $rows->sum('clinic'),
            'sumDoctors' => $rows->sum('doctorShare'),
            'defaultPercent' => Revenue::defaultPercent(),
            // متوسط قيمة الكشف: إجمالي القيمة ÷ عدد الكشوفات (مش متوسط كشف الدكتور لوحده)
            'avgFee' => $rows->sum('done') > 0 ? $rows->sum('revenue') / $rows->sum('done') : 0.0,
        ]);
    }

    /** CSV بترميز UTF-8 مع BOM: بيتفتح في Excel مباشرة. */
    public function export(Request $request)
    {
        $m = $this->month($request);
        Audit::log('report.exported');
        $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : (string) $v;
        $showMoney = $request->user()->isOwner();
        $rows = $this->rows($m, $showMoney);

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
        }, 'visits-'.$m->format('Y-m').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
