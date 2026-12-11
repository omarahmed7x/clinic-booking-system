<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A record of collection instructions being sent (with no medical content). */
class PrescriptionDelivery extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['appointment_id', 'prescription_id', 'sent_by', 'channel', 'verified'];

    protected $casts = ['verified' => 'array', 'created_at' => 'datetime'];
}
