@props(['variant' => 'primary', 'size' => 'md', 'icon' => null, 'href' => null, 'type' => 'button', 'iconOnly' => false])
@php
    // مكوّن الزرار الموحّد. variant: primary | secondary | ghost | danger. size: sm | md | lg
    $cls = 'btn btn-'.$variant.($size === 'sm' ? ' btn-sm' : ($size === 'lg' ? ' btn-lg' : '')).($iconOnly ? ' btn-icon' : '');
    $ic = $size === 'sm' ? 'h-4 w-4' : 'h-5 w-5';
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $cls]) }}>@if ($icon)<x-icon :name="$icon" :class="$ic" />@endif{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $cls]) }}>@if ($icon)<x-icon :name="$icon" :class="$ic" />@endif{{ $slot }}</button>
@endif
