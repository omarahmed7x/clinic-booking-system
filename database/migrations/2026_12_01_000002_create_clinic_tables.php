<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('specialty');
            $table->text('bio')->nullable();
            $table->unsignedInteger('fee')->default(0);            // The examination fee in pounds
            $table->unsignedSmallInteger('slot_minutes')->default(30); // The appointment length
            $table->string('color', 20)->default('#0d9488');        // The avatar colour
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('price')->default(0);
            $table->string('icon', 10)->default('🩺');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Working hours: one row per weekday per doctor (0 = Sunday ... 6 = Saturday)
        Schema::create('working_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->boolean('is_off')->default(false);
            $table->unique(['doctor_id', 'weekday']);
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('patient_name');
            $table->string('patient_phone', 20);
            $table->text('notes')->nullable();
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('status', 20)->default('pending'); // pending | confirmed | cancelled
            // A unique key that prevents a double booking at the database level.
            // It becomes NULL on cancellation, which frees the slot again.
            $table->string('slot_key')->nullable()->unique();
            $table->timestamps();
            $table->index(['date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('working_hours');
        Schema::dropIfExists('services');
        Schema::dropIfExists('doctors');
    }
};
