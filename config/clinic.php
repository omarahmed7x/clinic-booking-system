<?php

// إعدادات العيادة (بتتغير من ملف .env بدون ما تلمس الكود)
return [
    'name' => env('CLINIC_NAME', 'عيادات الشفاء'),
    'tagline' => env('CLINIC_TAGLINE', 'رعاية طبية بمستوى عالمي.. وبكل اهتمام'),
    'phone' => env('CLINIC_PHONE', '01000000000'),
    // رقم الواتساب بالصيغة الدولية بدون + (مصر: 20 + الرقم بدون صفر)
    'whatsapp' => env('CLINIC_WHATSAPP', '201000000000'),
    'address' => env('CLINIC_ADDRESS', 'الجيزة، حدائق أكتوبر، شارع الخدمات، بجوار المول التجاري'),
    'hours_text' => env('CLINIC_HOURS_TEXT', 'يوميًا من 10 ص حتى 10 م (عدا الجمعة)'),
];
