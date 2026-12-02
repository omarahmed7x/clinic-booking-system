@extends('emails.layout')
@section('title', 'استعادة كلمة المرور')
@section('content')
<p>أهلًا {{ $name ?? '' }}،</p>
<p>وصلنا طلب لتغيير كلمة المرور. اضغط الزرار ده (الرابط شغال {{ $minutes ?? 60 }} دقيقة):</p>
<p style="text-align:center;margin:24px 0"><a href="{{ $url }}" style="background:#2558eb;color:#fff;text-decoration:none;padding:12px 28px;border-radius:12px;font-weight:bold;display:inline-block">تغيير كلمة المرور</a></p>
<p style="color:#64748b;font-size:13px">لو مطلبتش التغيير، تجاهل الرسالة وحسابك هيفضل زي ما هو.</p>
@endsection
