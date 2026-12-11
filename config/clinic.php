<?php

// Clinic settings (changed from .env without touching the code)
return [
    // Demo mode (portfolio): sample data reset daily plus a "demo" banner. Never on a real clinic.
    // v61: filter_var instead of (bool) so "false", "0" and "no" in .env are read correctly
    'demo' => filter_var(env('DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN),
    'name' => env('CLINIC_NAME', 'عيادات الشفاء'),
    // Build stamp, shown in the sidebar and the site footer so the running version is always known
    'build' => env('CLINIC_BUILD', 'v61 · 2026-12-09'),
    'tagline' => env('CLINIC_TAGLINE', 'رعاية طبية بمستوى عالمي.. وبكل اهتمام'),
    'phone' => env('CLINIC_PHONE', '01000000000'),
    // WhatsApp number in international format without the + (Egypt: 20 plus the number without its leading zero)
    'whatsapp' => env('CLINIC_WHATSAPP', '201000000000'),
    'address' => env('CLINIC_ADDRESS', 'الجيزة، حدائق أكتوبر، شارع الخدمات، بجوار المول التجاري'),
    // Optional off-server disk (S3 / Backblaze B2 / Cloudflare R2 / MinIO) for a second copy of the backups. Empty = off.
    'backup_remote_disk' => env('BACKUP_REMOTE_DISK'),
    // Emergency kill switch for prescriptions (layer 1). false = fully off, and the owner cannot switch it back on from the interface.
    'prescriptions' => ['enabled' => (bool) env('PRESCRIPTIONS_ENABLED', true)],
    'hours_text' => env('CLINIC_HOURS_TEXT', 'يوميًا من 10 ص حتى 10 م (عدا الجمعة)'),
];
