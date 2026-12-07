{{--
    Course card for grids. Expects a Course, ideally loaded with:
    ->with('user', 'category')->withRatingSummary()->withStudentCount()->withCount('lectures')
--}}
@props(['course'])
@php
    $image = $course->course_image && is_file(public_path($course->course_image)) ? asset($course->course_image) : null;
    $rating = $course->review_avg ? number_format((float) $course->review_avg, 1) : null;
@endphp
<article {{ $attributes->merge(['class' => 'tile group relative flex flex-col overflow-hidden']) }}>
    <div class="relative aspect-[16/9] overflow-hidden bg-brand-soft">
        @if ($image)
            <img src="{{ $image }}" alt="" loading="lazy" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]">
        @else
            <div class="flex h-full items-center justify-center text-sm font-black uppercase tracking-widest text-brand-ink">{{ $course->category?->category_name }}</div>
        @endif
        @if ($course->has_discount)
            <span class="absolute left-3 top-3 rounded-full bg-xp px-2.5 py-1 text-xs font-black text-[#1F1B3A]">-{{ round($course->discount_percent) }}%</span>
        @endif
    </div>
    <div class="flex flex-1 flex-col gap-2.5 p-5">
        <div class="flex flex-wrap items-center gap-2">
            @if ($course->category)
                <x-ui.pill tone="neutral">{{ $course->category->category_name }}</x-ui.pill>
            @endif
            @if ($course->label)
                <x-ui.pill>{{ $course->label }}</x-ui.pill>
            @endif
        </div>
        <h3 class="text-lg font-black leading-snug">
            {{-- The whole card is clickable through this link (see the ::after overlay). --}}
            <a href="{{ $course->url }}" class="text-ink no-underline after:absolute after:inset-0 after:content-['']">{{ $course->course_name }}</a>
        </h3>
        <p class="text-sm font-bold text-ink-muted">
            {{ $course->user?->name }}
            @isset($course->lectures_count) · {{ $course->lectures_count }} pelajaran @endisset
        </p>
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm font-bold text-ink-muted">
            @if ($rating)
                <span class="inline-flex items-center gap-1 text-xp-ink"><x-ui.icon name="star" class="h-4 w-4 text-xp" />{{ $rating }}<span class="sr-only">dari 5</span></span>
                <span>({{ $course->review_count }})</span>
            @endif
            @if (($course->students_count ?? 0) > 0)
                <span>{{ $course->students_count }} siswa</span>
            @endif
        </div>
        <div class="mt-auto flex items-baseline gap-2 pt-1">
            <span class="text-xl font-black">{{ \App\Models\Course::formatPrice($course->price) }}</span>
            @if ($course->has_discount)
                <span class="text-sm font-bold text-ink-faint line-through">{{ \App\Models\Course::formatPrice($course->selling_price) }}</span>
            @endif
        </div>
    </div>
</article>
