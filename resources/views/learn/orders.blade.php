{{-- Student: purchase history (F5). --}}
@extends('layouts.learn')

@section('title', 'Riwayat pembelian')
@section('topbar') @include('learn.partials.page') @endsection

@php
    $status = [
        'confirm' => ['Lunas', 'success'],
        'pending' => ['Menunggu', 'xp'],
        'failed' => ['Gagal', 'danger'],
    ];
@endphp

@section('content')
<div class="mx-auto flex max-w-2xl flex-col gap-6">
    <h1 class="text-3xl font-black">Riwayat pembelian</h1>
    @if ($payments->isEmpty())
        <x-site.empty title="Belum ada pembelian" icon="cart">
            <x-ui.button :href="route('course.all')">Cari course</x-ui.button>
        </x-site.empty>
    @else
        <ul class="flex flex-col gap-4">
            @foreach ($payments as $payment)
                @php [$label, $tone] = $status[$payment->status] ?? [ucfirst((string) $payment->status), 'neutral']; @endphp
                <li class="card flex flex-col gap-3 p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-black">{{ $payment->invoice_no }}</p>
                            <p class="text-sm font-bold text-ink-muted">{{ $payment->created_at?->locale('id')->translatedFormat('d M Y, H:i') }} · {{ $payment->payment_type }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <x-ui.pill :tone="$tone">{{ $label }}</x-ui.pill>
                            <span class="text-lg font-black">{{ $payment->formattedTotal() }}</span>
                        </div>
                    </div>
                    <ul class="flex flex-col gap-1 border-t-2 border-line pt-3">
                        @foreach ($payment->orders as $order)
                            <li class="flex items-center justify-between gap-3 font-bold">
                                @if ($order->course)
                                    <a href="{{ $payment->status === 'confirm' ? route('course.view', $order->course->id) : $order->course->url }}" class="min-w-0 truncate">{{ $order->course->course_name }}</a>
                                @else
                                    <span class="min-w-0 truncate text-ink-muted">{{ $order->course_title }}</span>
                                @endif
                                <span class="shrink-0 text-ink-muted">{{ \App\Models\Course::formatPrice($order->price) }}</span>
                            </li>
                        @endforeach
                    </ul>
                    @if ($payment->status === 'pending' && $payment->payment_type === 'Direct Payment')
                        <p class="text-sm font-bold text-ink-muted">Transfer manual: course terbuka setelah admin mengonfirmasi pembayaranmu.</p>
                    @endif
                </li>
            @endforeach
        </ul>
        <x-site.pagination :paginator="$payments" />
    @endif
</div>
@endsection

@section('aside') @include('learn.partials.aside') @endsection
