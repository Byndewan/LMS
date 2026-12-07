{{--
    Chunky button. <a> when href is given, otherwise <button>.
    variant: primary | secondary | success | danger | xp     size: sm | md | lg
--}}
@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'button'])
@php
    $classes = trim('btn btn-'.$variant.' '.($size === 'md' ? '' : 'btn-'.$size));
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
