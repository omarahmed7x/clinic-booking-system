@extends('layouts.auth')
@section('title', 'تحت الصيانة')
@section('heading', '503 - تحت الصيانة')
@section('content')
<p class="text-center text-slate-600">هنرجع حالًا.</p>
<a href="{{ url('/') }}" class="btn btn-primary w-full">الرجوع للرئيسية</a>
@endsection
