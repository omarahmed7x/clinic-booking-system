<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** سجل إرسال تعليمات الاستلام (من غير أي محتوى طبي). */
class PrescriptionDelivery extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['appointment_id', 'prescription_id', 'sent_by', 'channel', 'verified'];

    protected $casts = ['verified' => 'array', 'created_at' => 'datetime'];
}
