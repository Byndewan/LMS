{{-- Read-only star rating (0-5, halves rounded). --}}
@props(['value' => 0, 'size' => 'h-4 w-4'])
@php $full = (int) round((float) $value); @endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-0.5']) }} role="img" aria-label="Rating {{ number_format((float) $value, 1) }} dari 5">
    @for ($i = 1; $i <= 5; $i++)
        <x-ui.icon name="star" class="{{ $size }} {{ $i <= $full ? 'text-xp' : 'text-line' }}" />
    @endfor
</span>
