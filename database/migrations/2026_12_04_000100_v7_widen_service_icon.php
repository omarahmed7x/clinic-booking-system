<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * v7: the services.icon column was 10 characters long (for an emoji). SVG icon names like stethoscope are longer,
 * so the insert failed on MySQL/MariaDB in strict mode. It is widened to 30 (safe to run again).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('services') || ! Schema::hasColumn('services', 'icon')) {
            return;
        }
        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `services` MODIFY `icon` VARCHAR(30) NOT NULL DEFAULT 'stethoscope'");
        }
        // sqlite does not enforce the length, so there is nothing to do
    }

    public function down(): void
    {
        // No rollback: narrowing the column could truncate data
    }
};
