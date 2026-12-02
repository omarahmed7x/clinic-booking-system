@extends('layouts.account')
@section('title', 'روشتتي - حجز '.$a->code)

@section('content')
<div class="mx-auto max-w-2xl space-y-4">
    <a href="{{ route('account.history') }}" class="btn btn-secondary btn-sm"><x-icon name="arrow-left" class="h-4 w-4" /> رجوع لسجل الكشوفات</a>
    @include('partials.prescription-card', ['p' => $p, 'a' => $a, 'pngPatient' => $a->patient_name])
</div>
@endsection
