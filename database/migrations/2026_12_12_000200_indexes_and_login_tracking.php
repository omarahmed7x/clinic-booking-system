<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** م2: فهارس للاستعلامات الشائعة + بصمة آخر دخول للموظف (لتنبيه الدخول من شبكة جديدة) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $t) {
            if (! Schema::hasIndex('appointments', ['status', 'date'])) {
                $t->index(['status', 'date']);
            }
            if (! Schema::hasIndex('appointments', ['user_id', 'date'])) {
                $t->index(['user_id', 'date']);
            }
        });
        Schema::table('users', function (Blueprint $t) {
            $t->string('last_login_ip_hash', 64)->nullable();
            $t->timestamp('last_login_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['last_login_ip_hash', 'last_login_at']));
        Schema::table('appointments', function (Blueprint $t) {
            $t->dropIndex(['status', 'date']);
            $t->dropIndex(['user_id', 'date']);
        });
    }
};
