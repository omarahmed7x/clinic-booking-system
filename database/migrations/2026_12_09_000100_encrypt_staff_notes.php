<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Encrypting the staff notes that already exist (they were plain text before).
 * It runs idempotently: a value that decrypts is left alone, and a plain one is encrypted.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('appointments')->whereNotNull('staff_notes')->orderBy('id')->each(function ($row) {
            try {
                Crypt::decryptString($row->staff_notes);

                return; // already encrypted
            } catch (Throwable) {
                // plain text, so it is encrypted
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
                return; // already plain
            }
            DB::table('appointments')->where('id', $row->id)->update(['staff_notes' => $plain]);
        });
    }
};
