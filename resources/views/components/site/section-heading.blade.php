{{-- Section title with optional subtitle and an action on the right. --}}
@props(['title', 'subtitle' => null, 'id' => null])
<div {{ $attributes->merge(['class' => 'mb-7 flex flex-wrap items-end justify-between gap-4']) }}>
    <div>
        <h2 @if ($id) id="{{ $id }}" @endif class="text-3xl font-black tracking-tight sm:text-[34px]">{{ $title }}</h2>
        @if ($subtitle)
            <p class="mt-2 text-[17px] text-ink-muted">{{ $subtitle }}</p>
        @endif
    </div>
    {{ $slot }}
</div>
