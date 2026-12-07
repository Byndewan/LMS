{{-- Student: my courses with progress (F5). --}}
@extends('layouts.learn')

@section('title', 'Course saya')
@section('topbar') @include('learn.partials.page') @endsection

@section('content')
<div class="mx-auto flex max-w-2xl flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl font-black">Course saya</h1>
        <x-ui.button :href="route('course.all')" variant="secondary" size="sm">Tambah course</x-ui.button>
    </div>

    @if ($courses->isEmpty())
        <x-site.empty title="Belum ada course" icon="book">
            <p class="mb-5">Course yang sudah kamu beli (dan pembayarannya dikonfirmasi) muncul di sini.</p>
            <x-ui.button :href="route('course.all')">Cari course</x-ui.button>
        </x-site.empty>
    @else
        <ul class="flex flex-col gap-4">
            @foreach ($courses as ['course' => $course, 'path' => $path])
                @php
                    $img = $course->course_image && is_file(public_path($course->course_image)) ? asset($course->course_image) : null;
                    $continue = $path->current();
                @endphp
                <li class="card flex flex-wrap items-center gap-5 p-5">
                    <div class="h-20 w-32 shrink-0 overflow-hidden rounded-2xl bg-brand-soft">
                        @if ($img)<img src="{{ $img }}" alt="" class="h-full w-full object-cover">@endif
                    </div>
                    <div class="min-w-0 flex-[1_1_220px]">
                        <p class="text-sm font-black uppercase tracking-wider text-ink-muted">{{ $course->category?->category_name }}</p>
                        <h2 class="text-lg font-black leading-snug">{{ $course->course_name }}</h2>
                        <p class="mb-2 text-sm font-bold text-ink-muted">{{ $course->user?->name }} · {{ $path->lessonsDone }}/{{ $path->lessonsTotal }} pelajaran</p>
                        <div class="flex items-center gap-3">
                            <x-ui.progress :value="$path->percent()" :max="100" :color="$path->isComplete() ? 'success' : 'brand'" size="sm" label="Progres {{ $course->course_name }}" class="flex-1" />
                            <span class="text-sm font-black text-ink-muted">{{ $path->percent() }}%</span>
                        </div>
                    </div>
                    <div class="flex w-full gap-2 sm:w-auto sm:flex-col">
                        <x-ui.button :href="route('course.view', $course->id)" size="sm" class="flex-1">
                            {{ $path->isComplete() ? 'Lihat jalur' : ($path->lessonsDone ? 'Lanjutkan' : 'Mulai') }}
                        </x-ui.button>
                        <x-ui.button :href="$course->url" variant="secondary" size="sm" class="flex-1">Detail</x-ui.button>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
@endsection

@section('aside') @include('learn.partials.aside') @endsection
