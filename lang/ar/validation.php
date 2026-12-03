<?php

return [
    'required' => ':attribute مطلوب.',
    'email' => ':attribute لازم يكون إيميل صحيح.',
    'string' => 'القيمة لازم تكون نص.',
    'confirmed' => 'تأكيد :attribute مش متطابق.',
    'unique' => ':attribute ده مستخدم قبل كده.',
    'exists' => ':attribute المختار مش موجود.',
    'regex' => 'صيغة :attribute مش صحيحة.',
    'date_format' => 'صيغة :attribute مش صحيحة.',
    'min' => ['string' => 'لازم يكون :min حروف على الأقل.'],
    'max' => ['string' => 'لازم ميزيدش عن :max حرف.'],
    'password' => [
        'letters' => 'كلمة السر لازم فيها حرف واحد على الأقل.',
        'mixed' => 'كلمة السر لازم فيها حروف كبيرة وصغيرة.',
        'numbers' => 'كلمة السر لازم فيها رقم واحد على الأقل.',
        'symbols' => 'كلمة السر لازم فيها رمز واحد على الأقل.',
        'uncompromised' => 'كلمة السر دي ظهرت في تسريبات. اختار غيرها.',
    ],
    'custom' => [],
    'attributes' => [
        'name' => 'الاسم', 'email' => 'الإيميل', 'phone' => 'الموبايل', 'password' => 'كلمة السر',
        'patient_name' => 'اسم المريض', 'patient_phone' => 'رقم الموبايل', 'date' => 'اليوم', 'time' => 'الميعاد',
        'doctor_id' => 'الدكتور', 'fee' => 'سعر الكشف', 'specialty' => 'التخصص',
    ],

    'attributes' => [
        'name' => 'الاسم', 'username' => 'اسم المستخدم', 'email' => 'الإيميل',
        'password' => 'كلمة السر', 'password_confirmation' => 'تأكيد كلمة السر',
        'phone' => 'الموبايل', 'patient_phone' => 'موبايل المريض', 'patient_name' => 'اسم المريض',
        'doctor_id' => 'الدكتور', 'specialty_id' => 'التخصص', 'service_id' => 'الخدمة',
        'date' => 'التاريخ', 'time' => 'الوقت', 'start_time' => 'وقت البداية', 'end_time' => 'وقت النهاية',
        'price' => 'السعر', 'fee' => 'قيمة الكشف', 'slot_minutes' => 'مدة الجلسة',
        'description' => 'الوصف', 'notes' => 'الملاحظات', 'icon' => 'الأيقونة', 'code' => 'الكود',
        'title' => 'العنوان', 'message' => 'الرسالة', 'amount' => 'المبلغ', 'reason' => 'السبب', 'role' => 'الدور',
    ],
];
