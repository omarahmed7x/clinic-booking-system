<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorLeave extends Model
{
    public $timestamps = false;

    protected $table = 'doctor_leaves';

    protected $casts = ['date' => 'date'];

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    protected $fillable = ['doctor_id', 'date', 'reason', 'created_by_role'];
}
