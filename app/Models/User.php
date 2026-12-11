<?php

namespace App\Models;

use App\Notifications\ResetPasswordArabic;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

// Important: the role column is deliberately not in Fillable, so nobody can raise their own permissions from any form.
#[Fillable(['name', 'email', 'username', 'password', 'phone', 'avatar_path'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const PATIENT = 'patient';

    public const SECRETARY = 'secretary';

    public const OWNER = 'owner';

    public const ADMIN = 'admin';

    public const DOCTOR = 'doctor';

    public const ROLE_LABELS = [
        self::PATIENT => 'مريض',
        self::SECRETARY => 'موظف استقبال',
        self::DOCTOR => 'دكتور',
        self::ADMIN => 'مدير العيادة',
        self::OWNER => 'صاحب العيادة',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_confirmed_at' => 'datetime',
            // The user's mobile is encrypted in the database
            'phone' => 'encrypted',
        ];
    }

    /** @return HasMany<Appointment, $this> */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /** The profile photo link (or null when there is none) */
    public function getAvatarUrlAttribute(): ?string
    {
        // Served by the media route (no symlink) plus a version that changes with the last change for caching
        return ($this->avatar_path && Storage::disk('local')->exists($this->avatar_path))
            ? route('media.avatar', $this).'?v='.optional($this->updated_at)->timestamp.'&w=160'
            : null;
    }

    public function isOwner(): bool
    {
        return $this->role === self::OWNER;
    }

    /** The clinic owner or the clinic manager */
    public function isAdminLevel(): bool
    {
        return in_array($this->role, [self::OWNER, self::ADMIN], true);
    }

    public function isDoctor(): bool
    {
        return $this->role === self::DOCTOR;
    }

    /** The secretary or reception */
    public function isSecretary(): bool
    {
        return $this->role === self::SECRETARY;
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null && filled($this->two_factor_secret);
    }

    /** @return HasOne<Doctor, $this> */
    public function doctorProfile(): HasOne
    {
        return $this->hasOne(Doctor::class, 'user_id');
    }

    public function isStaff(): bool
    {
        return in_array($this->role, [self::OWNER, self::ADMIN, self::SECRETARY, self::DOCTOR], true);
    }

    public function isPatient(): bool
    {
        return $this->role === self::PATIENT;
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLE_LABELS[$this->role] ?? $this->role;
    }

    /** Creating an account with a given role (the role is set in code only, never by the user) */
    public static function createWithRole(array $attrs, string $role): self
    {
        $user = new self($attrs);
        $user->role = $role;
        $user->is_active = true;
        $user->save();

        return $user;
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordArabic($token));
    }
}
