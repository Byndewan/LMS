{{--
    Student dashboard and course path (F2). $courses: owned courses; $course + $path: the path shown
    (null when the learner owns nothing yet). Right panel: learn/partials/aside.
--}}
@extends('layouts.learn')

@section('title', $course ? $course->course_name : 'Belajar')

@section('topbar')
    <x-ui.stat type="streak" :value="$stats['streak']" />
    <x-ui.stat type="xp" :value="$stats['xp_total']" />
@endsection

@php
    // Zigzag offsets of the path nodes (literal classes so Tailwind keeps them).
    $offsets = ['translate-x-0', 'translate-x-10', 'translate-x-16', 'translate-x-10', 'translate-x-0', '-translate-x-10', '-translate-x-16', '-translate-x-10'];
    $continue = $path?->current();
@endphp

@section('content')
<div class="mx-auto flex max-w-xl flex-col gap-6">

    @if (! $course)
        <x-site.empty title="Belum ada course" icon="book">
            <p class="mb-5">Pilih course pertamamu, lalu jalur belajarnya muncul di sini.</p>
            <x-ui.button :href="route('course.all')">Cari course</x-ui.button>
        </x-site.empty>
    @else
        {{-- Course switcher --}}
        @if ($courses->count() > 1 || ! $courses->contains('id', $course->id))
            <div x-data="{ open: false }" class="relative">
                <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-expanded="false"
                        class="flex w-full items-center justify-between gap-3 rounded-2xl border-2 border-line px-4 py-3 text-left font-black hover:bg-surface">
                    <span class="min-w-0 truncate">{{ $course->course_name }}</span>
                    <x-ui.icon name="chevron-down" class="h-5 w-5 shrink-0 text-ink-muted" />
                </button>
                <div x-show="open" x-cloak @click.outside="open = false" class="card absolute inset-x-0 top-full z-20 mt-2 flex max-h-80 flex-col overflow-y-auto p-2">
                    @foreach ($courses as $c)
                        <a href="{{ route('course.view', $c->id) }}" @if ($c->id === $course->id) aria-current="page" @endif
                           @class(['rounded-xl px-3 py-2.5 font-bold no-underline hover:bg-surface', 'bg-brand-soft text-brand-ink' => $c->id === $course->id, 'text-ink' => $c->id !== $course->id])>
                            {{ $c->course_name }}
                        </a>
                    @endforeach
                    <a href="{{ route('course.all') }}" class="rounded-xl px-3 py-2.5 font-extrabold no-underline hover:bg-surface">+ Tambah course</a>
                </div>
            </div>
        @endif

        {{-- Course header + continue --}}
        <div class="rounded-3xl border-b-[5px] border-brand-dark bg-brand px-6 py-5 text-brand-on">
            <p class="text-sm font-black uppercase tracking-wider opacity-80">{{ $course->category?->category_name }}</p>
            <h1 class="mb-3 text-2xl font-black leading-tight">{{ $course->course_name }}</h1>
            <div class="mb-4 flex items-center gap-3">
                <div class="h-3 flex-1 overflow-hidden rounded-full bg-brand-on/25" role="progressbar" aria-label="Progres course"
                     aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $path->percent() }}">
                    <div class="h-full rounded-full bg-brand-on" style="width: {{ $path->percent() }}%"></div>
                </div>
                <span class="text-sm font-black">{{ $path->percent() }}%</span>
            </div>
            @if ($continue)
                <a href="{{ $continue['url'] }}" class="btn btn-lg w-full border-b-4 border-[#E0A800] bg-xp text-[#1F1B3A] sm:w-auto">
                    {{ $path->lessonsDone ? 'Lanjutkan' : 'Mulai belajar' }}
                </a>
            @elseif ($path->isComplete())
                <p class="flex items-center gap-2 font-black"><x-ui.icon name="trophy" class="h-6 w-6" /> Course selesai. Hebat!</p>
            @endif
            @if ($path->free && $course->sequential)
                <p class="mt-3 text-sm font-bold opacity-80">Mode pratinjau: semua pelajaran terbuka untuk kamu.</p>
            @elseif (! $course->sequential)
                <p class="mt-3 text-sm font-bold opacity-80">Urutan bebas: kamu boleh mulai dari pelajaran mana saja.</p>
            @endif
        </div>

        @if ($path->units->isEmpty())
            <x-site.empty title="Materi belum tersedia" icon="book">Instruktur belum menambahkan unit untuk course ini.</x-site.empty>
        @endif

        {{-- Units --}}
        @foreach ($path->units as $unit)
            <section aria-labelledby="unit-{{ $unit['section']->id }}" class="flex flex-col gap-6">
                <header @class([
                    'flex items-center justify-between gap-4 rounded-2xl border-2 px-5 py-4',
                    'border-brand-tint bg-brand-soft' => $unit['open'],
                    'border-line bg-surface' => ! $unit['open'],
                ])>
                    <div class="min-w-0">
                        <p class="text-sm font-black uppercase tracking-wider text-ink-muted">
                            Unit {{ $unit['number'] }}@if ($unit['section']->level) · {{ $unit['section']->level }}@endif
                        </p>
                        <h2 id="unit-{{ $unit['section']->id }}" class="text-lg font-black leading-snug">{{ $unit['section']->section_title }}</h2>
                    </div>
                    <span class="shrink-0 text-sm font-black text-ink-muted">
                        @if ($unit['done'])
                            <span class="inline-flex items-center gap-1 text-success-ink"><x-ui.icon name="check" class="h-5 w-5" />Selesai</span>
                        @else
                            {{ $unit['lessons_done'] }}/{{ $unit['lessons']->count() }}
                        @endif
                    </span>
                </header>

                <ol class="flex flex-col items-center gap-5 py-2" aria-label="Pelajaran unit {{ $unit['number'] }}">
                    @foreach ($unit['lessons'] as $i => $lesson)
                        @php
                            $lecture = $lesson['lecture'];
                            $state = $lesson['state'];
                            $label = $lecture->lecture_title.' · '.['done' => 'selesai', 'current' => 'berikutnya', 'open' => 'terbuka', 'locked' => 'terkunci'][$state];
                        @endphp
                        <li class="relative {{ $offsets[$i % count($offsets)] }}">
                            @if ($state === 'current')
                                <span class="absolute -top-9 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-xl border-2 border-line bg-page px-3 py-1 text-sm font-black text-brand-ink shadow-sm">Mulai</span>
                            @endif
                            @if ($state === 'locked')
                                <span class="flex h-[72px] w-[72px] items-center justify-center rounded-full border-b-[6px] border-line bg-surface text-ink-faint"
                                      role="img" aria-label="{{ $label }}" title="{{ $lecture->lecture_title }}">
                                    <x-ui.icon name="lock" class="h-7 w-7" />
                                </span>
                            @else
                                <a href="{{ route('learn.lesson', $lecture->id) }}" aria-label="{{ $label }}" title="{{ $lecture->lecture_title }}"
                                   @class([
                                       'flex h-[72px] w-[72px] items-center justify-center rounded-full border-b-[6px] no-underline transition-transform hover:-translate-y-0.5 active:translate-y-0.5',
                                       'border-brand-dark bg-brand text-brand-on' => $state === 'done',
                                       'border-[#E0A800] bg-xp text-[#1F1B3A] shadow-[0_0_0_6px_rgb(var(--c-page)),0_0_0_10px_#FFC53D]' => $state === 'current',
                                       'border-brand-tint bg-brand-soft text-brand-ink' => $state === 'open',
                                   ])>
                                    <x-ui.icon :name="$state === 'done' ? 'check' : ($lecture->hasVideo() ? 'play' : 'book')" class="h-7 w-7" />
                                </a>
                            @endif
                        </li>
                    @endforeach

                    @if ($unit['quiz'])
                        @php $q = $unit['quiz']; @endphp
                        <li class="relative mt-1">
                            @if ($q['state'] === 'current')
                                <span class="absolute -top-9 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-xl border-2 border-line bg-page px-3 py-1 text-sm font-black text-brand-ink shadow-sm">Quiz unit</span>
                            @endif
                            @if ($q['state'] === 'locked')
                                <span class="flex h-[84px] w-[84px] items-center justify-center rounded-3xl border-b-[6px] border-line bg-surface text-ink-faint"
                                      role="img" aria-label="Quiz unit {{ $unit['number'] }} · terkunci">
                                    <x-ui.icon name="trophy" class="h-8 w-8" />
                                </span>
                            @else
                                <a href="{{ route('learn.quiz', ['course' => $course->id, 'section' => $unit['section']->id]) }}"
                                   aria-label="Quiz unit {{ $unit['number'] }} · {{ $q['state'] === 'done' ? 'lulus, nilai terbaik '.$q['best'] : 'terbuka' }}"
                                   @class([
                                       'flex h-[84px] w-[84px] items-center justify-center rounded-3xl border-b-[6px] no-underline transition-transform hover:-translate-y-0.5',
                                       'border-[#B7791F] bg-[#F6C343] text-[#1F1B3A]' => $q['state'] === 'done',
                                       'border-[#E0A800] bg-xp text-[#1F1B3A] shadow-[0_0_0_6px_rgb(var(--c-page)),0_0_0_10px_#FFC53D]' => $q['state'] === 'current',
                                       'border-brand-tint bg-brand-soft text-brand-ink' => $q['state'] === 'open',
                                   ])>
                                    <x-ui.icon name="trophy" class="h-8 w-8" />
                                </a>
                            @endif
                            <p class="mt-2 text-center text-xs font-black uppercase tracking-wider text-ink-muted">
                                Quiz · {{ $q['count'] }} soal{{ $q['best'] !== null ? ' · '.$q['best'] : '' }}
                            </p>
                        </li>
                    @endif
                </ol>
            </section>
        @endforeach

        {{-- Final quiz --}}
        @if ($path->finalQuiz)
            @php $f = $path->finalQuiz; @endphp
            <section class="card flex items-center gap-4 p-5" aria-labelledby="h-final">
                <span @class(['flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl', 'bg-xp text-[#1F1B3A]' => $f['state'] !== 'locked', 'bg-surface text-ink-faint' => $f['state'] === 'locked'])>
                    <x-ui.icon :name="$f['state'] === 'locked' ? 'lock' : 'trophy'" class="h-7 w-7" />
                </span>
                <div class="min-w-0 flex-1">
                    <h2 id="h-final" class="font-black">Quiz akhir course</h2>
                    <p class="text-sm font-bold text-ink-muted">
                        {{ $f['count'] }} soal · lulus {{ $course->pass_mark ?: 75 }}
                        @if ($f['best'] !== null) · nilai terbaik {{ $f['best'] }} @endif
                    </p>
                </div>
                @if ($f['state'] !== 'locked')
                    <x-ui.button :href="route('learn.quiz', ['course' => $course->id])" size="sm" :variant="$f['state'] === 'done' ? 'secondary' : 'primary'">
                        {{ $f['state'] === 'done' ? 'Ulangi' : 'Mulai' }}
                    </x-ui.button>
                @endif
            </section>
        @endif
    @endif
</div>
@endsection

@section('aside')
    @include('learn.partials.aside')
@endsection
