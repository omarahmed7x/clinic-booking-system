<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // مسار 4: الدكتور يقفل الحالة بعد ما يخلص روشتته، فبتخرج من قائمته (الاستقبال والإدارة لسه بيشوفوها)
    public function up(): void
    {
        if (Schema::hasTable('appointments') && ! Schema::hasColumn('appointments', 'closed_by_doctor_at')) {
            Schema::table('appointments', fn (Blueprint $b) => $b->timestamp('closed_by_doctor_at')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('appointments') && Schema::hasColumn('appointments', 'closed_by_doctor_at')) {
            Schema::table('appointments', fn (Blueprint $b) => $b->dropColumn('closed_by_doctor_at'));
        }
    }
};
