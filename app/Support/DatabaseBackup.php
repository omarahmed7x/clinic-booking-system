<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Backup and restore of the whole database with no external programs
 * (not mysqldump and not sqlite3), so it works on Windows/Laragon as it is.
 *
 * The format: a gzipped JSON file holding every table and its rows. Encrypted data
 * (a patient's mobile, for example) is stored as the encrypted text it is, so a restore brings it back intact.
 *
 * A known and deliberate limit: the uploaded files (profile photos, the logo)
 * are not part of the database, so they are not in the dump; they are copied from the storage/app folder.
 */
class DatabaseBackup
{
    private const DIR = 'backups';

    /** System tables that are of no use in a dump */
    private const EXCLUDE = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

    /** The full path on disk (the backups folder inside the local disk) */
    public static function path(string $filename = ''): string
    {
        Storage::disk('local')->makeDirectory(self::DIR);

        return Storage::disk('local')->path($filename ? self::DIR.'/'.$filename : self::DIR);
    }

    /** The table names of the current database (any driver) */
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
     * Creating a new dump. It returns the file name.
     * Reading happens in chunks of 500 rows and is written to the gzipped file as it goes (gzwrite)
     * so memory never fills however large the database grows. With $withUploads: a zip holding the database
     * plus the uploaded files (photos and logo) using the ZipArchive built into PHP, with no external libraries.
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

    /** Reading a table in batches (chunkById when it has an id, otherwise a chunk ordered by the first column) */
    private static function eachRow(string $table, \Closure $cb): void
    {
        $cols = Schema::getColumnListing($table);
        if (in_array('id', $cols, true)) {
            DB::table($table)->chunkById(500, fn ($rows) => $rows->each(fn ($r) => $cb((array) $r)));
        } elseif ($cols) {
            DB::table($table)->orderBy($cols[0])->chunk(500, fn ($rows) => $rows->each(fn ($r) => $cb((array) $r)));
        }
    }

    /** A zip holding the database file plus every uploaded file (apart from the backups folder itself) */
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
                continue; // The backups folder itself is excluded
            }
            $zip->addFile(Storage::disk('local')->path($f), 'uploads/'.$f);
        }
        $zip->close();

        return $zipName;
    }

    /** Deleting dumps older than N days, always keeping the last 3 whatever their age */
    public static function prune(int $days): int
    {
        $cutoff = now()->subDays($days);
        $deleted = 0;
        foreach (self::list() as $i => $b) {
            if ($i < 3) {
                continue; // The last 3 dumps are never deleted
            }
            if ($b['modified']->lt($cutoff) && self::delete($b['name'])) {
                $deleted++;
            }
        }

        return $deleted;
    }

    /** The list of existing dumps: [name, size, modified], newest first */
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

    /** Reading and checking a dump file (from a path on the server). It throws when the file is corrupt. */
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
     * Restoring: clearing the current data in the listed tables and putting the dump's data back.
     * It takes a safety dump of the current state first and returns its name.
     */
    public static function restore(string $fullPath): string
    {
        $payload = self::readPayload($fullPath);
        $safety = self::create();
        // The current prescription mode (the emergency kill switch) is not rolled back to an old value by a restore
        $keep = Setting::query()->whereIn('key', Prescriptions::PRESERVED_KEYS)->pluck('value', 'key')->all();

        // Tables are ordered by dependency, parents first. Deletion runs the other way (children first)
        // so a restore works even with foreign keys enforced (and inside the test transaction).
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
                    // sqlite: reset the autoincrement counter to the highest id in the dump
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

    /** The tables this table points at (its parents) through foreign keys */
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

    /** A topological order: parents before children. Any table not in the list is ignored as a dependency. */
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
                return; // A cycle (rare), so carry on; the approximate order is enough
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
     * Checking the integrity of a dump: gz, JSON, and the table and row counts. It throws when the file is corrupt.
     * For a zip it checks the database file inside. Returns ['tables'=>..., 'rows'=>...].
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

    /** Copying the file to an S3-compatible disk when one is set up (BACKUP_REMOTE_DISK). Returns the disk name or null. */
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
        // Blocking any attempt to escape the backups folder
        if ($filename !== basename($filename) || (! str_ends_with($filename, '.json.gz') && ! str_ends_with($filename, '.zip'))) {
            return false;
        }
        $rel = self::DIR.'/'.$filename;

        return Storage::disk('local')->exists($rel) ? Storage::disk('local')->delete($rel) : false;
    }
}
