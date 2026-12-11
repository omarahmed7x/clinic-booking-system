<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Path 4: who added the leave (the doctor themselves or management)
    public function up(): void
    {
        if (! Schema::hasTable('doctor_leaves') || Schema::hasColumn('doctor_leaves', 'created_by_role')) {
            return;
        }
        Schema::table('doctor_leaves', function (Blueprint $table) {
            $table->string('created_by_role', 20)->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('doctor_leaves', 'created_by_role')) {
            return;
        }
        Schema::table('doctor_leaves', function (Blueprint $table) {
            $table->dropColumn('created_by_role');
        });
    }
};
