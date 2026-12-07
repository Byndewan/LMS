{{-- Lesson player (F2). Time on the lesson is measured by the server (App\Services\LessonProgress). --}}
@extends('layouts.focus')

@section('title', $lecture->lecture_title)
@section('close', route('course.view', $course->id))

@php
    $lessons = $unit['lessons'] ?? collect();
    $embed = $lecture->embedUrl();
    $nativeVideo = (bool) $lecture->video;
    $content = $lecture->contentHtml();
@endphp

@section('progress')
    <x-ui.progress :value="$position + ($progress['done'] ? 1 : 0)" :max="max(1, $lessons->count())" label="Progres unit" />
@endsection

@section('content')
<div x-data="lessonPlayer(@js([
        'pingUrl' => route('learn.lesson.ping', $lecture->id),
        'completeUrl' => route('learn.lesson.complete', $lecture->id),
        'seconds' => $progress['seconds'],
        'required' => $progress['required'],
        'done' => $progress['done'],
        'interval' => (int) config('gamification.lesson.ping_interval'),
        'nativeVideo' => $nativeVideo,
     ]))" class="flex flex-col gap-6">

    <div>
        <p class="text-sm font-black uppercase tracking-wider text-ink-muted">
            Unit {{ $unit['number'] ?? '' }} · Pelajaran {{ $position + 1 }} dari {{ $lessons->count() }}
        </p>
        <h1 class="text-3xl font-black leading-tight tracking-tight">{{ $lecture->lecture_title }}</h1>
    </div>

    @if ($nativeVideo)
        <video class="aspect-video w-full rounded-3xl bg-black" controls controlslist="nodownload" preload="metadata"
               src="{{ route('lecture.video', $lecture->id) }}"
               @play="playing = true" @pause="playing = false" @ended="playing = false; ping()"></video>
    @elseif ($embed)
        <div class="aspect-video w-full overflow-hidden rounded-3xl bg-black">
            <iframe src="{{ $embed }}" title="Video: {{ $lecture->lecture_title }}" class="h-full w-full" loading="lazy"
                    allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen
                    referrerpolicy="strict-origin-when-cross-origin"></iframe>
        </div>
    @endif

    @if ($content !== '')
        <article class="site-prose card p-6 text-[17px]">{!! $content !!}</article>
    @elseif (! $nativeVideo && ! $embed)
        <x-site.empty title="Materi belum diisi" icon="book">Instruktur belum menambahkan isi pelajaran ini.</x-site.empty>
    @endif

    {{-- Celebration after completing --}}
    <section x-show="finished" x-cloak x-transition class="card-raised flex flex-col items-center gap-3 border-success bg-success-soft p-8 text-center" aria-live="polite">
        <span class="flex h-16 w-16 items-center justify-center rounded-full bg-success text-white"><x-ui.icon name="check" class="h-9 w-9" /></span>
        <h2 class="text-2xl font-black text-success-ink">Pelajaran selesai!</h2>
        <p class="text-lg font-black text-xp-ink" x-show="finished && finished.xp > 0" x-text="'+' + (finished ? finished.xp : 0) + ' XP'"></p>
        <p class="font-bold text-ink-muted" x-show="finished && finished.xp === 0">XP untuk pelajaran ini sudah pernah kamu dapat (atau batas XP harian tercapai).</p>
        <p class="font-bold" x-show="finished && finished.stats" x-text="finished && finished.stats ? 'Streak ' + finished.stats.streak + ' hari · hari ini ' + finished.stats.xp_today + '/' + finished.stats.daily_goal + ' XP' : ''"></p>
        <p class="font-black text-success-ink" x-show="finished && finished.course_complete">Selamat, seluruh course sudah selesai!</p>
    </section>

    {{-- Questions to the instructor --}}
    <section class="mt-4" aria-labelledby="h-qa">
        <details class="card p-6" @if ($errors->any()) open @endif>
            <summary class="cursor-pointer text-lg font-black" id="h-qa">Tanya instruktur</summary>
            <form method="POST" action="{{ route('user.question') }}" class="mt-5 flex flex-col gap-4">
                @csrf
                <input type="hidden" name="course_id" value="{{ $course->id }}">
                <x-site.errors />
                <div>
                    <label for="qa-subject" class="label">Topik</label>
                    <input id="qa-subject" name="subject" maxlength="255" class="field" value="{{ old('subject', $lecture->lecture_title) }}">
                </div>
                <div>
                    <label for="qa-question" class="label">Pertanyaan</label>
                    <textarea id="qa-question" name="question" rows="4" maxlength="5000" required class="field">{{ old('question') }}</textarea>
                </div>
                <div><x-ui.button type="submit" variant="secondary">Kirim pertanyaan</x-ui.button></div>
            </form>

            @if ($questions->isNotEmpty())
                <h3 class="mb-3 mt-8 font-black">Pertanyaanmu di course ini</h3>
                <ul class="flex flex-col gap-4">
                    @foreach ($questions as $q)
                        <li class="rounded-2xl border-2 border-line p-4">
                            <p class="font-black">{{ $q->subject ?: 'Pertanyaan' }}</p>
                            <p class="whitespace-pre-line">{{ $q->question }}</p>
                            @foreach ($replies->get($q->id, collect()) as $reply)
                                <div class="mt-3 rounded-xl bg-surface p-3">
                                    <p class="text-sm font-black text-brand-ink">{{ $reply->user?->name ?? 'Instruktur' }}</p>
                                    <p class="whitespace-pre-line">{{ $reply->question }}</p>
                                </div>
                            @endforeach
                            @if ($replies->get($q->id, collect())->isEmpty())
                                <p class="mt-2 text-sm font-bold text-ink-muted">Menunggu jawaban instruktur.</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </details>
    </section>

    {{-- Bottom bar lives inside the component so it can read its state. --}}
    <div class="sticky bottom-0 z-30 -mx-5 mt-auto border-t-2 border-line bg-page px-5 py-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <p class="font-bold text-ink-muted" aria-live="polite">
                <span x-show="!ready" x-text="'Pelajari materinya dulu · tombol aktif dalam ' + left + ' detik'"></span>
                <span x-show="ready && !done" x-cloak>Sudah paham? Tandai selesai.</span>
                <span x-show="done" x-cloak class="text-success-ink">Pelajaran ini sudah selesai.</span>
            </p>
            <div class="flex flex-wrap gap-3">
                <template x-if="!done">
                    <x-ui.button size="lg" @click="complete()" x-bind:disabled="!ready || busy">Selesai</x-ui.button>
                </template>
                <template x-if="done">
                    <div class="flex flex-wrap gap-3">
                        <x-ui.button :href="route('course.view', $course->id)" variant="secondary" size="lg">Ke jalur belajar</x-ui.button>
                        @if ($next)
                            <a :href="finished && finished.next ? finished.next.url : @js($next['url'])" class="btn btn-primary btn-lg">
                                {{ $next['type'] === 'quiz' ? 'Ke quiz' : 'Lanjut' }}
                            </a>
                        @endif
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
@endsection
