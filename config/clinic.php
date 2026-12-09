<?php

// إعدادات العيادة (بتتغير من ملف .env بدون ما تلمس الكود)
return [
    // وضع العرض (Portfolio): بيانات تجريبية بتتصفّر دوريًا + شريط «نسخة تجريبية». ممنوع على عيادة حقيقية.
    // v61: filter_var بدل (bool) عشان "false" أو "0" أو "no" تتقرا صح زي ما هي في .env
    'demo' => filter_var(env('DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN),
    'name' => env('CLINIC_NAME', 'عيادات الشفاء'),
    // بصمة النسخة — بتظهر في القايمة الجانبية وفوتر الموقع عشان نعرف بالظبط هو شغّال على أي نسخة
    'build' => env('CLINIC_BUILD', 'v61 · 2026-12-09'),
    'tagline' => env('CLINIC_TAGLINE', 'رعاية طبية بمستوى عالمي.. وبكل اهتمام'),
    'phone' => env('CLINIC_PHONE', '01000000000'),
    // رقم الواتساب بالصيغة الدولية بدون + (مصر: 20 + الرقم بدون صفر)
    'whatsapp' => env('CLINIC_WHATSAPP', '201000000000'),
    'address' => env('CLINIC_ADDRESS', 'الجيزة، حدائق أكتوبر، شارع الخدمات، بجوار المول التجاري'),
    // قرص خارجي (S3 / Backblaze B2 / Cloudflare R2 / MinIO) لنسخة احتياطية تانية بره السيرفر. فاضي = معطّل.
    'backup_remote_disk' => env('BACKUP_REMOTE_DISK'),
    // مفتاح الإيقاف الطارئ للروشتات (الطبقة 1). false = إيقاف كامل ولا يقدر المالك يفتحه من الواجهة.
    'prescriptions' => ['enabled' => (bool) env('PRESCRIPTIONS_ENABLED', true)],
    'hours_text' => env('CLINIC_HOURS_TEXT', 'يوميًا من 10 ص حتى 10 م (عدا الجمعة)'),
];
