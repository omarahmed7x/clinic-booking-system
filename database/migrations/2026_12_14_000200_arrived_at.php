<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // The Today screen: the time the patient arrived at the clinic (for the counter only, not an appointment status)
    public function up(): void
    {
        if (! Schema::hasColumn('appointments', 'arrived_at')) {
            Schema::table('appointments', function (Blueprint $t) {
                $t->timestamp('arrived_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('appointments', 'arrived_at')) {
            Schema::table('appointments', fn (Blueprint $t) => $t->dropColumn('arrived_at'));
        }
    }
};
