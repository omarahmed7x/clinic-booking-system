@extends('layouts.auth')
@section('title', 'الصفحة انتهت')
@section('heading', '419 - الصفحة انتهت')
@section('content')
<p class="text-center text-slate-600">الصفحة فضلت مفتوحة وقت طويل. ارجع وحاول تاني.</p>
<a href="{{ url('/') }}" class="btn btn-primary w-full">الرجوع للرئيسية</a>
@endsection
