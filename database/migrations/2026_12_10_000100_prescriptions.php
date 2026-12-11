<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Prescriptions: a new version for every edit after publishing (the history is never erased). Every medical text is encrypted. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prescriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('appointment_id')->index()->constrained()->cascadeOnDelete();
            $t->foreignId('doctor_id')->index()->constrained()->cascadeOnDelete();
            $t->text('diagnosis')->nullable();       // encrypted cast
            $t->text('instructions')->nullable();    // encrypted cast
            $t->date('follow_up_date')->nullable();
            $t->string('status', 10)->default('draft')->index(); // draft | published
            $t->unsignedInteger('version')->default(1);
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
            $t->unique(['appointment_id', 'version']);
        });
        Schema::create('prescription_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('prescription_id')->constrained()->cascadeOnDelete();
            $t->text('drug_name');              // encrypted cast
            $t->text('dose')->nullable();       // encrypted cast
            $t->text('frequency')->nullable();  // encrypted cast
            $t->text('duration')->nullable();   // encrypted cast
            $t->text('instructions')->nullable(); // encrypted cast
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
            $t->index(['prescription_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescription_items');
        Schema::dropIfExists('prescriptions');
    }
};
