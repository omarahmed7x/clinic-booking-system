<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** م1: إيميل اختياري للمريض (متشفّر) لتأكيد الحجز والتذكير و OTP بدل SMS */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $t) {
            $t->text('patient_email')->nullable()->after('patient_phone_hmac');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $t) {
            $t->dropColumn('patient_email');
        });
    }
};
