@extends('emails.layout')
@section('title', 'تذكير بميعادك')
@section('content')
<p>تذكير بميعادك مع <b>{{ $doctor }}</b></p>
<p>يوم <b>{{ $date }}</b> الساعة <b>{{ $time }}</b>.</p>
<p>كود الحجز: <b dir="ltr">{{ $code }}</b></p>
<p style="color:#64748b;font-size:13px">لو مش هتقدر تيجي، من فضلك الغي أو غيّر الميعاد عشان حد تاني ياخد مكانك.</p>
@endsection
