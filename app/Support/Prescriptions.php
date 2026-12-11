<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\User;

/**
 * The single source of the decision for the prescriptions module (the emergency kill switch).
 * Setting::get('prescriptions_mode') must never be checked anywhere else: everything asks here.
 *
 * Layer 1: PRESCRIPTIONS_ENABLED in .env (for the developer). Layer 2: prescriptions_mode (for the owner): on / frozen / off.
 * Any value that is not understood means off (fail closed). Switching off hides and blocks; it deletes no data.
 */
class Prescriptions
{
    public const ON = 'on';

    public const FROZEN = 'frozen';

    public const OFF = 'off';

    public const MODES = [self::ON, self::FROZEN, self::OFF];

    public static function layer1(): bool
    {
        return (bool) config('clinic.prescriptions.enabled', true);
    }

    /** The clinic's stored mode (without layer 1). */
    public static function storedMode(): string
    {
        $v = Setting::get('prescriptions_mode', self::ON);

        return in_array($v, self::MODES, true) ? $v : self::OFF;
    }

    /** The effective mode: off when layer 1 is switched off. */
    public static function mode(): string
    {
        return self::layer1() ? self::storedMode() : self::OFF;
    }

    /** Writing, publishing and uploading an image: layer 1 plus the on mode plus the doctor's permission (layer 3). No user means a module check only. */
    public static function canWrite(?User $doctorUser = null): bool
    {
        if (self::mode() !== self::ON) {
            return false;
        }
        if ($doctorUser && $doctorUser->isDoctor()) {
            return (bool) optional($doctorUser->doctorProfile)->can_prescribe;
        }

        return true;
    }

    /** Viewing existing prescriptions (doctor, owner, patient, guest, image download). */
    public static function canRead(): bool
    {
        return in_array(self::mode(), [self::ON, self::FROZEN], true);
    }

    /**
     * v49: who sees the prescription content inside the admin area.
     * The owner always (their right), the doctor on their own appointment (the per-appointment restriction is in the controller),
     * and reception or management only when the owner has turned on receptionist_can_view_prescriptions (off by default).
     */
    public static function canSeeContent(?User $user = null): bool
    {
        if (! self::canRead() || ! $user) {
            return false;
        }
        if ($user->isOwner() || $user->isDoctor()) {
            return true;
        }

        return Setting::get('receptionist_can_view_prescriptions', '0') === '1';
    }

    /** Sending collection instructions (module 2). v52: the user has to see the prescription in the first place (owner, doctor, or reception with the owner's setting). */
    public static function canDeliver(?User $user = null): bool
    {
        return self::canRead() && self::canSeeContent($user);
    }

    /** Requesting a prescription from the doctor (module 2). */
    public static function canRequest(?User $user = null): bool
    {
        return self::mode() === self::ON;
    }

    public static function label(string $mode): string
    {
        return ['on' => 'شغّالة', 'frozen' => 'مجمّدة (قراءة فقط)', 'off' => 'متوقفة'][$mode] ?? 'متوقفة';
    }

    /** Changing the mode (interface or CLI). It stores the last change and writes to the activity log with no medical text. */
    public static function setMode(string $mode, string $reason, string $by): void
    {
        abort_unless(in_array($mode, self::MODES, true), 422);
        $from = self::storedMode();
        Setting::put('prescriptions_mode', $mode);
        Setting::put('prescriptions_changed_at', now()->toIso8601String());
        Setting::put('prescriptions_changed_by', mb_substr($by, 0, 40));
        Setting::put('prescriptions_changed_reason', mb_substr($reason, 0, 200));
        Audit::log('prescriptions.mode_changed', null, null, mb_substr("{$from}→{$mode} ({$by})", 0, 60));
    }

    /** Setting keys that a restore from an old dump must not roll back. */
    public const PRESERVED_KEYS = ['prescriptions_mode', 'prescriptions_changed_at', 'prescriptions_changed_by', 'prescriptions_changed_reason'];
}
