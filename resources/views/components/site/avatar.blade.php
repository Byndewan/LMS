{{-- Profile photo, or the first letter of the name on a tinted circle. --}}
@props(['user', 'size' => 'h-10 w-10 text-base'])
@php $url = $user?->avatarUrl(); @endphp
@if ($url)
    <img src="{{ $url }}" alt="" {{ $attributes->merge(['class' => 'shrink-0 rounded-full object-cover '.$size]) }}>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center justify-center rounded-full bg-brand-soft font-black uppercase text-brand-ink '.$size]) }} aria-hidden="true">{{ mb_substr($user?->name ?? '?', 0, 1) }}</span>
@endif
