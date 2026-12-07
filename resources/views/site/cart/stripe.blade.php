@extends('layouts.site')

@section('title', 'Bayar dengan kartu')

@push('head')
    <script src="https://js.stripe.com/v3/"></script>
@endpush

@section('content')
<div class="mx-auto max-w-site px-6 py-12">
    <nav aria-label="Breadcrumb" class="mb-3 text-sm font-bold text-ink-muted">
        <a href="{{ route('mycart') }}" class="text-ink-muted">Keranjang</a><span aria-hidden="true"> / </span>
        <a href="{{ route('checkout') }}" class="text-ink-muted">Pembayaran</a><span aria-hidden="true"> / </span><span aria-current="page">Kartu</span>
    </nav>
    <h1 class="mb-8 text-4xl font-black tracking-tight">Bayar dengan kartu</h1>

    <div class="flex flex-wrap items-start gap-6">
        <form action="{{ route('stripe_order') }}" method="POST" id="payment-form" class="card flex min-w-0 flex-[999_1_480px] flex-col gap-5 p-6">
            @csrf
            <input type="hidden" name="name" value="{{ $data['name'] }}">
            <input type="hidden" name="email" value="{{ $data['email'] }}">
            <input type="hidden" name="phone" value="{{ $data['phone'] ?? '' }}">
            <input type="hidden" name="address" value="{{ $data['address'] ?? '' }}">

            <x-site.errors />
            <div>
                <label for="card-element" class="label">Kartu kredit atau debit</label>
                {{-- Stripe mounts its card field here; the card number never touches this server. --}}
                <div id="card-element" class="field flex min-h-[52px] items-center bg-white"></div>
                <p id="card-errors" class="mt-2 font-bold text-danger-ink" role="alert"></p>
            </div>
            <p class="text-sm font-bold text-ink-muted">Ditagih {{ \App\Models\Course::formatPrice($totals['total']) }} (USD) atas nama {{ $data['name'] }}.</p>
            <x-ui.button type="submit" size="lg" id="stripe-submit" class="w-full sm:w-auto sm:self-start">Bayar {{ \App\Models\Course::formatPrice($totals['total']) }}</x-ui.button>
        </form>

        <aside class="card flex flex-[1_1_320px] flex-col gap-5 p-6" aria-label="Ringkasan pesanan">
            <h2 class="text-xl font-black">Pesanan</h2>
            @include('site.cart.partials.items')
            @include('site.cart.partials.summary')
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const stripe = Stripe(@js(config('services.stripe.key')));
    const card = stripe.elements().create('card', {
        style: {
            base: { color: '#1F1B3A', fontFamily: 'system-ui, sans-serif', fontSize: '16px', '::placeholder': { color: '#8A85A6' } },
            invalid: { color: '#C92A2A', iconColor: '#C92A2A' },
        },
    });
    card.mount('#card-element');

    const errors = document.getElementById('card-errors');
    const form = document.getElementById('payment-form');
    const button = document.getElementById('stripe-submit');

    card.on('change', (event) => { errors.textContent = event.error ? event.error.message : ''; });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        button.disabled = true;
        const result = await stripe.createToken(card);
        if (result.error) {
            errors.textContent = result.error.message;
            button.disabled = false;
            return;
        }
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'stripeToken';
        input.value = result.token.id;
        form.appendChild(input);
        form.submit();
    });
})();
</script>
@endpush
