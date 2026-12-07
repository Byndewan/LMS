{{-- Small label. tone: brand | success | danger | xp | neutral --}}
@props(['tone' => 'brand'])
@php
    $tones = [
        'brand' => 'bg-brand-soft text-brand-ink',
        'success' => 'bg-success-soft text-success-ink',
        'danger' => 'bg-danger-soft text-danger-ink',
        'xp' => 'bg-xp/20 text-xp-ink',
        'neutral' => 'bg-surface text-ink-muted',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full px-3 py-1 text-[13px] font-extrabold '.($tones[$tone] ?? $tones['brand'])]) }}>{{ $slot }}</span>
