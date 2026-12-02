<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // مسار 4: قفل جدول الدكتور — المالك/المدير يقدر يقفل تعديل الدكتور لجدوله (ساعاته وإجازاته)
    public function up(): void
    {
        if (Schema::hasTable('doctors') && ! Schema::hasColumn('doctors', 'schedule_locked')) {
            Schema::table('doctors', fn (Blueprint $b) => $b->boolean('schedule_locked')->default(false));
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('doctors') && Schema::hasColumn('doctors', 'schedule_locked')) {
            Schema::table('doctors', fn (Blueprint $b) => $b->dropColumn('schedule_locked'));
        }
    }
};
