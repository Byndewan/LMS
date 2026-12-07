{{-- Progress bar. color: brand | xp | success --}}
@props(['value' => 0, 'max' => 100, 'color' => 'brand', 'label' => 'Progres', 'size' => 'md'])
@php
    $pct = $max > 0 ? max(0, min(100, round($value / $max * 100))) : 0;
    $bar = ['brand' => 'bg-brand', 'xp' => 'bg-xp', 'success' => 'bg-success'][$color] ?? 'bg-brand';
    $height = ['sm' => 'h-2.5', 'md' => 'h-4', 'lg' => 'h-5'][$size] ?? 'h-4';
@endphp
<div role="progressbar" aria-label="{{ $label }}" aria-valuemin="0" aria-valuemax="{{ $max }}" aria-valuenow="{{ $value }}"
     {{ $attributes->merge(['class' => 'w-full overflow-hidden rounded-full bg-line '.$height]) }}>
    <div class="h-full rounded-full {{ $bar }} transition-[width] duration-500" style="width: {{ $pct }}%"></div>
</div>
