<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Version 3:
 * - Staff accounts with a username instead of an email, and the email becomes optional.
 * - Encryption of sensitive data (the patient's mobile, the booking notes and the user's mobile)
 *   plus an HMAC fingerprint for searching by full mobile number without decrypting.
 * The data already in your database is converted automatically during the upgrade.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->unique()->after('email');
            $table->string('email')->nullable()->change();
            $table->text('phone')->nullable()->change(); // it will store the encrypted text
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->text('patient_phone')->change(); // it will store the encrypted text
            $table->string('patient_phone_hmac', 64)->nullable()->index()->after('patient_phone');
        });

        // Version 2 staff (secretary or owner) signed in with their email, so they get a username from the part before @
        // with the same password. Change it after the first sign-in (or create a new owner with clinic:owner).
        $taken = [];
        foreach (DB::table('users')->whereIn('role', ['owner', 'secretary'])->whereNull('username')->orderBy('id')->get(['id', 'email']) as $u) {
            $base = strtolower(preg_replace('/[^a-zA-Z0-9_.-]/', '', explode('@', (string) $u->email)[0])) ?: 'staff';
            $base = substr(str_pad($base, 3, '0'), 0, 24);
            $name = $base;
            for ($i = 2; isset($taken[$name]) || DB::table('users')->where('username', $name)->exists(); $i++) {
                $name = $base.$i;
            }
            $taken[$name] = true;
            DB::table('users')->where('id', $u->id)->update(['username' => $name]);
        }

        // Converting the existing data to encryption (when it is not encrypted already)
        $key = (string) config('app.key');

        foreach (DB::table('users')->whereNotNull('phone')->select(['id', 'phone'])->cursor() as $row) {
            DB::table('users')->where('id', $row->id)->update(['phone' => $this->encryptIfPlain($row->phone)]);
        }

        foreach (DB::table('appointments')->select(['id', 'patient_phone', 'notes'])->cursor() as $row) {
            $plain = $this->decryptIfEncrypted($row->patient_phone);
            $normalized = preg_replace('/\D/', '', (string) $plain);
            if (str_starts_with($normalized, '20')) {
                $normalized = '0'.substr($normalized, 2);
            }
            DB::table('appointments')->where('id', $row->id)->update([
                'patient_phone' => Crypt::encryptString((string) $plain),
                'patient_phone_hmac' => $normalized !== '' ? hash_hmac('sha256', $normalized, $key) : null,
                'notes' => $row->notes ? $this->encryptIfPlain($row->notes) : null,
            ]);
        }
    }

    public function down(): void
    {
        // Decrypt before shrinking the columns
        foreach (DB::table('users')->whereNotNull('phone')->select(['id', 'phone'])->cursor() as $row) {
            DB::table('users')->where('id', $row->id)->update(['phone' => $this->decryptIfEncrypted($row->phone)]);
        }
        foreach (DB::table('appointments')->select(['id', 'patient_phone', 'notes'])->cursor() as $row) {
            DB::table('appointments')->where('id', $row->id)->update([
                'patient_phone' => $this->decryptIfEncrypted($row->patient_phone),
                'notes' => $row->notes ? $this->decryptIfEncrypted($row->notes) : null,
            ]);
        }

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex(['patient_phone_hmac']);
            $table->dropColumn('patient_phone_hmac');
            $table->string('patient_phone', 20)->change();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
            $table->string('phone', 20)->nullable()->change();
            $table->string('email')->nullable(false)->change();
        });
    }

    private function encryptIfPlain(string $value): string
    {
        try {
            Crypt::decryptString($value);

            return $value; // already encrypted
        } catch (Throwable) {
            return Crypt::encryptString($value);
        }
    }

    private function decryptIfEncrypted(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        try {
            return Crypt::decryptString($value);
        } catch (Throwable) {
            return $value; // still plain text
        }
    }
};
