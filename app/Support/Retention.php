<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Prescription;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Data retention policy (path 4). Off by default: nothing is deleted or archived before the owner explicitly turns it on.
 * Safety: a maximum of 500 rows per type per run, current and future appointments are never touched,
 * and prescriptions are never touched while the prescriptions module is not in the on mode (the kill switch wins).
 */
class Retention
{
    public const CAP = 500;

    /** type => [default days, default mode, is archiving supported, name] */
    public const TYPES = [
        'appointments' => [730, 'archive', true, 'سجلات الحجوزات القديمة (المنتهية فقط)'],
        'prescriptions' => [1825, 'archive', true, 'الروشتات'],
        'notes' => [1095, 'delete', false, 'ملاحظات المرضى (بتتمسح من الحجز القديم)'],
        'receipts' => [730, 'delete', false, 'ملفات قديمة مرفوعة على الحجوزات (الملف بيتمسح)'],
        'activity' => [365, 'archive', true, 'سجلات النشاط'],
    ];

    public static function enabled(): bool
    {
        return Setting::get('retention_enabled', '0') === '1';
    }

    public static function days(string $type): int
    {
        return max(30, (int) Setting::get("retention_{$type}_days", (string) self::TYPES[$type][0]));
    }

    public static function mode(string $type): string
    {
        if (! self::TYPES[$type][2]) {
            return 'delete';
        }
        $m = Setting::get("retention_{$type}_mode", self::TYPES[$type][1]);

        return in_array($m, ['archive', 'delete'], true) ? $m : 'archive';
    }

    /** @return array<string,int> the number of rows per type (in dry-run mode it only counts, with no changes) */
    public static function run(bool $dryRun = false): array
    {
        $out = [];
        if (! self::enabled()) {
            return $out;
        }
        $final = [Appointment::COMPLETED, Appointment::CANCELLED, Appointment::REJECTED, Appointment::NO_SHOW];

        foreach (array_keys(self::TYPES) as $type) {
            $cut = now()->subDays(self::days($type));
            $mode = self::mode($type);
            $out[$type] = match ($type) {
                'appointments' => self::appointments($cut, $mode, $final, $dryRun),
                'prescriptions' => Prescriptions::mode() === Prescriptions::ON ? self::prescriptions($cut, $mode, $dryRun) : 0,
                'notes' => self::notes($cut, $final, $dryRun),
                'receipts' => self::receipts($cut, $final, $dryRun),
                'activity' => self::activity($cut, $mode, $dryRun),
            };
        }
        if (! $dryRun && array_sum($out) > 0) {
            Audit::log('retention.run', null, null, json_encode($out));
        }

        return $out;
    }

    /** A backup before any real permanent deletion (once a day at most) */
    private static function backupBeforeDelete(): void
    {
        $today = 'retention_backup_'.now()->toDateString();
        if (Setting::get($today) === '1') {
            return;
        }
        DatabaseBackup::create(false);
        Setting::put($today, '1');
    }

    private static function appointments($cut, string $mode, array $final, bool $dry): int
    {
        $q = Appointment::query()->whereIn('status', $final)->whereDate('date', '<', $cut->toDateString())->orderBy('id')->limit(self::CAP);
        $ids = $q->pluck('id');
        if ($dry || $ids->isEmpty()) {
            return $ids->count();
        }
        if ($mode === 'delete') {
            self::backupBeforeDelete();
            // v36: appointments now use SoftDeletes, and the retention policy has to delete for real, so forceDelete here is deliberate
            Appointment::withTrashed()->whereIn('id', $ids)->each(fn (Appointment $a) => $a->forceDelete());
        } else {
            Appointment::whereIn('id', $ids)->update(['archived_at' => now()]);
        }

        return $ids->count();
    }

    private static function prescriptions($cut, string $mode, bool $dry): int
    {
        $ids = Prescription::query()->where('created_at', '<', $cut)->orderBy('id')->limit(self::CAP)->pluck('id');
        if ($dry || $ids->isEmpty()) {
            return $ids->count();
        }
        if ($mode === 'delete') {
            self::backupBeforeDelete();
            Prescription::whereIn('id', $ids)->each(function (Prescription $p) {
                PrescriptionAttachment::deleteOwn($p);
                $p->items()->delete();
                $p->delete();
            });
        } else {
            Prescription::whereIn('id', $ids)->update(['archived_at' => now()]);
        }

        return $ids->count();
    }

    private static function notes($cut, array $final, bool $dry): int
    {
        // The notes are encrypted, so the count and the delete work by id rather than by a condition on the text
        $ids = DB::table('appointments')->whereIn('status', $final)->whereDate('date', '<', $cut->toDateString())
            ->where(fn ($w) => $w->whereNotNull('notes')->orWhereNotNull('staff_notes'))->orderBy('id')->limit(self::CAP)->pluck('id');
        if (! $dry && $ids->isNotEmpty()) {
            self::backupBeforeDelete();
            DB::table('appointments')->whereIn('id', $ids)->update(['notes' => null, 'staff_notes' => null]);
        }

        return $ids->count();
    }

    private static function receipts($cut, array $final, bool $dry): int
    {
        $rows = DB::table('appointments')->whereNotNull('payment_receipt_path')->whereIn('status', $final)
            ->whereDate('date', '<', $cut->toDateString())->orderBy('id')->limit(self::CAP)->get(['id', 'payment_receipt_path']);
        if (! $dry && $rows->isNotEmpty()) {
            self::backupBeforeDelete();
            foreach ($rows as $r) {
                Storage::disk('local')->delete($r->payment_receipt_path);
            }
            DB::table('appointments')->whereIn('id', $rows->pluck('id'))->update(['payment_receipt_path' => null]);
        }

        return $rows->count();
    }

    private static function activity($cut, string $mode, bool $dry): int
    {
        $ids = DB::table('activity_logs')->whereNull('archived_at')->where('created_at', '<', $cut)->orderBy('id')->limit(self::CAP)->pluck('id');
        if (! $dry && $ids->isNotEmpty()) {
            if ($mode === 'delete') {
                self::backupBeforeDelete();
                DB::table('activity_logs')->whereIn('id', $ids)->delete();
            } else {
                DB::table('activity_logs')->whereIn('id', $ids)->update(['archived_at' => now()]);
            }
        }

        return $ids->count();
    }
}
