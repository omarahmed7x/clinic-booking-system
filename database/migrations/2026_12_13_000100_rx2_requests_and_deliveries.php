<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Rx-2: prescription requests from reception to the doctor, plus a log of collection instructions. No column here holds medical content. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prescription_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('status', 20)->default('pending'); // pending|fulfilled|declined|cancelled|expired
            $t->string('reason_code', 30)->nullable();
            $t->text('note')->nullable(); // encrypted (200 characters at most)
            $t->string('decline_code', 30)->nullable();
            $t->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('resolved_at')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->index(['doctor_id', 'status']);
            $t->index('appointment_id');
        });

        Schema::create('prescription_deliveries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('prescription_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('channel', 30)->default('whatsapp_manual');
            $t->json('verified')->nullable(); // the code, name and last 4 phone digits, right or wrong only
            $t->timestamp('created_at')->nullable();
            $t->index(['appointment_id', 'created_at']);
            $t->index(['sent_by', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescription_deliveries');
        Schema::dropIfExists('prescription_requests');
    }
};
