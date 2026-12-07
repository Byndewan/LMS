{{-- Header counters: streak days or XP. --}}
@props(['type' => 'streak', 'value' => 0])
@if ($type === 'streak')
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 text-[17px] font-black text-streak-ink']) }}>
        <x-ui.icon name="flame" class="h-6 w-6 text-streak" />{{ $value }}<span class="sr-only">hari streak</span>
    </span>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 text-[17px] font-black text-xp-ink']) }}>
        <x-ui.icon name="bolt" class="h-6 w-6 text-xp" />{{ number_format((int) $value, 0, ',', '.') }}<span class="sr-only">XP</span>
    </span>
@endif
