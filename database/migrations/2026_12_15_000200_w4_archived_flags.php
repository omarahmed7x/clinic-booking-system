<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Path 4: archiving is an archived_at flag that hides the row from the lists (with no separate table)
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
