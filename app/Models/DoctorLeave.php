<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DoctorLeave extends Model
{
    public $timestamps = false;

    protected $table = 'doctor_leaves';

    protected $casts = ['date' => 'date'];

    protected $fillable = ['doctor_id', 'date', 'reason'];
}
