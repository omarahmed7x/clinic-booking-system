<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // مسار 4: نسبة العيادة من الكشف لكل دكتور (اختياري، والافتراضي من الإعدادات)
    public function up(): void
    {
        if (Schema::hasTable('doctors') && ! Schema::hasColumn('doctors', 'clinic_percent')) {
            Schema::table('doctors', fn (Blueprint $b) => $b->unsignedTinyInteger('clinic_percent')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('doctors') && Schema::hasColumn('doctors', 'clinic_percent')) {
            Schema::table('doctors', fn (Blueprint $b) => $b->dropColumn('clinic_percent'));
        }
    }
};
