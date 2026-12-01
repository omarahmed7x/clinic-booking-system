<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = ['name', 'description', 'price', 'icon', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    /**
     * أيقونات الخدمات (SVG حقيقية من components/icon.blade.php).
     * المفتاح اللي بيتخزن في قاعدة البيانات => اسم وصفي.
     */
    public const ICONS = [
        'stethoscope' => 'سماعة طبيب',
        'repeat' => 'متابعة / إعادة',
        'flask' => 'تحاليل',
        'syringe' => 'تطعيم',
        'heart' => 'قلب',
        'baby' => 'أطفال',
        'bone' => 'عظام',
        'sparkles' => 'تجميل',
        'pill' => 'علاج',
        'eye' => 'نظر',
        'tooth' => 'أسنان',
        'brain' => 'نفسي وعصبي',
        'activity' => 'نشاط / طبي عام',
        'scan' => 'أشعة',
    ];
}
