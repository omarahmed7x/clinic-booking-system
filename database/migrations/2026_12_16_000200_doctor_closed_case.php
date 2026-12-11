<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Path 4: the doctor closes the case once the prescription is done, so it leaves their list (reception and management still see it)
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
