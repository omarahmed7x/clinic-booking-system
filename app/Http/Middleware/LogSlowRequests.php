<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * تشخيص البطء (طلب عمر 3:46 م: «حجز جديد» بيفضل يحمّل).
 * أي طلب بياخد أكتر من الحد بيتسجل في اللوج بعدد الاستعلامات وإجمالي وقتها،
 * عشان نعرف على جهازه (MySQL/ويندوز) مين اللي بيعلّق الصفحة.
 */
class LogSlowRequests
{
    private const THRESHOLD_MS = 1500;

    public function handle(Request $request, Closure $next): Response
    {
        // على MySQL: أي استعلام يعلّق أكتر من 5 ثواني يتقطع بخطأ واضح بدل ما الصفحة تفضل تحمّل
        if (DB::connection()->getDriverName() === 'mysql') {
            try {
                DB::statement('SET SESSION max_execution_time = 5000');
            } catch (\Throwable $e) {
                // نسخة MySQL قديمة أو صلاحية مرفوضة: نكمل عادي، التسجيل بس هو اللي بيفضل
            }
        }

        $started = microtime(true);
        $queries = 0;
        $sqlMs = 0.0;
        $slowest = ['sql' => '', 'ms' => 0.0];

        DB::listen(function ($q) use (&$queries, &$sqlMs, &$slowest) {
            $queries++;
            $sqlMs += $q->time;
            if ($q->time > $slowest['ms']) {
                $slowest = ['sql' => mb_substr(preg_replace('/\s+/', ' ', $q->sql) ?? '', 0, 300), 'ms' => (float) $q->time];
            }
        });

        $response = $next($request);
        $ms = (microtime(true) - $started) * 1000;

        if ($ms >= self::THRESHOLD_MS) {
            Log::warning('slow request', [
                'url' => $request->fullUrl(),
                'ms' => (int) $ms,
                'queries' => $queries,
                'sql_ms' => (int) $sqlMs,
                'slowest_ms' => (int) $slowest['ms'],
                'slowest_sql' => $slowest['sql'],
            ]);
        }

        return $response;
    }
}
