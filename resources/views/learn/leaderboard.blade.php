{{-- Weekly leaderboard (F3): XP since Monday, all courses combined. --}}
@extends('layouts.learn')

@section('title', 'Leaderboard')

@section('topbar')
    <x-ui.stat type="streak" :value="$stats['streak']" />
    <x-ui.stat type="xp" :value="$stats['xp_total']" />
@endsection

@section('content')
<div class="mx-auto flex max-w-xl flex-col gap-6">
    <div class="text-center">
        <span class="mx-auto mb-3 flex h-16 w-16 items-center justify-center rounded-2xl bg-xp text-[#1F1B3A]"><x-ui.icon name="trophy" class="h-8 w-8" /></span>
        <h1 class="text-3xl font-black">Leaderboard minggu ini</h1>
        <p class="font-bold text-ink-muted">
            {{ $board['week_start']->locale('id')->translatedFormat('d M') }} – {{ $board['week_end']->locale('id')->translatedFormat('d M Y') }}
            · reset setiap Senin pukul 00.00 WIB
        </p>
    </div>

    <div class="card flex items-center justify-between gap-4 p-5">
        <div>
            <p class="text-sm font-black uppercase tracking-wider text-ink-muted">XP kamu minggu ini</p>
            <p class="text-2xl font-black text-xp-ink">{{ number_format($xpWeek, 0, ',', '.') }} XP</p>
        </div>
        <p class="text-right font-black">
            @if (auth()->user()->leaderboard_hidden)
                <span class="text-ink-muted">Kamu memilih tidak tampil</span>
            @elseif ($board['me'])
                Peringkat #{{ $board['me']->rank }}<span class="block text-sm font-bold text-ink-muted">dari {{ $board['total'] }} siswa</span>
            @else
                <span class="text-ink-muted">Belum masuk peringkat</span>
            @endif
        </p>
    </div>

    @if ($board['rows']->isEmpty())
        <x-site.empty title="Belum ada XP minggu ini" icon="trophy">Selesaikan pelajaran untuk masuk leaderboard.</x-site.empty>
    @else
        <ol class="card flex flex-col divide-y-2 divide-line p-2">
            @foreach ($board['rows'] as $row)
                <li @class(['flex items-center gap-4 rounded-xl px-3 py-3', 'bg-brand-soft' => $row->is_me])>
                    <span @class([
                        'flex h-9 w-9 shrink-0 items-center justify-center rounded-full font-black',
                        'bg-xp text-[#1F1B3A]' => $row->rank === 1,
                        'bg-[#D9D6E8] text-[#1F1B3A]' => $row->rank === 2,
                        'bg-[#F0B98D] text-[#1F1B3A]' => $row->rank === 3,
                        'text-ink-muted' => $row->rank > 3,
                    ])>{{ $row->rank }}</span>
                    <x-site.avatar :user="$row->user" />
                    <span class="min-w-0 flex-1 truncate text-lg font-black">{{ $row->user->publicName() }}@if ($row->is_me) <span class="text-sm font-bold text-brand-ink">(kamu)</span>@endif</span>
                    <span class="font-black text-xp-ink">{{ number_format($row->week_xp, 0, ',', '.') }} XP</span>
                </li>
            @endforeach
        </ol>
        @if ($board['me'] && $board['me']->rank > $board['rows']->count())
            <div class="card flex items-center gap-4 bg-brand-soft px-5 py-3">
                <span class="w-9 text-center font-black">{{ $board['me']->rank }}</span>
                <span class="flex-1 font-black">Kamu</span>
                <span class="font-black text-xp-ink">{{ number_format($board['me']->week_xp, 0, ',', '.') }} XP</span>
            </div>
        @endif
    @endif

    <p class="text-center text-sm font-bold text-ink-muted">
        XP hanya dihitung oleh server: sekali per pelajaran atau quiz, maksimal {{ config('gamification.daily_xp_cap') }} XP per hari.
        Nama tampil sebagai nama depan dan inisial. Bisa disembunyikan di <a href="{{ route('learn.goals') }}">Target & badge</a>.
    </p>
</div>
@endsection

@section('aside')
    @include('learn.partials.aside')
@endsection
