<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Support\Audit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * تقرير واحد (صاحب العيادة/المدير): عدد الكشوفات المكتملة («تم الكشف») لكل دكتور في شهر.
 * أعداد بس، من غير أي مبالغ أو إيراد (الدفع كاش في العيادة ومش بيتتبّع في النظام).
 */
class ReportController extends Controller
{
    /** الشهر المطلوب بصيغة Y-m (الافتراضي الشهر الحالي). */
    private function month(Request $request): Carbon
    {
        $r = $request->validate(['month' => 'nullable|date_format:Y-m']);

        return Carbon::createFromFormat('Y-m-d', ($r['month'] ?? today()->format('Y-m')).'-01')->startOfDay();
    }

    /** @return Collection<int, \stdClass> */
    private function rows(Carbon $m)
    {
        $counts = Appointment::query()->where('status', Appointment::COMPLETED)
            ->whereDate('date', '>=', $m->toDateString())->whereDate('date', '<=', $m->copy()->endOfMonth()->toDateString())
            ->selectRaw('doctor_id, count(*) as c')->groupBy('doctor_id')->pluck('c', 'doctor_id');

        return Doctor::orderBy('name')->get(['id', 'name', 'specialty'])
            ->map(function ($d) use ($counts): \stdClass {
                $row = new \stdClass;
                $row->name = (string) $d->name;
                $row->specialty = (string) $d->specialty;
                $row->done = (int) ($counts[$d->id] ?? 0);

                return $row;
            })
            ->sortByDesc('done')->values();
    }

    public function index(Request $request)
    {
        $m = $this->month($request);
        $rows = $this->rows($m);

        return view('admin.reports', [
            'month' => $m->format('Y-m'), 'monthLabel' => $m->locale('ar')->isoFormat('MMMM YYYY'),
            'rows' => $rows, 'total' => $rows->sum('done'),
        ]);
    }

    /** CSV بترميز UTF-8 مع BOM: بيتفتح في Excel مباشرة. */
    public function export(Request $request)
    {
        $m = $this->month($request);
        Audit::log('report.exported');
        $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : (string) $v;
        $rows = $this->rows($m);

        return response()->streamDownload(function () use ($rows, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['الدكتور', 'التخصص', 'عدد الكشوفات (تم الكشف)']);
            foreach ($rows as $r) {
                fputcsv($out, [$safe($r->name), $safe($r->specialty), $r->done]);
            }
            fclose($out);
        }, 'visits-'.$m->format('Y-m').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
