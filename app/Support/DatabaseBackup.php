<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * نسخ احتياطي واستعادة لقاعدة البيانات كلها من غير أي برامج خارجية
 * (مش mysqldump ولا sqlite3) عشان يشتغل على ويندوز/Laragon زي ما هو.
 *
 * الصيغة: ملف JSON مضغوط gz فيه كل الجداول وصفوفها. البيانات المتشفّرة
 * (موبايل المريض مثلًا) بتتخزن كنص مشفّر زي ما هي، فالاستعادة بترجعها سليمة.
 *
 * حد معروف ومتعمد: الملفات المرفوعة (إيصالات التحويل، الصور الشخصية، اللوجو)
 * مش جزء من قاعدة البيانات، فمش داخلة في النسخة — دي بتتنسخ من فولدر storage/app.
 */
class DatabaseBackup
{
    private const DIR = 'backups';

    /** جداول النظام اللي مالهاش لازمة في النسخة */
    private const EXCLUDE = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

    /** المسار الكامل على القرص (فولدر backups جوه قرص local) */
    public static function path(string $filename = ''): string
    {
        Storage::disk('local')->makeDirectory(self::DIR);

        return Storage::disk('local')->path($filename ? self::DIR.'/'.$filename : self::DIR);
    }

    /** أسماء جداول قاعدة البيانات الحالية (أي درايفر) */
    public static function tables(): array
    {
        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            $rows = DB::select("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name");

            return array_values(array_filter(array_map(fn ($r) => $r->name, $rows), fn ($n) => ! str_starts_with($n, 'sqlite_')));
        }
        // mysql/mariadb
        $rows = DB::select('SHOW TABLES');
        $key = 'Tables_in_'.DB::getDatabaseName();

