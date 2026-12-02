<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // مسار 4: الأرشفة = علامة archived_at بتخفي الصف من القوائم (من غير جدول منفصل)
    private const TABLES = ['appointments', 'prescriptions', 'activity_logs'];

    public function up(): void
    {
        foreach (self::TABLES as $t) {
            if (Schema::hasTable($t) && ! Schema::hasColumn($t, 'archived_at')) {
                Schema::table($t, fn (Blueprint $b) => $b->timestamp('archived_at')->nullable());
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $t) {
            if (Schema::hasTable($t) && Schema::hasColumn($t, 'archived_at')) {
                Schema::table($t, fn (Blueprint $b) => $b->dropColumn('archived_at'));
            }
        }
    }
};
