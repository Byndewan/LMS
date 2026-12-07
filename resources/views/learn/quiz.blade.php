{{-- Quiz player (F4): one question per screen, instant feedback, graded on the server. --}}
@extends('layouts.focus')

@section('title', $section ? 'Quiz unit: '.$section->section_title : 'Quiz akhir: '.$course->course_name)
@section('close', $pathUrl)

@section('header-end')
    <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-2xl text-ink-muted hover:bg-surface"
            x-data @click="$store.sound.toggle()" :aria-pressed="$store.sound.on.toString()" aria-label="Suara">
        <x-ui.icon name="speaker" class="h-6 w-6" x-bind:class="$store.sound.on ? '' : 'opacity-40'" />
    </button>
@endsection

@section('content')
<div x-data="quizPlayer(@js(['startUrl' => $startUrl]))" class="flex min-h-[70vh] flex-col">

    {{-- Progress (moves into the header row visually on wide screens) --}}
    <div x-show="stage === 'question'" x-cloak class="mb-8">
        <div role="progressbar" aria-label="Progres quiz" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="progress" class="h-4 w-full overflow-hidden rounded-full bg-line">
            <div class="h-full rounded-full bg-success transition-[width] duration-500" :style="'width:' + progress + '%'"></div>
        </div>
    </div>

    {{-- Intro --}}
    <section x-show="stage === 'intro'" class="flex flex-1 flex-col items-center justify-center gap-5 text-center">
        <span class="flex h-20 w-20 items-center justify-center rounded-3xl bg-xp text-[#1F1B3A]"><x-ui.icon name="trophy" class="h-10 w-10" /></span>
        <p class="text-sm font-black uppercase tracking-wider text-ink-muted">{{ $section ? 'Quiz unit' : 'Quiz akhir course' }}</p>
        <h1 class="text-3xl font-black leading-tight">{{ $section ? $section->section_title : $course->course_name }}</h1>
        <ul class="flex flex-wrap justify-center gap-2">
            <li><x-ui.pill tone="neutral">{{ $count }} soal</x-ui.pill></li>
            <li><x-ui.pill tone="neutral">Lulus {{ $passMark }}</x-ui.pill></li>
            @if ($best !== null)
                <li><x-ui.pill tone="xp">Nilai terbaik {{ $best }}</x-ui.pill></li>
            @endif
        </ul>
        <p class="max-w-md text-ink-muted">Jawaban pertama untuk setiap soal langsung dinilai dan tidak bisa diubah. Soal esai dinilai di akhir.</p>
        <x-ui.button size="lg" @click="start()" x-bind:disabled="busy">Mulai quiz</x-ui.button>
    </section>

    {{-- Question --}}
    <template x-if="stage === 'question' && question">
        <section class="flex flex-1 flex-col gap-6" aria-labelledby="q-title">
            <p class="text-sm font-black uppercase tracking-wider text-ink-muted" x-text="'Soal ' + (index + 1) + ' dari ' + questions.length"></p>
            <h1 id="q-title" x-ref="questionTitle" tabindex="-1" class="text-2xl font-black leading-snug outline-none sm:text-3xl" x-text="question.question"></h1>

            <template x-if="question.audio">
                <audio controls preload="none" class="w-full" :src="question.audio"></audio>
            </template>

            {{-- Multiple choice --}}
            <template x-if="!isEssay">
                <fieldset class="flex flex-col gap-3">
                    <legend class="sr-only">Pilih jawaban</legend>
                    {{-- Keyed per question so every question gets fresh inputs; the radios set "answer" directly
                         (x-model + :value on a reused radio keeps the first question's value). --}}
                    <template x-for="(option, i) in question.options" :key="question.id + '-' + i">
                        <label class="flex cursor-pointer items-center gap-4 rounded-2xl border-2 border-b-4 px-4 py-4 text-lg font-bold"
                               :class="{
                                   'border-brand bg-brand-soft text-brand-ink': !feedback && answer === option,
                                   'border-line hover:bg-surface': !feedback && answer !== option,
                                   'border-success bg-success-soft text-success-ink': feedback && option === feedback.answer,
                                   'border-danger bg-danger-soft text-danger-ink': feedback && answer === option && option !== feedback.answer,
                                   'border-line opacity-60': feedback && answer !== option && option !== feedback.answer,
                               }">
                            <input type="radio" :name="'quiz-option-' + question.id" class="sr-only"
                                   :checked="answer === option" @change="answer = option" :disabled="!!feedback">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border-2 border-current text-sm font-black" x-text="i + 1"></span>
                            <span x-text="option"></span>
                        </label>
                    </template>
                </fieldset>
            </template>

            {{-- Essay --}}
            <template x-if="isEssay">
                <div>
                    <label for="essay" class="label">Jawabanmu</label>
                    <textarea id="essay" x-model="answer" rows="5" maxlength="2000" class="field text-lg" :disabled="!!feedback"></textarea>
                </div>
            </template>
        </section>
    </template>

    {{-- Submitting --}}
    <section x-show="stage === 'submitting'" x-cloak class="flex flex-1 items-center justify-center">
        <p class="text-xl font-black text-ink-muted" role="status">Menghitung nilai…</p>
    </section>

    {{-- Result --}}
    <template x-if="stage === 'result' && result">
        <section class="flex flex-1 flex-col items-center justify-center gap-5 text-center" aria-live="polite">
            <span class="flex h-24 w-24 items-center justify-center rounded-full text-4xl font-black"
                  :class="result.passed ? 'bg-success text-white' : 'bg-danger-soft text-danger-ink'" x-text="result.score"></span>
            <h1 class="text-3xl font-black" x-text="result.passed ? 'Lulus!' : 'Belum lulus'"></h1>
            <p class="text-lg font-bold text-ink-muted" x-text="'Benar ' + result.correct + ' dari ' + result.total + ' soal · nilai lulus ' + result.pass_mark"></p>
            <p class="text-2xl font-black text-xp-ink" x-show="result.xp > 0" x-text="'+' + result.xp + ' XP'"></p>
            <p class="font-black text-success-ink" x-show="result.course_complete">Selamat, seluruh course sudah selesai!</p>
            <p class="max-w-md text-ink-muted" x-show="!result.passed">Ulangi materinya sebentar, lalu coba lagi. Tidak ada batas percobaan.</p>
            <div class="flex flex-wrap justify-center gap-3">
                <a :href="result.path_url" class="btn btn-secondary btn-lg">Ke jalur belajar</a>
                <template x-if="result.passed && result.next">
                    <a :href="result.next.url" class="btn btn-primary btn-lg" x-text="result.next.type === 'quiz' ? 'Quiz berikutnya' : 'Lanjut'"></a>
                </template>
                <template x-if="!result.passed">
                    <button type="button" class="btn btn-primary btn-lg" @click="start()">Coba lagi</button>
                </template>
            </div>
        </section>
    </template>

    {{-- Bottom bar: check / feedback / next --}}
    <div x-show="stage === 'question'" x-cloak class="sticky bottom-0 z-30 -mx-5 mt-8 border-t-2 px-5 py-5"
         :class="!feedback ? 'border-line bg-page' : (feedback.type === 'essay' ? 'border-line bg-surface' : (feedback.correct ? 'border-success bg-success-soft' : 'border-danger bg-danger-soft'))">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div x-ref="feedback" tabindex="-1" class="min-w-0 outline-none" aria-live="assertive">
                <template x-if="feedback && feedback.type === 'choice'">
                    <div :class="feedback.correct ? 'text-success-ink' : 'text-danger-ink'">
                        <p class="flex items-center gap-2 text-xl font-black">
                            <span x-text="feedback.correct ? 'Benar!' : 'Kurang tepat'"></span>
                        </p>
                        <p class="font-bold" x-show="!feedback.correct" x-text="'Jawaban benar: ' + feedback.answer"></p>
                    </div>
                </template>
                <template x-if="feedback && feedback.type === 'essay'">
                    <p class="text-lg font-black">Jawaban disimpan. Esai dinilai di akhir quiz.</p>
                </template>
            </div>
            <div class="flex gap-3">
                <button type="button" class="btn btn-primary btn-lg" x-show="!feedback" @click="check()"
                        :disabled="busy || (!isEssay && answer === '')" x-text="isEssay ? 'Simpan jawaban' : 'Periksa'">Periksa</button>
                <button type="button" x-show="feedback" x-cloak @click="next()"
                        class="btn btn-lg" :class="feedback && feedback.type === 'choice' && !feedback.correct ? 'btn-danger' : 'btn-success'"
                        x-text="last ? 'Selesai' : 'Lanjut'">Lanjut</button>
            </div>
        </div>
    </div>
</div>
@endsection
