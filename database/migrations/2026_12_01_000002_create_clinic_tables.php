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
            $table->unsignedInteger('fee')->default(0);            // سعر الكشف بالجنيه
            $table->unsignedSmallInteger('slot_minutes')->default(30); // مدة الموعد
            $table->string('color', 20)->default('#0d9488');        // لون الأفاتار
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

        // ساعات العمل: صف لكل يوم من أيام الأسبوع لكل دكتور (0 = الأحد ... 6 = السبت)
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
            // مفتاح فريد يمنع الحجز المزدوج على مستوى قاعدة البيانات.
            // بيتحول لـ NULL عند الإلغاء فيرجع الميعاد متاح.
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
