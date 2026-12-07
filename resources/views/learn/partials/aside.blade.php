{{-- Right panel of the student pages: streak, XP, daily goal, weekly leaderboard. Needs $stats and $board. --}}
<div class="flex items-center justify-between gap-3">
    @if ($panelCourse ?? null)
        <x-ui.pill class="max-w-[9rem] truncate">{{ $panelCourse->category?->category_name ?? 'Course' }}</x-ui.pill>
    @endif
    <x-ui.stat type="streak" :value="$stats['streak']" :class="$stats['active_today'] ? '' : 'opacity-50'" />
    <x-ui.stat type="xp" :value="$stats['xp_total']" />
</div>

<section class="card p-5" aria-labelledby="h-goal">
    <div class="mb-3 flex items-center justify-between gap-3">
        <h2 id="h-goal" class="text-lg font-black">Target harian</h2>
        @if (Route::has('learn.goals'))
            <a href="{{ route('learn.goals') }}" class="text-sm font-extrabold">Ubah</a>
        @endif
    </div>
    <div class="flex items-center gap-3">
        <x-ui.progress :value="min($stats['xp_today'], $stats['daily_goal'])" :max="$stats['daily_goal']" color="xp" label="Target harian" class="flex-1" />
        <span class="whitespace-nowrap font-black text-ink-muted">{{ $stats['xp_today'] }}/{{ $stats['daily_goal'] }} XP</span>
    </div>
    <p class="mt-3 text-sm font-bold text-ink-muted">
        @if ($stats['xp_today'] >= $stats['daily_goal'])
            Target hari ini tercapai. Mantap!
        @elseif ($stats['active_today'])
            {{ $stats['daily_goal'] - $stats['xp_today'] }} XP lagi untuk target hari ini.
        @else
            Selesaikan satu pelajaran untuk menjaga streak{{ $stats['streak'] ? ' '.$stats['streak'].' hari' : '' }}.
        @endif
    </p>
</section>

<section class="card p-5" aria-labelledby="h-board">
    <div class="mb-3 flex items-center justify-between gap-3">
        <h2 id="h-board" class="text-lg font-black">Leaderboard minggu ini</h2>
        <a href="{{ route('learn.leaderboard') }}" class="text-sm font-extrabold">Lihat</a>
    </div>
    @if ($board['rows']->isEmpty())
        <p class="text-sm font-bold text-ink-muted">Belum ada XP minggu ini. Jadilah yang pertama!</p>
    @else
        <ol class="flex flex-col gap-2">
            @foreach ($board['rows']->take(3) as $row)
                <li @class(['flex items-center gap-3 rounded-xl px-2 py-1.5', 'bg-brand-soft' => $row->is_me])>
                    <span class="w-5 text-center font-black text-ink-muted">{{ $row->rank }}</span>
                    <x-site.avatar :user="$row->user" size="h-8 w-8 text-sm" />
                    <span class="min-w-0 flex-1 truncate font-bold">{{ $row->is_me ? 'Kamu' : $row->user->publicName() }}</span>
                    <span class="font-black text-xp-ink">{{ number_format($row->week_xp, 0, ',', '.') }} XP</span>
                </li>
            @endforeach
        </ol>
        @if ($board['me'] && $board['me']->rank > 3)
            <p class="mt-3 text-sm font-bold text-ink-muted">Posisimu: #{{ $board['me']->rank }} dengan {{ $board['me']->week_xp }} XP</p>
        @endif
    @endif
</section>
