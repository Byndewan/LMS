@extends('layouts.site')

@section('title', 'Selesaikan pembayaran')

@push('head')
    <script src="{{ $snap_url }}" data-client-key="{{ $client_key }}"></script>
@endpush

@section('content')
<div class="mx-auto max-w-site px-6 py-12"
     x-data="midtransPage(@js([
        'token' => $snap_token,
        'statusUrl' => route('payment.status', $order_id),
        'confirmUrl' => route('midtrans_order'),
        'orderId' => $order_id,
        'homeUrl' => route('index'),
        'myCourseUrl' => route('my.course'),
     ]))">
    <h1 class="mb-2 text-4xl font-black tracking-tight">Selesaikan pembayaran</h1>
    <p class="mb-8 font-bold text-ink-muted">Pesanan {{ $order_id }} · {{ $payment->formattedTotal() }}</p>

    <div class="flex flex-wrap items-start gap-6">
        <section class="card flex min-w-0 flex-[999_1_480px] flex-col gap-5 p-6" aria-labelledby="h-steps">
            <h2 id="h-steps" class="text-xl font-black">Langkah terakhir</h2>
            <ol class="flex list-decimal flex-col gap-2 pl-5 font-bold">
                <li>Klik <strong>Bayar sekarang</strong>, pilih metode di jendela Midtrans.</li>
                <li>Selesaikan pembayaran. Halaman ini memeriksa status secara otomatis.</li>
                <li>Begitu pembayaran diterima, kamu langsung diarahkan ke course-mu.</li>
            </ol>
            <p class="rounded-2xl bg-surface px-4 py-3 font-bold" role="status" aria-live="polite">
                Status: <span x-text="statusText">Menunggu pembayaran</span>
            </p>
            <div class="flex flex-wrap gap-3">
                <x-ui.button size="lg" @click="pay()">Bayar sekarang</x-ui.button>
                <x-ui.button :href="route('index')" variant="secondary" size="lg">Nanti saja</x-ui.button>
            </div>
            <p class="text-sm font-bold text-ink-muted">Kamu boleh menutup halaman ini setelah membayar; course terbuka otomatis setelah Midtrans mengonfirmasi.</p>
        </section>

        <aside class="card flex flex-[1_1_320px] flex-col gap-5 p-6" aria-label="Ringkasan pesanan">
            <h2 class="text-xl font-black">Pesanan</h2>
            @include('site.cart.partials.items')
            @include('site.cart.partials.summary')
            <p class="text-sm font-bold text-ink-muted">Ditagih dalam Rupiah: {{ $payment->formattedTotal() }}.</p>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
// The browser never decides whether a payment succeeded: every callback asks the
// server, which asks Midtrans (CartController@MidtransOrder / PaymentStatus).
function midtransPage(cfg) {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    return {
        statusText: 'Menunggu pembayaran',
        timer: null,
        init() {
            this.timer = setInterval(() => this.check(), 5000);
        },
        handle(data) {
            if (!data) return;
            if (data.status === 'confirm' || data.status === 'failed') {
                clearInterval(this.timer);
                localStorage.setItem('toastr_message', data.message);
                localStorage.setItem('toastr_type', data.status === 'confirm' ? 'success' : 'error');
                window.location.href = data.status === 'confirm' ? cfg.myCourseUrl : cfg.homeUrl;
            }
        },
        async check() {
            try {
                const r = await fetch(cfg.statusUrl, { headers: { Accept: 'application/json' } });
                this.handle(r.ok ? await r.json() : null);
            } catch (e) { /* try again on the next tick */ }
        },
        async confirm() {
            try {
                const r = await fetch(cfg.confirmUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({ order_id: cfg.orderId }),
                });
                this.handle(r.ok ? await r.json() : null);
            } catch (e) { /* the poll keeps checking */ }
        },
        pay() {
            if (!window.snap || !cfg.token) {
                window.toast('Gateway pembayaran belum siap. Muat ulang halaman.', 'error');
                return;
            }
            window.snap.pay(cfg.token, {
                onSuccess: () => { this.statusText = 'Memeriksa pembayaran…'; this.confirm(); },
                onPending: () => { this.statusText = 'Menunggu pembayaran diselesaikan'; this.confirm(); },
                onError: () => { window.toast('Pembayaran gagal.', 'error'); this.confirm(); },
                onClose: () => window.toast('Jendela pembayaran ditutup. Klik "Bayar sekarang" untuk melanjutkan.', 'info'),
            });
        },
    };
}
</script>
@endpush
