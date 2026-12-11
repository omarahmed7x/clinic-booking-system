<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Phase 3: OTP for booking, scheduled reminders and privacy consent, all nullable columns that are safe on existing data
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $t) {
            $t->timestamp('otp_verified_at')->nullable()->after('slot_key');
            $t->timestamp('reminder_sent_at')->nullable();
            $t->timestamp('privacy_consented_at')->nullable();
            $t->index(['status', 'reminder_sent_at'], 'appt_reminder_idx');
        });
        Schema::table('users', function (Blueprint $t) {
            $t->timestamp('privacy_consented_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $t) {
            $t->dropIndex('appt_reminder_idx');
            $t->dropColumn(['otp_verified_at', 'reminder_sent_at', 'privacy_consented_at']);
        });
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn('privacy_consented_at');
        });
    }
};
