<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Path 4: the doctor schedule lock, letting the owner or manager stop a doctor editing their own schedule (hours and leave)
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
