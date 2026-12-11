<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * (phase 1 of the master prompt): internal notes on an appointment, temporarily stopping a doctor's bookings, and a waitlist.
 * Every step is safe to repeat (MySQL DDL is not transactional).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('appointments', 'staff_notes')) {
            Schema::table('appointments', function (Blueprint $t) {
                $t->text('staff_notes')->nullable()->after('notes');
            });
        }
        if (! Schema::hasColumn('doctors', 'accepting_bookings')) {
            Schema::table('doctors', function (Blueprint $t) {
                $t->boolean('accepting_bookings')->default(true)->after('is_active');
            });
        }
        if (! Schema::hasTable('waitlist_entries')) {
            Schema::create('waitlist_entries', function (Blueprint $t) {
                $t->id();
                $t->foreignId('doctor_id')->constrained()->cascadeOnDelete();
                $t->string('patient_name', 120);
                $t->text('patient_phone');              // encrypted (encrypted cast)
                $t->string('patient_phone_hmac', 64);   // for searching without decrypting
                $t->date('preferred_date')->nullable();
                $t->text('note')->nullable();
                $t->string('status', 20)->default('waiting'); // waiting | booked | cancelled
                $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
                $t->index(['doctor_id', 'status']);
                $t->index('patient_phone_hmac');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('waitlist_entries');
        Schema::table('appointments', fn (Blueprint $t) => $t->dropColumn('staff_notes'));
        Schema::table('doctors', fn (Blueprint $t) => $t->dropColumn('accepting_bookings'));
    }
};
