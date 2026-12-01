<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * النسخة 4: أدوار (admin/doctor)، تخصصات، جدول الدكتور (استراحات/إجازات/أيام استثنائية)،
 * إعدادات، مدفوعات كاش، و2FA للموظفين. بيانات v3 بتتحوّل تلقائيًا.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('specialties', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('description', 255)->nullable();
            $table->string('icon', 30)->default('stethoscope');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('doctors', function (Blueprint $table) {
            $table->foreignId('specialty_id')->nullable()->after('specialty')->constrained('specialties')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->after('specialty_id')->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('max_per_day')->nullable();
        });

        // التخصصات الموجودة كنص عند الدكاترة تتحوّل لجدول
        foreach (DB::table('doctors')->whereNotNull('specialty')->distinct()->pluck('specialty') as $name) {
            $id = DB::table('specialties')->insertGetId(['name' => $name, 'icon' => 'stethoscope', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('doctors')->where('specialty', $name)->update(['specialty_id' => $id]);
        }

        Schema::create('doctor_breaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday'); // 0 = الأحد
            $table->time('start_time');
            $table->time('end_time');
            $table->index(['doctor_id', 'weekday']);
        });

        Schema::create('doctor_leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('reason', 120)->nullable();
            $table->unique(['doctor_id', 'date']);
        });

        // يوم استثنائي: ساعات مختلفة ليوم معين بدل الجدول الأسبوعي
        Schema::create('doctor_exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->unique(['doctor_id', 'date']);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 60)->primary();
            $table->text('value')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->unsignedInteger('amount_due')->default(0)->after('notes');
        });
        DB::statement('UPDATE appointments SET amount_due = COALESCE((SELECT fee FROM doctors WHERE doctors.id = appointments.doctor_id), 0)');

        // دفع كاش بس. مفيش بيانات كروت. التأكيد مش معناه إنه دفع.
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount');
            $table->string('method', 10)->default('cash');
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index('created_at');
        });

        Schema::table('appointment_status_logs', function (Blueprint $table) {
            $table->string('note', 40)->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->unsignedBigInteger('two_factor_last_step')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['two_factor_secret', 'two_factor_recovery', 'two_factor_confirmed_at', 'two_factor_last_step']));
        Schema::table('appointment_status_logs', fn (Blueprint $t) => $t->dropColumn('note'));
        Schema::dropIfExists('payments');
        Schema::table('appointments', fn (Blueprint $t) => $t->dropColumn('amount_due'));
        Schema::dropIfExists('settings');
        Schema::dropIfExists('doctor_exceptions');
        Schema::dropIfExists('doctor_leaves');
        Schema::dropIfExists('doctor_breaks');
        Schema::table('doctors', function (Blueprint $table) {
            $table->dropUnique(['user_id']); // لازم قبل حذف العمود في SQLite
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('specialty_id');
            $table->dropColumn('max_per_day');
        });
        Schema::dropIfExists('specialties');
    }
};
