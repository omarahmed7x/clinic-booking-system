<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * v5: profile photos for staff (avatar), ordering and featuring doctors on the home page,
 * and indexes to speed up the repeated queries (the appointments panel, the reports and the slot calculation).
 *
 * Every step is safely repeatable (idempotent): columns are added only when missing,
 * and indexes are added only when the column exists and the index does not, because MySQL does not roll back
 * table alteration commands, so if a migration stopped halfway for any reason,
 * running it again carries on without errors.
 */
return new class extends Migration
{
    /** The names of the indexes on a table (sqlite and mysql) */
    private function existingIndexes(string $table): array
    {
        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            return array_map(fn ($r) => $r->name, DB::select("PRAGMA index_list(\"{$table}\")"));
        }

        return array_map(fn ($r) => $r->Key_name, DB::select("SHOW INDEX FROM `{$table}`"));
    }

    /** The index name as Laravel names it */
    private function indexName(string $table, array $cols): string
    {
        return $table.'_'.implode('_', $cols).'_index';
    }

    /** Add an index only when the table and the columns exist and the index does not (under any name on the same columns) */
    private function addIndex(string $table, array $cols): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }
        foreach ($cols as $c) {
            if (! Schema::hasColumn($table, $c)) {
                return; // The column does not exist (like paid_at, which is not in the payments table at all), so no index is added
            }
        }
        $existing = $this->existingIndexes($table);
        if (in_array($this->indexName($table, $cols), $existing, true)) {
            return;
        }
        Schema::table($table, function (Blueprint $t) use ($cols) {
            $t->index(count($cols) === 1 ? $cols[0] : $cols);
        });
    }

    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            if (! Schema::hasColumn('users', 'avatar_path')) {
                $t->string('avatar_path')->nullable()->after('remember_token');
            }
        });

        Schema::table('doctors', function (Blueprint $t) {
            // Visibility on the home page: featured doctors only, and the rest on the all doctors page
            if (! Schema::hasColumn('doctors', 'is_featured')) {
                $t->boolean('is_featured')->default(true)->after('is_active');
            }
            if (! Schema::hasColumn('doctors', 'sort_order')) {
                $t->unsignedInteger('sort_order')->default(0)->after('is_featured');
            }
        });

        // Performance indexes: the most used filters and orderings
        $this->addIndex('appointments', ['date']);
        $this->addIndex('appointments', ['status']);
        $this->addIndex('appointments', ['doctor_id', 'date']);
        $this->addIndex('payments', ['appointment_id']);
        // Note: the payments table has no paid_at column (it uses created_at, which has had an index since v4),
        // so there is no paid_at index here; addIndex would have skipped it safely in any case.
        $this->addIndex('doctor_breaks', ['doctor_id', 'weekday']);
        $this->addIndex('doctor_leaves', ['doctor_id', 'date']);
        $this->addIndex('doctor_exceptions', ['doctor_id', 'date']);
        $this->addIndex('working_hours', ['doctor_id', 'weekday']);
        $this->addIndex('appointment_status_logs', ['appointment_id']);
    }

    public function down(): void
    {
        $drop = function (string $table, array $cols) {
            if (! Schema::hasTable($table) || ! in_array($this->indexName($table, $cols), $this->existingIndexes($table), true)) {
                return;
            }
            try {
                Schema::table($table, function (Blueprint $t) use ($cols) {
                    $t->dropIndex($cols);
                });
            } catch (QueryException $e) {
                // MySQL refuses to drop an index that serves a foreign key (1553), so it is left in place; having it does no harm
            }
        };
        $drop('appointment_status_logs', ['appointment_id']);
        $drop('working_hours', ['doctor_id', 'weekday']);
        $drop('doctor_exceptions', ['doctor_id', 'date']);
        $drop('doctor_leaves', ['doctor_id', 'date']);
        $drop('doctor_breaks', ['doctor_id', 'weekday']);
        $drop('payments', ['appointment_id']);
        $drop('appointments', ['doctor_id', 'date']);
        $drop('appointments', ['status']);
        $drop('appointments', ['date']);
        Schema::table('doctors', function (Blueprint $t) {
            foreach (['is_featured', 'sort_order'] as $c) {
                if (Schema::hasColumn('doctors', $c)) {
                    $t->dropColumn($c);
                }
            }
        });
        Schema::table('users', function (Blueprint $t) {
            if (Schema::hasColumn('users', 'avatar_path')) {
                $t->dropColumn('avatar_path');
            }
        });
    }
};
