@extends('layouts.site')

@section('title', $breadcat ? $breadcat->category_name.' · Blog' : 'Blog')

@section('content')
<div class="mx-auto max-w-site px-6 py-12">
    <nav aria-label="Breadcrumb" class="mb-3 text-sm font-bold text-ink-muted">
        <a href="{{ route('index') }}" class="text-ink-muted">Beranda</a><span aria-hidden="true"> / </span>
        @if ($breadcat)
            <a href="{{ route('blog') }}" class="text-ink-muted">Blog</a><span aria-hidden="true"> / </span>
            <span aria-current="page">{{ $breadcat->category_name }}</span>
        @else
            <span aria-current="page">Blog</span>
        @endif
    </nav>
    <h1 class="mb-8 text-4xl font-black tracking-tight">{{ $breadcat ? $breadcat->category_name : 'Blog' }}</h1>

    @if ($bcategory->isNotEmpty())
        <nav aria-label="Kategori blog" class="mb-8 flex flex-wrap gap-2">
            <a href="{{ route('blog') }}" @class(['btn btn-sm normal-case tracking-normal', 'btn-primary' => ! $breadcat, 'btn-secondary' => $breadcat]) @if (! $breadcat) aria-current="page" @endif>Semua</a>
            @foreach ($bcategory as $cat)
                <a href="{{ url('blog/cat/list/'.$cat->id) }}" @class(['btn btn-sm normal-case tracking-normal', 'btn-primary' => $breadcat?->id === $cat->id, 'btn-secondary' => $breadcat?->id !== $cat->id]) @if ($breadcat?->id === $cat->id) aria-current="page" @endif>
                    {{ $cat->category_name }} <span class="opacity-70">({{ $cat->posts_count }})</span>
                </a>
            @endforeach
        </nav>
    @endif

    @if ($blog->isEmpty())
        <x-site.empty title="Belum ada artikel" icon="book" />
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($blog as $post)
                @include('site.blog.partials.card', ['post' => $post])
            @endforeach
        </div>
        <x-site.pagination :paginator="$blog" />
    @endif
</div>
@endsection
