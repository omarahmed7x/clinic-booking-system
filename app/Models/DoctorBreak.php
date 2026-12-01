<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DoctorBreak extends Model
{
    public $timestamps = false;

    protected $table = 'doctor_breaks';

    protected $fillable = ['doctor_id', 'weekday', 'start_time', 'end_time'];
}
