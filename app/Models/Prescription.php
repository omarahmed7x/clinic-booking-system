<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A patient prescription tied to an appointment. Editing after publishing creates a new version and keeps the old one. */
class Prescription extends Model
{
    protected static function booted(): void
    {
        static::addGlobalScope('notArchived', fn ($q) => $q->whereNull('prescriptions.archived_at'));
    }

    protected $fillable = ['appointment_id', 'doctor_id', 'diagnosis', 'instructions', 'follow_up_date', 'status', 'version', 'published_at', 'attachment_path', 'attachment_mime', 'attachment_name'];

    protected $casts = [
        'diagnosis' => 'encrypted',
        'instructions' => 'encrypted',
        'follow_up_date' => 'date',
        'published_at' => 'datetime',
    ];

    /** @return HasMany<PrescriptionItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PrescriptionItem::class)->orderBy('sort_order');
    }

    /** @return BelongsTo<Appointment, $this> */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    /** Does it have an uploaded (handwritten) prescription image? */
    public function hasAttachment(): bool
    {
        return (bool) $this->attachment_path;
    }

    /** The latest version for a given appointment (whatever its status) */
    public static function latestFor(int $appointmentId): ?self
    {
        return static::where('appointment_id', $appointmentId)->orderByDesc('version')->first();
    }

    /** The latest published version for a given appointment */
    public static function publishedFor(int $appointmentId): ?self
    {
        return static::where('appointment_id', $appointmentId)->where('status', 'published')->orderByDesc('version')->first();
    }

    /** An editable draft version: when the last version is published a new one is created */
    public function editableDraft(): self
    {
        if (! $this->isPublished()) {
            return $this;
        }
        // The attachment is inherited by the new draft (the old file stays with the published version, and a new upload creates a file for the new version)
        $draft = $this->replicate(['status', 'version', 'published_at']);
        $draft->status = 'draft';
        $draft->version = $this->version + 1;
        $draft->published_at = null;
        $draft->save();
        foreach ($this->items as $item) {
            $copy = $item->replicate(['sort_order']);
            $copy->prescription_id = $draft->id;
            $copy->save();
        }

        return $draft->fresh('items');
    }
}
