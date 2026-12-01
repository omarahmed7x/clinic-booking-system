<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * v5: صور شخصية للموظفين (avatar)، ترتيب وتمييز الأطباء في الصفحة الرئيسية،
 * وفهارس لتسريع الاستعلامات المتكررة (لوحة الحجوزات والتقارير وحساب المواعيد).
 * الفهارس بتتضاف بس لو مش موجودة (آمنة للتكرار على قواعد فيها فهارس قديمة).
 */
return new class extends Migration
{
    /** أسماء الفهارس الموجودة على جدول (sqlite + mysql) */
    private function existingIndexes(string $table): array
    {
        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            return array_map(fn ($r) => $r->name, DB::select("PRAGMA index_list(\"{$table}\")"));
        }

        return array_map(fn ($r) => $r->Key_name, DB::select("SHOW INDEX FROM `{$table}`"));
    }

    /** اسم الفهرس زي ما لارافيل بيسميه */
    private function indexName(string $table, array $cols): string
    {
        return $table.'_'.implode('_', $cols).'_index';
    }

    private function addIndex(string $table, array $cols): void
    {
        if (! Schema::hasTable($table) || in_array($this->indexName($table, $cols), $this->existingIndexes($table), true)) {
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
            // ظهور في الصفحة الرئيسية: المميزين بس، والباقي في صفحة "كل الأطباء"
            if (! Schema::hasColumn('doctors', 'is_featured')) {
                $t->boolean('is_featured')->default(true)->after('is_active');
            }
            if (! Schema::hasColumn('doctors', 'sort_order')) {
                $t->unsignedInteger('sort_order')->default(0)->after('is_featured');
            }
        });

        // فهارس الأداء: الفلاتر والترتيب الأكثر استخدامًا
        $this->addIndex('appointments', ['date']);
        $this->addIndex('appointments', ['status']);
        $this->addIndex('appointments', ['doctor_id', 'date']);
        $this->addIndex('payments', ['appointment_id']);
        $this->addIndex('payments', ['paid_at']);
        $this->addIndex('doctor_breaks', ['doctor_id', 'weekday']);
        $this->addIndex('doctor_leaves', ['doctor_id', 'date']);
        $this->addIndex('doctor_exceptions', ['doctor_id', 'date']);
        $this->addIndex('working_hours', ['doctor_id', 'weekday']);
        $this->addIndex('appointment_status_logs', ['appointment_id']);
    }

    public function down(): void
    {
        $drop = function (string $table, array $cols) {
            if (in_array($this->indexName($table, $cols), $this->existingIndexes($table), true)) {
                Schema::table($table, function (Blueprint $t) use ($cols) {
                    $t->dropIndex($cols);
                });
            }
        };
        $drop('appointment_status_logs', ['appointment_id']);
        $drop('working_hours', ['doctor_id', 'weekday']);
        $drop('doctor_exceptions', ['doctor_id', 'date']);
        $drop('doctor_leaves', ['doctor_id', 'date']);
        $drop('doctor_breaks', ['doctor_id', 'weekday']);
        $drop('payments', ['paid_at']);
        $drop('payments', ['appointment_id']);
        $drop('appointments', ['doctor_id', 'date']);
        $drop('appointments', ['status']);
        $drop('appointments', ['date']);
        Schema::table('doctors', function (Blueprint $t) {
            $t->dropColumn(['is_featured', 'sort_order']);
        });
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn('avatar_path');
        });
    }
};
