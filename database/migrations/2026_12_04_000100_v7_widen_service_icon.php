<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * v7: عمود services.icon كان طوله 10 (للإيموجي). أسماء أيقونات SVG زي "stethoscope" أطول،
 * فكان الإدخال بيفشل على MySQL/MariaDB في الوضع الصارم. نوسّعه لـ 30 (آمن لو اتنفذ تاني).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('services') || ! Schema::hasColumn('services', 'icon')) {
            return;
        }
        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `services` MODIFY `icon` VARCHAR(30) NOT NULL DEFAULT 'stethoscope'");
        }
        // sqlite مش بيفرض الطول فمفيش حاجة تتعمل
    }

    public function down(): void
    {
        // مفيش رجوع: التضييق ممكن يقطع بيانات
    }
};
