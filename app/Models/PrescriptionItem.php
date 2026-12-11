<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One medicine in a prescription. Every text field is encrypted. */
class PrescriptionItem extends Model
{
    protected $fillable = ['prescription_id', 'drug_name', 'dose', 'frequency', 'duration', 'instructions', 'sort_order'];

    protected $casts = [
        'drug_name' => 'encrypted',
        'dose' => 'encrypted',
        'frequency' => 'encrypted',
        'duration' => 'encrypted',
        'instructions' => 'encrypted',
    ];

    /** @return BelongsTo<Prescription, $this> */
    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }
}
