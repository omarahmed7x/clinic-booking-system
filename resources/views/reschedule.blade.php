@extends($layout)

@if ($layout === 'layouts.admin')
    @section('title', 'تغيير ميعاد '.$a->code)
    @section('content')
        @include('partials.reschedule-form')
    @endsection
@else
    @section('page_title', 'تغيير الميعاد')
    @section('page_subtitle', 'اختار يوم وميعاد جديد لحجزك')
    @section('page')
        @include('partials.reschedule-form')
    @endsection
@endif