        return array_map(fn ($r) => $r->$key, $rows);
    }

    /** إنشاء نسخة جديدة. بيرجع اسم الملف. */
    public static function create(): string
    {
        $tables = array_diff(self::tables(), self::EXCLUDE);
        $payload = [
            'meta' => [
                'app' => 'clinic-booking',
                'driver' => DB::getDriverName(),
                'created_at' => now()->toIso8601String(),
                'tables' => count($tables),
            ],
            'tables' => [],
        ];
        foreach ($tables as $table) {
            $payload['tables'][$table] = DB::table($table)->get()
                ->map(fn ($row) => (array) $row)->all();
        }
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new \RuntimeException('تعذّر تحويل البيانات لـ JSON');
        }
        $filename = 'clinic-backup-'.now()->format('Ymd-His').'.json.gz';
        Storage::disk('local')->put(self::DIR.'/'.$filename, gzencode($json, 6));

        return $filename;
    }

    /** قائمة النسخ الموجودة: [name, size, modified] مرتبة من الأحدث */
    public static function list(): array
    {
        return collect(Storage::disk('local')->files(self::DIR))
            ->map(fn ($f) => basename($f))
            ->filter(fn ($n) => str_ends_with($n, '.json.gz'))
            ->map(fn ($n) => [
                'name' => $n,
                'size' => Storage::disk('local')->size(self::DIR.'/'.$n),
                'modified' => Carbon::createFromTimestamp(Storage::disk('local')->lastModified(self::DIR.'/'.$n)),
            ])
            ->sortByDesc('modified')->values()->all();
    }

    /** قراءة وفحص ملف نسخة (من مسار على السيرفر). بيرمي استثناء لو الملف بايظ. */
    public static function readPayload(string $fullPath): array
    {
        $raw = @file_get_contents($fullPath);
        if ($raw === false) {
            throw new \RuntimeException('تعذّرت قراءة الملف');
        }
        $json = @gzdecode($raw);
        if ($json === false) {
            throw new \RuntimeException('الملف مش نسخة احتياطية مضغوطة سليمة');
        }
        $payload = json_decode($json, true);
        if (! is_array($payload) || ($payload['meta']['app'] ?? null) !== 'clinic-booking' || ! is_array($payload['tables'] ?? null)) {
            throw new \RuntimeException('الملف ده مش نسخة احتياطية من النظام ده');
        }

        return $payload;
    }

    /**
     * استعادة: مسح البيانات الحالية في الجداول المذكورة وإرجاع بيانات النسخة.
     * بياخد نسخة أمان من الوضع الحالي الأول وبيرجع اسمها.
     */
    public static function restore(string $fullPath): string
    {
        $payload = self::readPayload($fullPath);
        $safety = self::create();

        // ترتيب الجداول حسب الاعتمادية: الآباء الأول. المسح بيتعمل بالعكس (الأبناء الأول)
        // عشان الاستعادة تشتغل حتى لو مفاتيح الـ FK شغالة (وجوّه ترانزاكشن الاختبارات).
        $names = array_keys($payload['tables']);
        $ordered = self::topologicalOrder($names);

        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF');
        } else {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
        }
        try {
            DB::transaction(function () use ($payload, $ordered, $driver) {
                foreach (array_reverse($ordered) as $table) {
                    if (! in_array($table, self::tables(), true)) {
                        throw new \RuntimeException("جدول مش موجود في القاعدة الحالية: {$table}");
                    }
                    DB::table($table)->delete();
                }
                foreach ($ordered as $table) {
                    $rows = $payload['tables'][$table];
                    foreach (array_chunk($rows, 500) as $chunk) {
                        if ($chunk) {
                            DB::table($table)->insert($chunk);
                        }
                    }
                    // sqlite: رجّع عدّاد الـ autoincrement على أكبر id في النسخة
                    if ($driver === 'sqlite' && in_array('id', array_keys($rows[0] ?? []), true)) {
                        DB::statement("UPDATE sqlite_sequence SET seq = (SELECT COALESCE(MAX(id), 0) FROM \"{$table}\") WHERE name = ?", [$table]);
                    }
                }
            });
        } finally {
            if ($driver === 'sqlite') {
                DB::statement('PRAGMA foreign_keys = ON');
            } else {
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            }
        }

        return $safety;
    }

    /** الجداول اللي الجدول ده بيشاور عليها (آباؤه) بمفاتيح أجنبية */
    private static function parentTables(string $table): array
    {
        if (DB::getDriverName() === 'sqlite') {
            return array_values(array_filter(array_map(
                fn ($r) => $r->table,
                DB::select('PRAGMA foreign_key_list("'.$table.'")')
            ), fn ($t) => $t !== $table));
        }

        return DB::table('information_schema.KEY_COLUMN_USAGE')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', $table)
            ->whereNotNull('REFERENCED_TABLE_NAME')
            ->where('REFERENCED_TABLE_NAME', '!=', $table)
            ->pluck('REFERENCED_TABLE_NAME')->unique()->all();
    }

    /** ترتيب طوبولوجي: الآباء قبل الأبناء. أي جدول مش في القايمة بيتجاهل كاعتمادية. */
    private static function topologicalOrder(array $tables): array
    {
        $set = array_flip($tables);
        $visited = [];
        $order = [];
        $visit = function ($t) use (&$visit, &$visited, &$order, $set) {
            if (($visited[$t] ?? null) === 'done') {
                return;
            }
            if (($visited[$t] ?? null) === 'visiting') {
                return; // دورة (نادر) — نكمل والترتيب التقريبي كافي
            }
            $visited[$t] = 'visiting';
            foreach (self::parentTables($t) as $parent) {
                if (isset($set[$parent])) {
                    $visit($parent);
                }
            }
            $visited[$t] = 'done';
            $order[] = $t;
        };
        foreach ($tables as $t) {
            $visit($t);
        }

        return $order;
    }

    public static function delete(string $filename): bool
    {
        // منع أي محاولة خروج من فولدر النسخ
        if ($filename !== basename($filename)) {
            return false;
        }
        $rel = self::DIR.'/'.$filename;

        return Storage::disk('local')->exists($rel) ? Storage::disk('local')->delete($rel) : false;
    }
}
