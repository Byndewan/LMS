@extends('layouts.site')

@section('title', 'Keranjang')

@section('content')
<div class="mx-auto max-w-site px-6 py-12">
    <h1 class="mb-8 text-4xl font-black tracking-tight">Keranjang</h1>

    @if ($carts->isEmpty())
        <x-site.empty title="Keranjangmu masih kosong" icon="cart">
            <p class="mb-5">Pilih course yang ingin kamu pelajari.</p>
            <x-ui.button :href="route('course.all')">Lihat course</x-ui.button>
        </x-site.empty>
    @else
        <div class="flex flex-wrap items-start gap-6">
            <section class="card min-w-0 flex-[999_1_480px] p-6" aria-label="Isi keranjang">
                @include('site.cart.partials.items', ['removable' => true])
            </section>
            <aside class="card flex flex-[1_1_320px] flex-col gap-5 p-6" aria-label="Ringkasan">
                <h2 class="text-xl font-black">Ringkasan</h2>
                @include('site.cart.partials.summary', ['coupons' => true])
                <x-ui.button :href="route('checkout')" size="lg" class="w-full">Lanjut ke pembayaran</x-ui.button>
                @guest
                    <p class="text-sm font-bold text-ink-muted">Kamu perlu <a href="{{ route('login') }}">masuk</a> sebelum membayar.</p>
                @endguest
            </aside>
        </div>
    @endif
</div>
@endsection
