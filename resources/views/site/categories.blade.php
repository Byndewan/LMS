@extends('layouts.site')

@section('title', 'Kategori')

@section('content')
<div class="mx-auto max-w-site px-6 py-12">
    <h1 class="mb-2 text-4xl font-black tracking-tight">Semua kategori</h1>
    <p class="mb-8 text-lg text-ink-muted">Pilih bidang yang ingin kamu pelajari.</p>

    @if ($categories->isEmpty())
        <x-site.empty title="Belum ada kategori" icon="book" />
    @else
        <div class="grid grid-cols-[repeat(auto-fill,minmax(220px,1fr))] gap-5">
            @foreach ($categories as $cat)
                @php $img = $cat->image && is_file(public_path($cat->image)) ? asset($cat->image) : null; @endphp
                <a href="{{ url('category/'.$cat->id.'/'.$cat->category_slug) }}" class="tile flex items-center gap-4 p-5">
                    @if ($img)
                        <img src="{{ $img }}" alt="" loading="lazy" class="h-16 w-16 shrink-0 rounded-2xl object-cover">
                    @else
                        <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-brand-soft text-2xl font-black text-brand-ink" aria-hidden="true">{{ mb_substr($cat->category_name, 0, 1) }}</span>
                    @endif
                    <span class="flex min-w-0 flex-col gap-1">
                        <span class="text-lg font-black">{{ $cat->category_name }}</span>
                        <span class="text-sm font-bold text-ink-muted">{{ $cat->courses_count }} course</span>
                    </span>
                </a>
            @endforeach
        </div>
    @endif
</div>
@endsection
