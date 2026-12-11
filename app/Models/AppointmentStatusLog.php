<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The appointment status log (who did what and when), shown in the details panel */
class AppointmentStatusLog extends Model
{
    protected $table = 'appointment_status_logs';

    public $timestamps = false;

    protected $fillable = ['appointment_id', 'from_status', 'to_status', 'actor_type', 'actor_id', 'note', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];

    /** @return BelongsTo<Appointment, $this> */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
