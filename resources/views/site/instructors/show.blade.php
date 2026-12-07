@extends('layouts.site')

@php
    $bio = optional($instructor->instructorDescription)->description;
    // Only real http(s) links are shown (the profile form allows "#" as a placeholder).
    $links = $media->filter(fn ($m) => preg_match('#^https?://#i', (string) $m->url));
@endphp

@section('title', $instructor->name)

@section('content')
<section class="border-b-2 border-line bg-surface">
    <div class="mx-auto flex max-w-site flex-col gap-6 px-6 py-12 sm:flex-row sm:items-center">
        <x-site.avatar :user="$instructor" size="h-28 w-28 text-5xl" class="border-4 border-page" />
        <div class="min-w-0 flex-1">
            <p class="eyebrow mb-1">Instruktur</p>
            <h1 class="text-4xl font-black tracking-tight">{{ $instructor->name }}</h1>
            <p class="mt-2 font-bold text-ink-muted">{{ $courses->total() }} course · {{ $student->count() }} siswa · {{ $review->count() }} ulasan</p>
            @if ($links->isNotEmpty())
                <ul class="mt-4 flex flex-wrap gap-2">
                    @foreach ($links as $link)
                        <li><a href="{{ $link->url }}" target="_blank" rel="noopener nofollow" class="btn btn-secondary btn-sm normal-case tracking-normal">{{ ucfirst($link->platform) }}</a></li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</section>

<div class="mx-auto max-w-site px-6 py-12">
    @if ($bio)
        <section class="mb-12 max-w-3xl" aria-labelledby="h-about">
            <h2 id="h-about" class="mb-3 text-2xl font-black">Tentang</h2>
            <p class="whitespace-pre-line leading-relaxed text-ink-muted">{{ strip_tags($bio) }}</p>
        </section>
    @endif

    <section aria-labelledby="h-courses">
        <h2 id="h-courses" class="mb-6 text-2xl font-black">Course dari {{ $instructor->name }}</h2>
        @if ($courses->isEmpty())
            <x-site.empty title="Belum ada course" icon="book" />
        @else
            <div class="grid grid-cols-[repeat(auto-fill,minmax(250px,1fr))] gap-5">
                @foreach ($courses as $course)
                    <x-site.course-card :course="$course" />
                @endforeach
            </div>
            <x-site.pagination :paginator="$courses" />
        @endif
    </section>
</div>
@endsection
