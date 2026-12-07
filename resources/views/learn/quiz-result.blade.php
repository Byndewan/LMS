{{-- Result of the old final-quiz endpoint (QuizController::result). --}}
@extends('layouts.focus')

@section('title', 'Hasil quiz')
@section('close', route('course.view', $course->id))

@section('content')
@php $passed = $score >= ($course->pass_mark ?: 75); @endphp
<section class="flex min-h-[60vh] flex-col items-center justify-center gap-5 text-center">
    <span @class(['flex h-24 w-24 items-center justify-center rounded-full text-4xl font-black', 'bg-success text-white' => $passed, 'bg-danger-soft text-danger-ink' => ! $passed])>{{ $score }}</span>
    <h1 class="text-3xl font-black">{{ $passed ? 'Lulus!' : 'Belum lulus' }}</h1>
    <p class="text-lg font-bold text-ink-muted">{{ $course->course_name }} · benar {{ rtrim(rtrim(number_format($correct, 1), '0'), '.') }} dari {{ $total }} soal</p>
    <div class="flex flex-wrap justify-center gap-3">
        <x-ui.button :href="route('course.view', $course->id)" variant="secondary" size="lg">Ke jalur belajar</x-ui.button>
        <x-ui.button :href="route('quiz.attempt')" size="lg">Riwayat quiz</x-ui.button>
    </div>
</section>
@endsection
