@extends('layouts.auth')
@section('title', 'ممنوع')
@section('heading', '403 - ممنوع')
@section('content')
<p class="text-center text-slate-600">مفيش عندك صلاحية تفتح الصفحة دي.</p>
<a href="{{ url('/') }}" class="btn btn-primary w-full">الرجوع للرئيسية</a>
@endsection
