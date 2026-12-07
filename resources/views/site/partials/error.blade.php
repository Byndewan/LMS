{{-- Shared body of the error pages (errors/403, 404, 419, 500). --}}
@extends('layouts.site')

@section('title', $title)

@section('content')
<div class="mx-auto flex max-w-xl flex-col items-center px-6 py-24 text-center">
    <p class="mb-2 text-7xl font-black text-brand-ink">{{ $code }}</p>
    <h1 class="mb-3 text-3xl font-black">{{ $title }}</h1>
    <p class="mb-8 text-lg text-ink-muted">{{ $text }}</p>
    <div class="flex flex-wrap justify-center gap-3">
        <x-ui.button :href="url('/')">Ke beranda</x-ui.button>
        <x-ui.button :href="route('course.all')" variant="secondary">Lihat course</x-ui.button>
    </div>
</div>
@endsection
