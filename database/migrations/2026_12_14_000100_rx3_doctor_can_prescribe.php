<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // The doctor's permission (layer 3): true by default as the document says, and the owner can withdraw it from any doctor
    public function up(): void
    {
        if (! Schema::hasColumn('doctors', 'can_prescribe')) {
            Schema::table('doctors', function (Blueprint $t) {
                $t->boolean('can_prescribe')->default(true);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('doctors', 'can_prescribe')) {
            Schema::table('doctors', fn (Blueprint $t) => $t->dropColumn('can_prescribe'));
        }
    }
};
