<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * v53: separating services, specialties and providers.
 *
 * - A doctor with more than one specialty (doctor_specialty), keeping doctors.specialty_id as the primary specialty.
 * - A service tied to one or more specialties (service_specialty) with its own booking mode (requires_specialty / requires_doctor).
 * - Who offers what, at what price and for how long (doctor_service).
 * - A snapshot on the appointment: service name, price, duration, provider and specialty at creation time.
 *
 * Every step is safe to repeat (MySQL DDL is not transactional), and down only restores the columns without deleting data.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---------- 1) Services: category, sub-service, booking mode and duration ----------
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
        // Price: NULL is not allowed in the database (the old column is NOT NULL), so the difference is carried by a state field:
        // price_set = 0 means no price set, price_set = 1 with price = 0 means free, and price_set = 1 with price > 0 means paid.
        if (! Schema::hasColumn('services', 'price_set')) {
            Schema::table('services', fn (Blueprint $t) => $t->boolean('price_set')->default(true)->after('price'));
        }

        // ---------- 2) Providers: the profile type ----------
        if (! Schema::hasColumn('doctors', 'provider_type')) {
            Schema::table('doctors', fn (Blueprint $t) => $t->string('provider_type', 20)->default('doctor')->after('name')->index());
        }

        // ---------- 3) The link tables ----------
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
                // A price and duration per doctor per service (both empty means take the default from the service or the doctor)
                $t->unsignedInteger('price')->nullable();
                $t->unsignedSmallInteger('duration_minutes')->nullable();
                $t->boolean('is_active')->default(true);
                // v53: where did this link come from? migration means it was created automatically during the upgrade (a compatibility bridge),
                // and manual means the clinic owner set it themselves. The owner has to see the difference.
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

        // ---------- 4) The appointment snapshot ----------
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

        // ---------- 5) Moving the old data across with no loss ----------
        $this->backfill();
    }

    private function backfill(): void
    {
        // Every specialty a doctor has becomes a row in the link table (a doctor can have more than one specialty from then on)
        if (Schema::hasTable('doctor_specialty') && Schema::hasColumn('doctors', 'specialty_id')) {
            $rows = DB::table('doctors')->whereNotNull('specialty_id')->select('id', 'specialty_id')->get();
            foreach ($rows as $r) {
                $exists = DB::table('doctor_specialty')->where('doctor_id', $r->id)->where('specialty_id', $r->specialty_id)->exists();
                if (! $exists) {
                    DB::table('doctor_specialty')->insert(['doctor_id' => $r->id, 'specialty_id' => $r->specialty_id, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        }

        // Today's behaviour: every doctor offers every service. It is kept exactly so no booking breaks after the upgrade,
        // and the clinic owner can remove any link from the doctor page.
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

        // The booking mode: new examination requires a specialty and a doctor as it does today, and any other service requires a doctor only
        // (its specialty is optional on the current screen), which is what actually happens before the upgrade.
        if (Schema::hasColumn('services', 'requires_specialty')) {
            DB::table('services')->where('is_checkup', true)->update(['requires_specialty' => true, 'requires_doctor' => true]);
            DB::table('services')->where('is_checkup', false)->update(['requires_specialty' => false, 'requires_doctor' => true]);
        }
        if (Schema::hasColumn('services', 'is_reexam')) {
            DB::table('services')->where('name', 'إعادة كشف')->update(['is_reexam' => true]);
        }

        // A snapshot for the old appointments: the name, price, specialty and duration at the time they were made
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
                        // The actual duration from the start and end times (any broken old appointment is ignored)
                        $start = $a->start_time ? substr((string) $a->start_time, 0, 8) : null;
                        $end = $a->end_time ? substr((string) $a->end_time, 0, 8) : null;
                        if ($start && $end) {
                            $mins = (int) round((strtotime('1970-01-01 '.$end) - strtotime('1970-01-01 '.$start)) / 60);
                            if ($mins > 0 && $mins <= 720) {
                                $update['duration_minutes'] = $mins;
                            }
                        }
                        // The old price state: any amount above zero means paid, and zero means no price set
                        $update['price_state'] = ((int) $a->amount_due) > 0 ? 'paid' : 'unset';

                        DB::table('appointments')->where('id', $a->id)->update($update);
                    }
                });
        }
    }

    /** Is there already a foreign key on this column? (important so the migration can run again safely) */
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
            return true; // Not able to confirm? Better to add nothing than to have the migration fail
        }
    }

    public function down(): void
    {
        // The rollback deletes only the new columns and tables. The appointments and the original data stay as they are.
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
        // The three tables (service_specialty, doctor_service, doctor_specialty) are not deleted on rollback:
        // they hold the owner's data (who offers what and at what price, and the specialties tied to each service). The rollback restores
        // the old columns only, so no data is lost, and the old code never reads these tables so it is unaffected.
        // Running the upgrade again afterwards finds the tables in place and carries on without repeating any link.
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
