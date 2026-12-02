@extends('emails.layout')
@section('title', 'كود تأكيد الحجز')
@section('content')
<p>كود تأكيد حجزك:</p>
<p style="text-align:center;margin:24px 0"><span dir="ltr" style="display:inline-block;background:#f1f5f9;border-radius:12px;padding:12px 28px;font-size:28px;letter-spacing:6px;font-weight:bold">{{ $code }}</span></p>
<p style="color:#64748b;font-size:13px">الكود صالح {{ $minutes }} دقائق. متشاركوش مع حد.</p>
@endsection
