{{-- HTML fragment for CourseController::SearchCourse (quick search). --}}
@if ($courses->isEmpty())
    <p class="px-3 py-2 font-bold text-ink-muted">Tidak ada course yang cocok.</p>
@else
    <ul class="flex flex-col">
        @foreach ($courses->take(8) as $course)
            <li><a href="{{ $course->url }}" class="block rounded-xl px-3 py-2 font-bold text-ink no-underline hover:bg-surface">{{ $course->course_name }}<span class="block text-sm text-ink-muted">{{ $course->user?->name }}</span></a></li>
        @endforeach
    </ul>
@endif
