<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** روشتة مريض مربوطة بحجز. التعديل بعد النشر بينشئ نسخة جديدة (version) وبيحافظ على القديم. */
class Prescription extends Model
{
    protected $fillable = ['appointment_id', 'doctor_id', 'diagnosis', 'instructions', 'follow_up_date', 'status', 'version', 'published_at'];

    protected $casts = [
        'diagnosis' => 'encrypted',
        'instructions' => 'encrypted',
        'follow_up_date' => 'date',
        'published_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(PrescriptionItem::class)->orderBy('sort_order');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    /** أحدث نسخة لحجز معين (أيًا كانت حالتها) */
    public static function latestFor(int $appointmentId): ?self
    {
        return static::where('appointment_id', $appointmentId)->orderByDesc('version')->first();
    }

    /** أحدث نسخة منشورة لحجز معين */
    public static function publishedFor(int $appointmentId): ?self
    {
        return static::where('appointment_id', $appointmentId)->where('status', 'published')->orderByDesc('version')->first();
    }

    /** نسخة مسودة قابلة للتعديل: لو آخر نسخة منشورة بنعمل نسخة جديدة */
    public function editableDraft(): self
    {
        if (! $this->isPublished()) {
            return $this;
        }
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
