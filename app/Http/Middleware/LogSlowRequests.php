<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Slow-request diagnostics (Omar's request at 3:46 pm: the new booking form keeps loading).
 * Any request taking longer than the threshold is logged with its query count and their total time,
 * so we can tell what is holding the page up on his machine (MySQL/Windows).
 */
class LogSlowRequests
{
    private const THRESHOLD_MS = 1500;

    public function handle(Request $request, Closure $next): Response
    {
        // On MySQL: any query that hangs for more than 5 seconds is cut off with a clear error instead of the page loading forever
        if (DB::connection()->getDriverName() === 'mysql') {
            try {
                DB::statement('SET SESSION max_execution_time = 5000');
            } catch (\Throwable $e) {
                // An old MySQL version or a refused permission: carry on normally, and only the logging stays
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
