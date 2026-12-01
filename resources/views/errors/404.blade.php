@extends('layouts.auth')
@section('title', 'الصفحة مش موجودة')
@section('heading', '404 - الصفحة مش موجودة')
@section('content')
<p class="text-center text-slate-600">الرابط ده غلط أو الصفحة اتنقلت.</p>
<a href="{{ url('/') }}" class="btn btn-primary w-full">الرجوع للرئيسية</a>
@endsection
