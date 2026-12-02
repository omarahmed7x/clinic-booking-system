<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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

    /**
     * إنشاء نسخة جديدة. بيرجع اسم الملف.
     * القراءة بتتعمل chunk بـ 500 صف وبيتكتب على الملف المضغوط على طول (gzwrite)
     * عشان الذاكرة متتمليش مهما كبرت القاعدة. لو $withUploads: zip فيه قاعدة البيانات
     * + الملفات المرفوعة (إيصالات/صور/لوجو) بـ ZipArchive المدمج في PHP — بدون مكتبات خارجية.
     */
    public static function create(bool $withUploads = false): string
    {
        $tables = array_values(array_diff(self::tables(), self::EXCLUDE));
        $filename = 'clinic-backup-'.now()->format('Ymd-His').'.json.gz';
        $path = self::path($filename);

        $gz = gzopen($path, 'wb6');
        if ($gz === false) {
            throw new \RuntimeException('تعذّر إنشاء ملف النسخة');
        }
        gzwrite($gz, '{"meta":'.json_encode([
            'app' => 'clinic-booking',
            'driver' => DB::getDriverName(),
            'created_at' => now()->toIso8601String(),
            'tables' => count($tables),
        ], JSON_UNESCAPED_UNICODE).',"tables":{');
        $firstTable = true;
        foreach ($tables as $table) {
            gzwrite($gz, ($firstTable ? '' : ',').json_encode((string) $table).':[');
            $firstTable = false;
            $firstRow = true;
            self::eachRow($table, function (array $row) use ($gz, &$firstRow) {
                gzwrite($gz, ($firstRow ? '' : ',').json_encode($row, JSON_UNESCAPED_UNICODE));
                $firstRow = false;
            });
            gzwrite($gz, ']');
        }
        gzwrite($gz, '}}');
        gzclose($gz);

        return $withUploads ? self::zipWithUploads($filename) : $filename;
    }

    /** قراءة جدول على دفعات (chunkById لو فيه id، وإلا chunk مرتّب بأول عمود) */
    private static function eachRow(string $table, \Closure $cb): void
    {
        $cols = Schema::getColumnListing($table);
        if (in_array('id', $cols, true)) {
            DB::table($table)->chunkById(500, fn ($rows) => $rows->each(fn ($r) => $cb((array) $r)));
        } elseif ($cols) {
            DB::table($table)->orderBy($cols[0])->chunk(500, fn ($rows) => $rows->each(fn ($r) => $cb((array) $r)));
        }
    }

    /** zip فيه ملف قاعدة البيانات + كل الملفات المرفوعة (ما عدا فولدر النسخ نفسه) */
    private static function zipWithUploads(string $jsonGz): string
    {
        $zipName = preg_replace('/\.json\.gz$/', '.zip', $jsonGz);
        $zip = new \ZipArchive;
        if ($zip->open(self::path($zipName), \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('تعذّر إنشاء ملف zip');
        }
        $zip->addFile(self::path($jsonGz), 'database/'.$jsonGz);
        foreach (Storage::disk('local')->allFiles() as $f) {
            if (str_starts_with($f, self::DIR.'/')) {
                continue; // فولدر النسخ نفسه مستثنى
            }
            $zip->addFile(Storage::disk('local')->path($f), 'uploads/'.$f);
        }
        $zip->close();

        return $zipName;
    }

    /** مسح النسخ الأقدم من N يوم — مع الاحتفاظ بآخر 3 نسخ مهما كان */
    public static function prune(int $days): int
    {
        $cutoff = now()->subDays($days);
        $deleted = 0;
        foreach (self::list() as $i => $b) {
            if ($i < 3) {
                continue; // آخر 3 نسخ ميتمسحوش أبدًا
            }
            if ($b['modified']->lt($cutoff) && self::delete($b['name'])) {
                $deleted++;
            }
        }

        return $deleted;
    }

    /** قائمة النسخ الموجودة: [name, size, modified] مرتبة من الأحدث */
    public static function list(): array
    {
        return collect(Storage::disk('local')->files(self::DIR))
            ->map(fn ($f) => basename($f))
            ->filter(fn ($n) => str_ends_with($n, '.json.gz') || str_ends_with($n, '.zip'))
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
        if (str_starts_with($raw, 'PK')) {
            throw new \RuntimeException('ده ملف zip كامل. افتحه وارفع ملف قاعدة البيانات اللي جواه في فولدر database/ (امتداده json.gz).');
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
        // وضع الروشتات الحالي (مفتاح الإيقاف الطارئ) ما بيرجعش لقيمة قديمة بالاستعادة
        $keep = Setting::query()->whereIn('key', Prescriptions::PRESERVED_KEYS)->pluck('value', 'key')->all();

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

        foreach (Prescriptions::PRESERVED_KEYS as $k) {
            if (array_key_exists($k, $keep)) {
                Setting::put($k, $keep[$k]);
            } else {
                Setting::query()->where('key', $k)->delete();
                Setting::flush();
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

    /**
     * فحص سلامة نسخة: gz + JSON + عدد الجداول والصفوف. بيرمي استثناء لو بايظة.
     * لو zip بيفحص ملف القاعدة اللي جواه. بيرجع ['tables'=>..., 'rows'=>...].
     */
    public static function verify(string $filename): array
    {
        if ($filename !== basename($filename)) {
            throw new \RuntimeException('اسم ملف غير صالح');
        }
        $full = self::path($filename);
        if (! is_file($full)) {
            throw new \RuntimeException('النسخة مش موجودة');
        }
        $tmp = null;
        if (str_ends_with($filename, '.zip')) {
            $zip = new \ZipArchive;
            if ($zip->open($full) !== true) {
                throw new \RuntimeException('ملف zip بايظ');
            }
            $inner = null;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                if (str_ends_with((string) $zip->getNameIndex($i), '.json.gz')) {
                    $inner = $zip->getNameIndex($i);
                }
            }
            if ($inner === null) {
                throw new \RuntimeException('مفيش ملف قاعدة بيانات جوه الـ zip');
            }
            $tmp = tempnam(sys_get_temp_dir(), 'bk');
            file_put_contents($tmp, $zip->getFromName($inner));
            $zip->close();
            $full = $tmp;
        }
        try {
            $payload = self::readPayload($full);
        } finally {
            if ($tmp) {
                @unlink($tmp);
            }
        }
        $rows = array_sum(array_map('count', $payload['tables']));
        if (($payload['meta']['tables'] ?? null) !== count($payload['tables'])) {
            throw new \RuntimeException('عدد الجداول مش مطابق للبيانات الوصفية');
        }

        return ['tables' => count($payload['tables']), 'rows' => $rows];
    }

    /** نسخ الملف لقرص خارجي متوافق مع S3 لو متظبط (BACKUP_REMOTE_DISK). بيرجع اسم القرص أو null. */
    public static function copyRemote(string $filename): ?string
    {
        $disk = config('clinic.backup_remote_disk');
        if (! $disk || ! array_key_exists($disk, config('filesystems.disks', []))) {
            return null;
        }
        $stream = fopen(self::path($filename), 'rb');
        try {
            Storage::disk($disk)->put('clinic-backups/'.$filename, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        return $disk;
    }

    public static function delete(string $filename): bool
    {
        // منع أي محاولة خروج من فولدر النسخ
        if ($filename !== basename($filename) || (! str_ends_with($filename, '.json.gz') && ! str_ends_with($filename, '.zip'))) {
            return false;
        }
        $rel = self::DIR.'/'.$filename;

        return Storage::disk('local')->exists($rel) ? Storage::disk('local')->delete($rel) : false;
    }
}
