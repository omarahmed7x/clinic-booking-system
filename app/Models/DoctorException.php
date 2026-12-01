<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DoctorException extends Model
{
    public $timestamps = false;

    protected $table = 'doctor_exceptions';

    protected $casts = ['date' => 'date'];

    protected $fillable = ['doctor_id', 'date', 'start_time', 'end_time'];
}
