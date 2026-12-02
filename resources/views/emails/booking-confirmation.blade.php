@extends('emails.layout')
@section('title', 'تأكيد الحجز')
@section('content')
<p>تم تأكيد ميعادك ✔</p>
<table role="presentation" cellpadding="6" style="width:100%;background:#f8fafc;border-radius:12px">
    <tr><td style="color:#64748b">الدكتور</td><td><b>{{ $doctor }}</b></td></tr>
    <tr><td style="color:#64748b">اليوم</td><td><b>{{ $date }}</b></td></tr>
    <tr><td style="color:#64748b">الساعة</td><td><b>{{ $time }}</b></td></tr>
    <tr><td style="color:#64748b">كود الحجز</td><td><b dir="ltr">{{ $code }}</b></td></tr>
</table>
<p style="color:#64748b;font-size:13px">احتفظ بالكود لمتابعة حالة الحجز. مرفق ملف تقويم (.ics) لو متاح.</p>
@endsection
