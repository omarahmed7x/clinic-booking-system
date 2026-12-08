<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * v53: فصل الخدمات عن التخصصات عن مقدمي الخدمة.
 *
 * - دكتور بأكتر من تخصص (doctor_specialty) مع الحفاظ على doctors.specialty_id كتخصص أساسي.
 * - خدمة بتتخصص لواحد أو أكتر (service_specialty) وبتبقى ليها وضع حجز (requires_specialty/requires_doctor).
 * - مين بيقدّم إيه وبكام وفي قد إيه (doctor_service).
 * - snapshot في الحجز: اسم الخدمة والسعر والمدة ومقدم الخدمة والتخصص وقت الإنشاء.
 *
 * كل خطوة آمنة للتكرار (MySQL DDL مش معاملاتي)، والـ down بيرجّع الأعمدة بس من غير ما يمسح بيانات.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---------- 1) الخدمات: تصنيف + خدمة فرعية + وضع الحجز + المدة ----------
        if (! Schema::hasColumn('services', 'category')) {
            Schema::table('services', fn (Blueprint $t) => $t->string('category', 60)->nullable()->after('description'));
        }
        if (! Schema::hasColumn('services', 'parent_id')) {
            Schema::table('services', fn (Blueprint $t) => $t->foreignId('parent_id')->nullable()->after('category')->constrained('services')->restrictOnDelete());
        }
        if (! Schema::hasColumn('services', 'requires_specialty')) {
            Schema::table('services', fn (Blueprint $t) => $t->boolean('requires_specialty')->default(true)->after('is_checkup'));
        }
        if (! Schema::hasColumn('services', 'requires_doctor')) {
            Schema::table('services', fn (Blueprint $t) => $t->boolean('requires_doctor')->default(true)->after('requires_specialty'));
        }
        if (! Schema::hasColumn('services', 'duration_minutes')) {
            Schema::table('services', fn (Blueprint $t) => $t->unsignedSmallInteger('duration_minutes')->nullable()->after('requires_doctor'));
        }
        if (! Schema::hasColumn('services', 'is_reexam')) {
            Schema::table('services', fn (Blueprint $t) => $t->boolean('is_reexam')->default(false)->after('duration_minutes'));
        }
        // السعر: NULL في قاعدة البيانات مش مسموح (عمود قديم NOT NULL)، فبنفرّق بحقل state:
        // price_set = 0 → السعر غير محدد، price_set = 1 و price = 0 → مجاني، price_set = 1 و price > 0 → مدفوع.
        if (! Schema::hasColumn('services', 'price_set')) {
            Schema::table('services', fn (Blueprint $t) => $t->boolean('price_set')->default(true)->after('price'));
        }

        // ---------- 2) مقدمي الخدمة: نوع الملف ----------
        if (! Schema::hasColumn('doctors', 'provider_type')) {
            Schema::table('doctors', fn (Blueprint $t) => $t->string('provider_type', 20)->default('doctor')->after('name')->index());
        }

        // ---------- 3) جداول الربط ----------
        if (! Schema::hasTable('doctor_specialty')) {
            Schema::create('doctor_specialty', function (Blueprint $t) {
                $t->id();
                $t->foreignId('doctor_id')->constrained()->cascadeOnDelete();
                $t->foreignId('specialty_id')->constrained()->restrictOnDelete();
                $t->timestamps();
                $t->unique(['doctor_id', 'specialty_id']);
                $t->index('specialty_id');
            });
        }

        if (! Schema::hasTable('doctor_service')) {
            Schema::create('doctor_service', function (Blueprint $t) {
                $t->id();
                $t->foreignId('doctor_id')->constrained()->cascadeOnDelete();
                $t->foreignId('service_id')->constrained()->cascadeOnDelete();
                // سعر ومدة لكل دكتور لكل خدمة (فاضيين = خد الافتراضي من الخدمة/الدكتور)
                $t->unsignedInteger('price')->nullable();
                $t->unsignedSmallInteger('duration_minutes')->nullable();
                $t->boolean('is_active')->default(true);
                // v53: الربط ده جاي منين؟ migration = اتعمل تلقائيًا وقت الترقية (جسر توافق)،
                // manual = صاحب العيادة ضبطه بنفسه. صاحب العيادة لازم يشوف الفرق.
                $t->string('source', 20)->default('manual');
                $t->timestamps();
                $t->unique(['doctor_id', 'service_id']);
                $t->index('service_id');
            });
        }

        if (! Schema::hasTable('service_specialty')) {
            Schema::create('service_specialty', function (Blueprint $t) {
                $t->id();
                $t->foreignId('service_id')->constrained()->cascadeOnDelete();
                $t->foreignId('specialty_id')->constrained()->restrictOnDelete();
                $t->timestamps();
                $t->unique(['service_id', 'specialty_id']);
                $t->index('specialty_id');
            });
        }

        // ---------- 4) snapshot الحجز ----------
        if (! Schema::hasColumn('appointments', 'service_name')) {
            Schema::table('appointments', function (Blueprint $t) {
                $t->string('service_name', 100)->nullable()->after('service_id');
                $t->string('provider_name', 100)->nullable()->after('service_name');
                $t->string('specialty_name', 80)->nullable()->after('provider_name');
                $t->unsignedBigInteger('specialty_id')->nullable()->after('specialty_name')->index();
                $t->unsignedSmallInteger('duration_minutes')->nullable()->after('end_time');
                $t->string('price_state', 10)->nullable()->after('amount_due'); // unset | free | paid
                $t->unsignedBigInteger('reexam_of_id')->nullable()->after('price_state')->index();
            });
        }
        if (Schema::hasColumn('appointments', 'specialty_id') && ! $this->hasForeignKey('appointments', 'specialty_id')) {
            Schema::table('appointments', fn (Blueprint $t) => $t->foreign('specialty_id')->references('id')->on('specialties')->restrictOnDelete());
        }
        if (Schema::hasColumn('appointments', 'reexam_of_id') && ! $this->hasForeignKey('appointments', 'reexam_of_id')) {
            Schema::table('appointments', fn (Blueprint $t) => $t->foreign('reexam_of_id')->references('id')->on('appointments')->nullOnDelete());
        }

        // ---------- 5) ترحيل البيانات القديمة من غير فقدان ----------
        $this->backfill();
    }

    private function backfill(): void
    {
        // كل تخصص موجود عند الدكتور بيتحوّل لصف في جدول الربط (الدكتور ممكن يبقى له أكتر من تخصص بعد كده)
        if (Schema::hasTable('doctor_specialty') && Schema::hasColumn('doctors', 'specialty_id')) {
            $rows = DB::table('doctors')->whereNotNull('specialty_id')->select('id', 'specialty_id')->get();
            foreach ($rows as $r) {
                $exists = DB::table('doctor_specialty')->where('doctor_id', $r->id)->where('specialty_id', $r->specialty_id)->exists();
                if (! $exists) {
                    DB::table('doctor_specialty')->insert(['doctor_id' => $r->id, 'specialty_id' => $r->specialty_id, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        }

        // سلوك اليوم: كل دكتور بيقدّم كل الخدمات. بنحافظ عليه بالظبط عشان مفيش حجز يتقفل بعد الترقية،
        // وصاحب العيادة يقدر يشيل أي ربط من صفحة الدكتور.
        if (Schema::hasTable('doctor_service') && Schema::hasTable('services') && Schema::hasTable('doctors')) {
            if (DB::table('doctor_service')->count() === 0) {
                foreach (DB::table('doctors')->select('id')->get() as $d) {
                    foreach (DB::table('services')->select('id')->get() as $s) {
                        DB::table('doctor_service')->insert([
                            'doctor_id' => $d->id, 'service_id' => $s->id, 'is_active' => true, 'source' => 'migration',
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                    }
                }
            }
        }

        // وضع الحجز: «كشف جديد» بيطلب تخصص ودكتور زي اليوم، وأي خدمة تانية بتطلب دكتور بس
        // (التخصص عندها اختياري في الشاشة الحالية) — ده اللي بيحصل فعليًا قبل الترقية.
        if (Schema::hasColumn('services', 'requires_specialty')) {
            DB::table('services')->where('is_checkup', true)->update(['requires_specialty' => true, 'requires_doctor' => true]);
            DB::table('services')->where('is_checkup', false)->update(['requires_specialty' => false, 'requires_doctor' => true]);
        }
        if (Schema::hasColumn('services', 'is_reexam')) {
            DB::table('services')->where('name', 'إعادة كشف')->update(['is_reexam' => true]);
        }

        // snapshot للحجوزات القديمة: الاسم والسعر والتخصص والمدة وقت ما اتعملت
        if (Schema::hasColumn('appointments', 'service_name')) {
            $services = DB::table('services')->get(['id', 'name'])->keyBy('id');
            $doctors = DB::table('doctors')->get(['id', 'name', 'specialty', 'specialty_id'])->keyBy('id');

            DB::table('appointments')->select(['id', 'service_id', 'doctor_id', 'amount_due', 'start_time', 'end_time', 'specialty_name'])
                ->orderBy('id')->chunk(500, function ($rows) use ($services, $doctors) {
                    foreach ($rows as $a) {
                        $doc = $doctors[$a->doctor_id] ?? null;
                        $svc = $a->service_id ? ($services[$a->service_id] ?? null) : null;

                        $update = [
                            'provider_name' => $doc->name ?? null,
                            'specialty_name' => $doc->specialty ?? null,
                            'specialty_id' => $doc->specialty_id ?? null,
                        ];
                        if ($svc) {
                            $update['service_name'] = $svc->name;
                        }
                        // المدة الفعلية من وقت البداية والنهاية (بتتجاهل أي حجز قديم مكسور)
                        $start = $a->start_time ? substr((string) $a->start_time, 0, 8) : null;
                        $end = $a->end_time ? substr((string) $a->end_time, 0, 8) : null;
                        if ($start && $end) {
                            $mins = (int) round((strtotime('1970-01-01 '.$end) - strtotime('1970-01-01 '.$start)) / 60);
                            if ($mins > 0 && $mins <= 720) {
                                $update['duration_minutes'] = $mins;
                            }
                        }
                        // حالة السعر القديمة: أي مبلغ أكبر من صفر = مدفوع، والصفر = غير محدد
                        $update['price_state'] = ((int) $a->amount_due) > 0 ? 'paid' : 'unset';

                        DB::table('appointments')->where('id', $a->id)->update($update);
                    }
                });
        }
    }

    /** هل فيه foreign key على العمود ده بالفعل؟ (مهم عشان الـ migration تتنفذ تاني بأمان) */
    private function hasForeignKey(string $table, string $column): bool
    {
        try {
            $driver = Schema::getConnection()->getDriverName();
            if ($driver === 'sqlite') {
                foreach (DB::select("PRAGMA foreign_key_list('{$table}')") as $fk) {
                    if (($fk->from ?? '') === $column) {
                        return true;
                    }
                }

                return false;
            }

            $rows = DB::select(
                'SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?
                   AND REFERENCED_TABLE_NAME IS NOT NULL',
                [$table, $column]
            );

            return count($rows) > 0;
        } catch (Throwable) {
            return true; // مش قادرين نتأكد؟ منضيفش تاني أحسن ما الـ migration يفشل
        }
    }

    public function down(): void
    {
        // الرجوع بيمسح الأعمدة والجداول الجديدة بس. الحجوزات والبيانات الأصلية زي ما هي.
        if (Schema::hasColumn('appointments', 'service_name')) {
            Schema::table('appointments', function (Blueprint $t) {
                if (Schema::hasColumn('appointments', 'specialty_id')) {
                    try {
                        $t->dropForeign(['specialty_id']);
                    } catch (Throwable) {
                    }
                }
                if (Schema::hasColumn('appointments', 'reexam_of_id')) {
                    try {
                        $t->dropForeign(['reexam_of_id']);
                    } catch (Throwable) {
                    }
                }
                $t->dropColumn(['service_name', 'provider_name', 'specialty_name', 'specialty_id', 'duration_minutes', 'price_state', 'reexam_of_id']);
            });
        }
        // الجداول التلاتة (service_specialty / doctor_service / doctor_specialty) **مش بتتمسح** في الرجوع:
        // فيها بيانات المالك (مين بيقدّم إيه وبكام، والتخصصات المرتبطة بكل خدمة). الرجوع بيرجّع أعمدة
        // الجداول القديمة بس، فمفيش أي فقدان بيانات، والكود القديم مش بيقرا الجداول دي فمش بيتأثر.
        // إعادة الترقية بعد كده بتلاقي الجداول موجودة وبتكمل من غير ما تكرر أي ربط.
        if (Schema::hasColumn('doctors', 'provider_type')) {
            Schema::table('doctors', function (Blueprint $t) {
                try {
                    $t->dropIndex(['provider_type']);
                } catch (Throwable) {
                }
                $t->dropColumn('provider_type');
            });
        }
        if (Schema::hasColumn('services', 'price_set')) {
            Schema::table('services', function (Blueprint $t) {
                foreach (['price_set', 'is_reexam', 'duration_minutes', 'requires_doctor', 'requires_specialty'] as $c) {
                    if (Schema::hasColumn('services', $c)) {
                        $t->dropColumn($c);
                    }
                }
            });
        }
        if (Schema::hasColumn('services', 'parent_id')) {
            Schema::table('services', function (Blueprint $t) {
                try {
                    $t->dropForeign(['parent_id']);
                } catch (Throwable) {
                }
                $t->dropColumn(['parent_id', 'category']);
            });
        }
    }
};
