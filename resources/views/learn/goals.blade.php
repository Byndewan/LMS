{{-- Daily goal, streak, badges and recent XP (F3). --}}
@extends('layouts.learn')

@section('title', 'Target & badge')

@section('topbar')
    <x-ui.stat type="streak" :value="$stats['streak']" />
    <x-ui.stat type="xp" :value="$stats['xp_total']" />
@endsection

@section('content')
<div class="mx-auto flex max-w-xl flex-col gap-6">
    <h1 class="text-3xl font-black">Target & badge</h1>

    <div class="grid grid-cols-3 gap-3">
        <div class="card p-4 text-center">
            <x-ui.icon name="flame" class="mx-auto h-8 w-8 text-streak" />
            <p class="text-2xl font-black">{{ $stats['streak'] }}</p>
            <p class="text-sm font-bold text-ink-muted">hari streak</p>
        </div>
        <div class="card p-4 text-center">
            <x-ui.icon name="medal" class="mx-auto h-8 w-8 text-brand" />
            <p class="text-2xl font-black">{{ $longest }}</p>
            <p class="text-sm font-bold text-ink-muted">streak terpanjang</p>
        </div>
        <div class="card p-4 text-center">
            <x-ui.icon name="bolt" class="mx-auto h-8 w-8 text-xp" />
            <p class="text-2xl font-black">{{ number_format($stats['xp_total'], 0, ',', '.') }}</p>
            <p class="text-sm font-bold text-ink-muted">total XP</p>
        </div>
    </div>

    <form method="POST" action="{{ route('learn.goals.update') }}" class="card flex flex-col gap-5 p-6">
        @csrf
        <x-site.errors />
        <fieldset>
            <legend class="mb-3 text-xl font-black">Target harian</legend>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ($goals as $goal)
                    <label class="cursor-pointer">
                        <input type="radio" name="daily_goal_xp" value="{{ $goal }}" class="peer sr-only" @checked((int) old('daily_goal_xp', $stats['daily_goal']) === $goal)>
                        <span class="flex flex-col items-center rounded-2xl border-2 border-b-4 border-line px-3 py-3 font-black peer-checked:border-brand peer-checked:bg-brand-soft peer-checked:text-brand-ink peer-focus-visible:ring-4 peer-focus-visible:ring-brand/40">
                            {{ $goal }} XP
                            <span class="text-xs font-bold text-ink-muted">{{ [10 => 'Santai', 20 => 'Biasa', 30 => 'Serius', 50 => 'Intens'][$goal] ?? '' }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>
        <label class="flex items-start gap-3 font-bold">
            <input type="checkbox" name="leaderboard_hidden" value="1" class="mt-1 h-5 w-5 accent-brand" @checked(old('leaderboard_hidden', auth()->user()->leaderboard_hidden))>
            <span>Jangan tampilkan saya di leaderboard<span class="block text-sm text-ink-muted">XP dan streak tetap tercatat.</span></span>
        </label>
        <div><x-ui.button type="submit">Simpan</x-ui.button></div>
    </form>

    <section aria-labelledby="h-badges">
        <h2 id="h-badges" class="mb-4 text-xl font-black">Badge</h2>
        <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            @foreach ($badges as $badge)
                <li @class(['card flex flex-col items-center gap-2 p-4 text-center', 'opacity-50 grayscale' => ! $badge->earned_at])>
                    <span @class(['flex h-14 w-14 items-center justify-center rounded-2xl', 'bg-xp text-[#1F1B3A]' => $badge->earned_at, 'bg-surface text-ink-faint' => ! $badge->earned_at])>
                        <x-ui.icon :name="$badge->earned_at ? $badge->icon : 'lock'" class="h-7 w-7" />
                    </span>
                    <p class="font-black leading-tight">{{ $badge->name }}</p>
                    <p class="text-sm text-ink-muted">{{ $badge->description }}</p>
                    @if ($badge->earned_at)
                        <p class="text-xs font-bold text-success-ink">Didapat {{ \Carbon\Carbon::parse($badge->earned_at)->locale('id')->translatedFormat('d M Y') }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>

    <section aria-labelledby="h-history">
        <h2 id="h-history" class="mb-4 text-xl font-black">Riwayat XP</h2>
        @if ($events->isEmpty())
            <p class="font-bold text-ink-muted">Belum ada XP. Selesaikan pelajaran pertamamu!</p>
        @else
            <ul class="card flex flex-col divide-y-2 divide-line px-5">
                @foreach ($events as $event)
                    <li class="flex items-center justify-between gap-4 py-3">
                        <span class="font-bold">{{ $event->label() }}<span class="block text-sm text-ink-muted">{{ $event->created_at?->locale('id')->diffForHumans() }}</span></span>
                        <span @class(['font-black', 'text-xp-ink' => ! $event->revoked_at, 'text-ink-faint line-through' => $event->revoked_at])>+{{ $event->xp }} XP</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection

@section('aside')
    @include('learn.partials.aside')
@endsection
