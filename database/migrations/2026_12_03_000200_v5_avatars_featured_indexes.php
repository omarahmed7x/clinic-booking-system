<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * v5: صور شخصية للموظفين (avatar)، ترتيب وتمييز الأطباء في الصفحة الرئيسية،
 * وفهارس لتسريع الاستعلامات المتكررة (لوحة الحجوزات والتقارير وحساب المواعيد).
 *
 * كل خطوة متكررة بأمان (idempotent): الأعمدة بتتضاف بس لو مش موجودة،
 * والفهارس بتتضاف بس لو العمود موجود والفهرس مش موجود — لأن MySQL مش بيرجع
 * (rollback) أوامر التعديل على الجداول، فلو الميجريشن وقف في النص لأي سبب،
 * إعادة تشغيله بتكمل من غير أخطاء.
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

    /** ضيف فهرس بس لو الجدول والأعمدة موجودين والفهرس مش موجود (بأي اسم على نفس الأعمدة) */
    private function addIndex(string $table, array $cols): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }
        foreach ($cols as $c) {
            if (! Schema::hasColumn($table, $c)) {
                return; // العمود مش موجود (زي paid_at اللي مش في جدول payments أصلاً) — متضيفش فهرس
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
        // ملحوظة: جدول payments مفيهوش عمود paid_at (بيستخدم created_at وعليه فهرس من v4)،
        // فمفيش فهرس paid_at هنا — addIndex كانت هتتخطاه بأمان على أي حال.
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
                // MySQL بيرفض حذف فهرس بيخدم مفتاح أجنبي (1553) — نسيبه، مفيش ضرر من وجوده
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
