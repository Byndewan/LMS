{{--
    Student area layout (docs/RENCANA-FULL-DINAMIS.md): menu on the left (bottom bar on phones),
    content in the middle, progress panel on the right (below the content on small screens).
      @section('title')   page title
      @section('content') middle column
      @section('aside')   right panel (optional)
    Menu items whose route does not exist yet (later phases) are simply not shown.
--}}
@php
    $menu = array_values(array_filter([
        ['route' => 'dashboard', 'icon' => 'home', 'label' => 'Belajar'],
        ['route' => 'my.course', 'icon' => 'book', 'label' => 'Course saya'],
        ['route' => 'learn.leaderboard', 'icon' => 'trophy', 'label' => 'Leaderboard'],
        ['route' => 'learn.goals', 'icon' => 'medal', 'label' => 'Target & badge'],
        ['route' => 'user.profile', 'icon' => 'user', 'label' => 'Profil'],
    ], fn ($item) => Route::has($item['route'])));
    $more = array_values(array_filter([
        ['route' => 'user.wishlist', 'label' => 'Wishlist'],
        ['route' => 'user.orders', 'label' => 'Riwayat pembelian'],
        ['route' => 'quiz.attempt', 'label' => 'Riwayat quiz'],
        ['route' => 'live.chat', 'label' => 'Chat instruktur'],
        ['route' => 'user.change.password', 'label' => 'Ganti password'],
        ['route' => 'course.all', 'label' => 'Cari course'],
        ['route' => 'index', 'label' => 'Ke beranda'],
    ], fn ($item) => Route::has($item['route'])));
    // "Belajar" stays highlighted on a course path, its lessons and quizzes.
    $isActive = fn ($route) => request()->routeIs($route) || ($route === 'dashboard' && request()->routeIs('course.view', 'learn.lesson', 'learn.quiz'));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name') }}</title>
    <x-ui.brand-style />
    @vite(['resources/css/site.css', 'resources/js/site.js'])
    @stack('head')
</head>
<body class="min-h-screen">
<x-ui.toasts />
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-xl focus:bg-page focus:px-4 focus:py-2">Lewati ke konten</a>

<div class="flex min-h-screen flex-wrap items-start pb-24 lg:pb-0">

    {{-- Left menu (desktop) --}}
    <aside class="sticky top-0 hidden h-screen w-64 shrink-0 flex-col border-r-2 border-line px-4 py-6 lg:flex">
        <x-ui.logo class="mb-6 px-3" />
        <nav aria-label="Menu siswa" class="flex flex-col gap-1.5">
            @foreach ($menu as $item)
                <a href="{{ route($item['route']) }}" @if ($isActive($item['route'])) aria-current="page" @endif
                   @class([
                       'flex min-h-[48px] items-center gap-3.5 rounded-2xl border-2 px-3.5 text-[15px] font-extrabold uppercase tracking-wide no-underline',
                       'border-brand-tint bg-brand-soft text-brand-ink' => $isActive($item['route']),
                       'border-transparent text-ink-muted hover:bg-surface hover:text-ink' => ! $isActive($item['route']),
                   ])>
                    <x-ui.icon :name="$item['icon']" />{{ $item['label'] }}
                </a>
            @endforeach

            <div x-data="{ open: false }" class="relative">
                <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-expanded="false"
                        class="flex min-h-[48px] w-full items-center gap-3.5 rounded-2xl border-2 border-transparent px-3.5 text-[15px] font-extrabold uppercase tracking-wide text-ink-muted hover:bg-surface hover:text-ink">
                    <x-ui.icon name="dots" />Lainnya
                </button>
                <div x-show="open" x-cloak @click.outside="open = false" class="card absolute left-0 right-0 top-full z-10 mt-1 flex flex-col p-2">
                    @foreach ($more as $item)
                        <a href="{{ route($item['route']) }}" class="rounded-xl px-3 py-2.5 font-bold text-ink no-underline hover:bg-surface">{{ $item['label'] }}</a>
                    @endforeach
                    <a href="{{ route('logout') }}" class="rounded-xl px-3 py-2.5 font-bold text-danger-ink no-underline hover:bg-surface">Keluar</a>
                </div>
            </div>
        </nav>
        <div class="mt-auto px-3"><x-ui.theme-toggle /></div>
    </aside>

    {{-- Top bar (phones and tablets) --}}
    <header class="flex w-full items-center justify-between gap-3 border-b-2 border-line px-5 py-3 lg:hidden">
        <x-ui.logo />
        <div class="flex items-center gap-3">
            @yield('topbar')
            <x-ui.theme-toggle />
        </div>
    </header>

    <main id="main" class="min-w-0 flex-[999_1_520px] px-5 py-6 sm:px-8">
        @yield('content')
    </main>

    @hasSection('aside')
        <aside class="w-full shrink-0 px-5 pb-8 sm:px-8 xl:sticky xl:top-0 xl:w-[360px] xl:px-6 xl:py-6" aria-label="Progres belajar">
            <div class="flex flex-col gap-5">
                @yield('aside')
            </div>
        </aside>
    @endif
</div>

{{-- Bottom menu (phones and tablets) --}}
<nav aria-label="Menu siswa" class="fixed inset-x-0 bottom-0 z-40 border-t-2 border-line bg-page lg:hidden">
    <div class="mx-auto flex max-w-lg justify-around px-2 py-1.5">
        @foreach ($menu as $item)
            <a href="{{ route($item['route']) }}" @if ($isActive($item['route'])) aria-current="page" @endif
               @class([
                   'flex min-h-[52px] min-w-[56px] flex-col items-center justify-center gap-0.5 rounded-2xl border-2 px-2 text-[11px] font-extrabold no-underline',
                   'border-brand-tint bg-brand-soft text-brand-ink' => $isActive($item['route']),
                   'border-transparent text-ink-muted' => ! $isActive($item['route']),
               ])>
                <x-ui.icon :name="$item['icon']" class="h-6 w-6" />{{ $item['label'] }}
            </a>
        @endforeach
        <div x-data="{ open: false }" class="relative">
            <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-expanded="false"
                    class="flex min-h-[52px] min-w-[56px] flex-col items-center justify-center gap-0.5 rounded-2xl border-2 border-transparent px-2 text-[11px] font-extrabold text-ink-muted">
                <x-ui.icon name="dots" class="h-6 w-6" />Lainnya
            </button>
            <div x-show="open" x-cloak @click.outside="open = false" class="card absolute bottom-full right-0 mb-2 flex w-56 flex-col p-2">
                @foreach ($more as $item)
                    <a href="{{ route($item['route']) }}" class="rounded-xl px-3 py-2.5 font-bold text-ink no-underline hover:bg-surface">{{ $item['label'] }}</a>
                @endforeach
                <a href="{{ route('logout') }}" class="rounded-xl px-3 py-2.5 font-bold text-danger-ink no-underline hover:bg-surface">Keluar</a>
            </div>
        </div>
    </div>
</nav>

@stack('scripts')
</body>
</html>
