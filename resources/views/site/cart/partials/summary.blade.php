{{-- Order totals, all computed by CartController::summary(). $coupons: show the coupon form. --}}
@php
    $fmt = fn ($v) => \App\Models\Course::formatPrice($v);
    $coupon = $totals['coupon'];
@endphp
<dl class="flex flex-col gap-2.5 font-bold">
    <div class="flex justify-between gap-4"><dt class="text-ink-muted">Subtotal ({{ $cartQty }} course)</dt><dd>{{ $fmt($totals['subtotal']) }}</dd></div>
    @if ($coupon)
        <div class="flex justify-between gap-4 text-success-ink">
            <dt>Kupon {{ $coupon->coupon_name }} ({{ rtrim(rtrim(number_format((float) $coupon->coupon_discount, 2), '0'), '.') }}%)</dt>
            <dd>-{{ $fmt($totals['discount']) }}</dd>
        </div>
    @endif
    <div class="mt-1 flex justify-between gap-4 border-t-2 border-line pt-3 text-xl font-black"><dt>Total</dt><dd>{{ $fmt($totals['total']) }}</dd></div>
</dl>

@if ($coupons ?? false)
    @if ($coupon)
        <button type="button" class="self-start text-sm font-extrabold text-danger-ink" @click="LMS.removeCoupon()">Hapus kupon</button>
    @else
        <form class="flex gap-2" x-data="{ code: '', busy: false }" @submit.prevent="busy = true; await LMS.applyCoupon(code); busy = false">
            <label for="couponCode" class="sr-only">Kode kupon</label>
            <input id="couponCode" x-model="code" required maxlength="50" class="field min-w-0 flex-1" placeholder="Kode kupon" autocomplete="off">
            <x-ui.button type="submit" variant="secondary" x-bind:disabled="busy">Pakai</x-ui.button>
        </form>
    @endif
@endif
