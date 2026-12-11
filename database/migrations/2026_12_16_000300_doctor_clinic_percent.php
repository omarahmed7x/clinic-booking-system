<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Path 4: the clinic's share of the examination fee per doctor (optional; the default comes from the settings)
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
