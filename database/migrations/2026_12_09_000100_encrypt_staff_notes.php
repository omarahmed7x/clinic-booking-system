<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * تشفير ملاحظات الموظفين الموجودة بالفعل (كانت نص صريح قبل كده).
 * بتشتغل idempotent: القيمة اللي تتفك بتتساب، والصريحة بتتشفر.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('appointments')->whereNotNull('staff_notes')->orderBy('id')->each(function ($row) {
            try {
                Crypt::decryptString($row->staff_notes);

                return; // متشفرة أصلًا
            } catch (Throwable) {
                // نص صريح — نشفره
            }
            DB::table('appointments')->where('id', $row->id)->update(['staff_notes' => Crypt::encryptString($row->staff_notes)]);
        });
    }

    public function down(): void
    {
        DB::table('appointments')->whereNotNull('staff_notes')->orderBy('id')->each(function ($row) {
            try {
                $plain = Crypt::decryptString($row->staff_notes);
            } catch (Throwable) {
                return; // صريحة أصلًا
            }
            DB::table('appointments')->where('id', $row->id)->update(['staff_notes' => $plain]);
        });
    }
};
