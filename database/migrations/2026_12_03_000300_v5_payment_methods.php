<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** v5: المريض يختار طريقة الدفع وقت الحجز ويقدر يسيب رقم مرجع التحويل أو إيصال. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $t) {
            $t->string('payment_method', 20)->default('cash')->after('amount_due');
            $t->string('payment_reference', 100)->nullable()->after('payment_method');
            $t->string('payment_receipt_path')->nullable()->after('payment_reference');
            $t->index('payment_method');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $t) {
            $t->dropIndex(['payment_method']);
            $t->dropColumn(['payment_method', 'payment_reference', 'payment_receipt_path']);
        });
    }
};
