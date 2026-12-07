@extends('layouts.site')

@php
    $single = \App\Support\SiteMode::isSingle();
    $heading = $category ? $category->category_name : ($single ? 'Course '.\App\Support\SiteMode::category()?->category_name : 'Semua course');
    $sorts = ['popular' => 'Paling populer', 'newest' => 'Terbaru', 'rating' => 'Rating tertinggi', 'price_asc' => 'Harga terendah', 'price_desc' => 'Harga tertinggi'];
    $formAction = $category ? url('category/'.$category->id.'/'.$category->category_slug) : route('course.all');
@endphp

@section('title', $heading)

@section('content')
<div class="mx-auto max-w-site px-6 py-12">
    <nav aria-label="Breadcrumb" class="mb-3 text-sm font-bold text-ink-muted">
        <a href="{{ route('index') }}" class="text-ink-muted">Beranda</a>
        <span aria-hidden="true"> / </span>
        @if ($category && ! $single)
            <a href="{{ route('category.all') }}" class="text-ink-muted">Kategori</a><span aria-hidden="true"> / </span>
        @endif
        <span aria-current="page">{{ $heading }}</span>
    </nav>
    <h1 class="mb-2 text-4xl font-black tracking-tight">{{ $heading }}</h1>
    <p class="mb-8 text-lg text-ink-muted">
        @if (! empty($filters['q']))
            Hasil pencarian untuk "<strong class="text-ink">{{ $filters['q'] }}</strong>": {{ $courses->total() }} course.
        @else
            {{ $courses->total() }} course tersedia.
        @endif
    </p>

    {{-- Filters: plain GET form (works without JavaScript); Alpine submits on change. --}}
    <form action="{{ $formAction }}" method="GET" x-data class="card mb-8 grid gap-4 p-5 md:grid-cols-[minmax(0,2fr)_repeat(3,minmax(0,1fr))] md:items-end">
        <div>
            <label for="f-q" class="label">Cari</label>
            <input id="f-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nama course" class="field">
        </div>
        @if (! $single)
            <div>
                <label for="f-category" class="label">Kategori</label>
                <select id="f-category" class="field" @change="window.location.href = $event.target.value">
                    <option value="{{ route('course.all', request()->except('category', 'page')) }}">Semua kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ url('category/'.$cat->id.'/'.$cat->category_slug).'?'.http_build_query(request()->except('category', 'page')) }}" @selected($category?->id === $cat->id)>{{ $cat->category_name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div>
            <label for="f-level" class="label">Level</label>
            <select id="f-level" name="level" class="field" @change="$el.form.submit()">
                <option value="">Semua level</option>
                @foreach ($levels as $level)
                    <option value="{{ $level }}" @selected(($filters['level'] ?? '') === $level)>{{ $level }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="f-sort" class="label">Urutkan</label>
            <select id="f-sort" name="sort" class="field" @change="$el.form.submit()">
                @foreach ($sorts as $value => $label)
                    <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-3 md:col-span-full">
            <x-ui.button type="submit" size="sm">Terapkan</x-ui.button>
            @if (array_filter($filters))
                <x-ui.button :href="$formAction" variant="secondary" size="sm">Reset</x-ui.button>
            @endif
        </div>
    </form>

    @if ($courses->isEmpty())
        <x-site.empty title="Tidak ada course yang cocok">Coba kata kunci lain atau hapus filter.</x-site.empty>
    @else
        <div class="grid grid-cols-[repeat(auto-fill,minmax(250px,1fr))] gap-5">
            @foreach ($courses as $course)
                <x-site.course-card :course="$course" />
            @endforeach
        </div>
        <x-site.pagination :paginator="$courses" />
    @endif
</div>
@endsection
