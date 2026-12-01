@extends('layouts.auth')
@section('title', 'حصلت مشكلة')
@section('heading', '500 - حصلت مشكلة')
@section('content')
<p class="text-center text-slate-600">حصل خطأ عندنا. حاول تاني بعد شوية.</p>
<a href="{{ url('/') }}" class="btn btn-primary w-full">الرجوع للرئيسية</a>
@endsection
