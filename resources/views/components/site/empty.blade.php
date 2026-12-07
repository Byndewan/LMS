{{-- Empty state. --}}
@props(['title', 'icon' => 'search'])
<div {{ $attributes->merge(['class' => 'card flex flex-col items-center gap-3 px-6 py-14 text-center']) }}>
    <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-surface text-ink-muted"><x-ui.icon :name="$icon" class="h-8 w-8" /></span>
    <p class="text-lg font-black">{{ $title }}</p>
    @if (trim($slot))
        <div class="max-w-md text-ink-muted">{{ $slot }}</div>
    @endif
</div>
