<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** ربط عنصر قائمة الانتظار بالحجز الفعلي الناتج عنه (لو اتحجز فعلًا من الاستقبال) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('waitlist_entries', function (Blueprint $t) {
            if (! Schema::hasColumn('waitlist_entries', 'appointment_id')) {
                $t->unsignedBigInteger('appointment_id')->nullable()->index()->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('waitlist_entries', fn (Blueprint $t) => $t->dropColumn('appointment_id'));
    }
};
