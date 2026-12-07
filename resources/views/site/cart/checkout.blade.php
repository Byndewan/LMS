@extends('layouts.site')

@section('title', 'Pembayaran')

@section('content')
<div class="mx-auto max-w-site px-6 py-12">
    <nav aria-label="Breadcrumb" class="mb-3 text-sm font-bold text-ink-muted">
        <a href="{{ route('mycart') }}" class="text-ink-muted">Keranjang</a><span aria-hidden="true"> / </span><span aria-current="page">Pembayaran</span>
    </nav>
    <h1 class="mb-8 text-4xl font-black tracking-tight">Pembayaran</h1>

    <form method="POST" action="{{ route('payment') }}" class="flex flex-wrap items-start gap-6"
          x-data="{ method: @js(old('cash_delivery', 'midtrans')), busy: false }" @submit="busy = true">
        @csrf
        <div class="flex min-w-0 flex-[999_1_480px] flex-col gap-6">
            <x-site.errors />

            <fieldset class="card flex flex-col gap-5 p-6">
                <legend class="sr-only">Data pembeli</legend>
                <h2 class="text-xl font-black" aria-hidden="true">Data pembeli</h2>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="name" class="label">Nama</label>
                        <input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name" class="field">
                    </div>
                    <div>
                        <label for="email" class="label">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email" class="field">
                    </div>
                    <div>
                        <label for="phone" class="label">Telepon <span class="font-bold text-ink-faint">(opsional)</span></label>
                        <input id="phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="30" autocomplete="tel" class="field">
                    </div>
                    <div>
                        <label for="address" class="label">Alamat <span class="font-bold text-ink-faint">(opsional)</span></label>
                        <input id="address" name="address" value="{{ old('address', $user->address) }}" maxlength="255" autocomplete="street-address" class="field">
                    </div>
                </div>
            </fieldset>

            <fieldset class="card flex flex-col gap-3 p-6">
                <legend class="sr-only">Metode pembayaran</legend>
                <h2 class="mb-2 text-xl font-black" aria-hidden="true">Metode pembayaran</h2>
                @foreach ([
                    'midtrans' => ['Midtrans', 'Transfer bank, e-wallet, QRIS, kartu. Ditagih dalam Rupiah.'],
                    'stripe' => ['Kartu kredit/debit (Stripe)', 'Ditagih dalam USD.'],
                    'handcash' => ['Transfer manual', 'Course terbuka setelah admin mengonfirmasi pembayaranmu.'],
                ] as $value => [$label, $hint])
                    <label class="flex cursor-pointer items-start gap-4 rounded-2xl border-2 p-4"
                           :class="method === @js($value) ? 'border-brand bg-brand-soft' : 'border-line hover:bg-surface'">
                        <input type="radio" name="cash_delivery" value="{{ $value }}" x-model="method" class="mt-1 h-5 w-5 accent-brand" required>
                        <span><span class="block font-black">{{ $label }}</span><span class="text-sm font-bold text-ink-muted">{{ $hint }}</span></span>
                    </label>
                @endforeach
            </fieldset>
        </div>

        <aside class="card flex flex-[1_1_320px] flex-col gap-5 p-6" aria-label="Ringkasan pesanan">
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-black">Pesanan</h2>
                <a href="{{ route('mycart') }}" class="text-sm font-extrabold">Ubah</a>
            </div>
            @include('site.cart.partials.items')
            @include('site.cart.partials.summary')
            <x-ui.button type="submit" size="lg" class="w-full" x-bind:disabled="busy">
                <span x-show="!busy">Bayar sekarang</span><span x-show="busy" x-cloak>Memproses…</span>
            </x-ui.button>
        </aside>
    </form>
</div>
@endsection
