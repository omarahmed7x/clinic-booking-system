<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * v36: حذف الحجز بقى «حذف ناعم» (deleted_at) عشان السجل يقدر يستعيده.
 * الميعاد بيتفضّى وقت الحذف (slot_key = null) فالـunique index مش بيمنع حجز جديد في نفس الميعاد.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('appointments', 'deleted_at')) {
            Schema::table('appointments', function (Blueprint $table) {
                $table->timestamp('deleted_at')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('appointments', 'deleted_at')) {
            Schema::table('appointments', function (Blueprint $table) {
                $table->dropColumn('deleted_at');
            });
        }
    }
};
