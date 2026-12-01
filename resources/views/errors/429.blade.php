@extends('layouts.auth')
@section('title', 'محاولات كتير')
@section('heading', '429 - محاولات كتير')
@section('content')
<p class="text-center text-slate-600">استنى دقيقة وحاول تاني.</p>
<a href="{{ url('/') }}" class="btn btn-primary w-full">الرجوع للرئيسية</a>
@endsection
