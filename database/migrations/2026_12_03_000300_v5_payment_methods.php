<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** v5: the patient chooses the payment method at booking and can leave a transfer reference or a receipt.
 *  Every step is safely repeatable: if the migration stopped halfway, running it again carries on without errors. */
return new class extends Migration
{
    private function indexExists(string $table, string $name): bool
    {
        if (! Schema::hasTable($table)) {
            return false;
        }
        if (DB::getDriverName() === 'sqlite') {
            return collect(DB::select("PRAGMA index_list(\"{$table}\")"))->contains('name', $name);
        }

        return collect(DB::select("SHOW INDEX FROM `{$table}`"))->contains('Key_name', $name);
    }

    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $t) {
            if (! Schema::hasColumn('appointments', 'payment_method')) {
                $t->string('payment_method', 20)->default('cash')->after('amount_due');
            }
            if (! Schema::hasColumn('appointments', 'payment_reference')) {
                $t->string('payment_reference', 100)->nullable()->after('payment_method');
            }
            if (! Schema::hasColumn('appointments', 'payment_receipt_path')) {
                $t->string('payment_receipt_path')->nullable()->after('payment_reference');
            }
        });
        if (Schema::hasColumn('appointments', 'payment_method') && ! $this->indexExists('appointments', 'appointments_payment_method_index')) {
            Schema::table('appointments', function (Blueprint $t) {
                $t->index('payment_method');
            });
        }
    }

    public function down(): void
    {
        if ($this->indexExists('appointments', 'appointments_payment_method_index')) {
            Schema::table('appointments', function (Blueprint $t) {
                $t->dropIndex(['payment_method']);
            });
        }
        Schema::table('appointments', function (Blueprint $t) {
            foreach (['payment_method', 'payment_reference', 'payment_receipt_path'] as $c) {
                if (Schema::hasColumn('appointments', $c)) {
                    $t->dropColumn($c);
                }
            }
        });
    }
};
