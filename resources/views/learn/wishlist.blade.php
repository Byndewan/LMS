{{-- Student: wishlist (F5). --}}
@extends('layouts.learn')

@section('title', 'Wishlist')
@section('topbar') @include('learn.partials.page') @endsection

@section('content')
<div class="mx-auto flex max-w-3xl flex-col gap-6">
    <h1 class="text-3xl font-black">Wishlist</h1>
    @if ($items->isEmpty())
        <x-site.empty title="Wishlist masih kosong" icon="heart">
            <p class="mb-5">Simpan course yang menarik untuk dibeli nanti.</p>
            <x-ui.button :href="route('course.all')">Cari course</x-ui.button>
        </x-site.empty>
    @else
        <div class="grid gap-5 sm:grid-cols-2">
            @foreach ($items as $item)
                <div class="flex flex-col gap-2">
                    <x-site.course-card :course="$item->course" />
                    <div class="flex gap-2">
                        <x-ui.button size="sm" class="flex-1" @click="LMS.addToCart({{ $item->course->id }})">Masukkan keranjang</x-ui.button>
                        <button type="button" class="btn btn-secondary btn-sm"
                                @click="fetch('/wishlist-remove/{{ $item->id }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' } }).then(() => location.reload())"
                                aria-label="Hapus {{ $item->course->course_name }} dari wishlist">Hapus</button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection

@section('aside') @include('learn.partials.aside') @endsection
