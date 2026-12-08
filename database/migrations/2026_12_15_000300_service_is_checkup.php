<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** عمود «كشف جديد»: الخدمة الوحيدة اللي سعرها لكل دكتور، والباقي سعر واحد للمالك */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('services') && ! Schema::hasColumn('services', 'is_checkup')) {
            Schema::table('services', fn (Blueprint $b) => $b->boolean('is_checkup')->default(false)->after('price'));
        }
        if (Schema::hasTable('services') && Schema::hasColumn('services', 'is_checkup')) {
            DB::table('services')->where('name', 'كشف جديد')->update(['is_checkup' => true]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('services') && Schema::hasColumn('services', 'is_checkup')) {
            Schema::table('services', fn (Blueprint $b) => $b->dropColumn('is_checkup'));
        }
    }
};
