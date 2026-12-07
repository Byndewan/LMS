{{--
    Public site layout (docs/RENCANA-FULL-DINAMIS.md). Sections:
      @section('title')   page title
      @section('content') page body
    The menu follows the site mode: in single mode there is no category menu.
--}}
@use('App\Support\SiteMode')
@php
    $settings = SiteMode::settings();
    $single = SiteMode::isSingle();
    $user = auth()->user();
    $dashboardUrl = match ($user?->role) {
        'admin' => url('/admin/dashboard'),
        'instructor' => url('/instructor/dashboard'),
        default => route('dashboard'),
    };
    $cartCount = Gloudemans\Shoppingcart\Facades\Cart::count();
    $nav = array_filter([
        ['label' => $single ? 'Course' : 'Jelajahi course', 'href' => route('course.all')],
        $single ? null : ['label' => 'Kategori', 'href' => route('category.all')],
        ['label' => 'Blog', 'href' => route('blog')],
    ]);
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
<body class="min-h-screen" x-data x-init="$store.cart.count = {{ (int) $cartCount }}">
<x-ui.toasts />
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-xl focus:bg-page focus:px-4 focus:py-2">Lewati ke konten</a>

<header class="sticky top-0 z-40 border-b-2 border-line bg-page/95 backdrop-blur" x-data="{ open: false }">
    <div class="mx-auto flex max-w-site items-center gap-6 px-6 py-3.5">
        <x-ui.logo />

        <nav aria-label="Menu utama" class="hidden flex-1 items-center gap-6 text-[15px] font-extrabold md:flex">
            @foreach ($nav as $item)
                <a href="{{ $item['href'] }}" class="text-ink-muted no-underline hover:text-ink">{{ $item['label'] }}</a>
            @endforeach
        </nav>

        <form action="{{ route('course.all') }}" method="GET" role="search" class="ml-auto hidden lg:block">
            <label for="siteSearch" class="sr-only">Cari course</label>
            <div class="relative">
                <x-ui.icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-ink-faint" />
                <input id="siteSearch" type="search" name="q" value="{{ request('q') }}" placeholder="Cari course"
                       class="field w-56 py-2.5 pl-11 text-[15px] xl:w-64">
            </div>
        </form>

        <div class="ml-auto flex items-center gap-3 lg:ml-0">
            <x-ui.theme-toggle />
            <a href="{{ route('mycart') }}" class="relative inline-flex h-11 w-11 items-center justify-center rounded-2xl border-2 border-line text-ink-muted no-underline hover:bg-surface"
               :aria-label="'Keranjang (' + $store.cart.count + ' course)'" aria-label="Keranjang ({{ $cartCount }} course)">
                <x-ui.icon name="cart" class="h-5 w-5" />
                <span x-show="$store.cart.count > 0" x-text="$store.cart.count" @if (! $cartCount) x-cloak @endif
                      class="absolute -right-1.5 -top-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-danger px-1 text-xs font-black text-white">{{ $cartCount }}</span>
            </a>
            @auth
                <x-ui.button :href="$dashboardUrl" size="sm" class="hidden sm:inline-flex">Dashboard</x-ui.button>
            @else
                <x-ui.button :href="route('login')" variant="secondary" size="sm" class="hidden sm:inline-flex">Masuk</x-ui.button>
                <x-ui.button :href="route('register')" size="sm" class="hidden sm:inline-flex">Daftar gratis</x-ui.button>
            @endauth
            <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-2xl border-2 border-line text-ink-muted md:hidden"
                    @click="open = !open" :aria-expanded="open.toString()" aria-expanded="false" aria-controls="mobileMenu" aria-label="Buka menu">
                <x-ui.icon name="menu" class="h-5 w-5" />
            </button>
        </div>
    </div>

    <nav id="mobileMenu" aria-label="Menu utama" class="border-t-2 border-line px-6 pb-5 pt-3 md:hidden" x-show="open" x-cloak>
        <form action="{{ route('course.all') }}" method="GET" role="search" class="mb-3">
            <label for="mobileSearch" class="sr-only">Cari course</label>
            <input id="mobileSearch" type="search" name="q" value="{{ request('q') }}" placeholder="Cari course" class="field">
        </form>
        <div class="flex flex-col gap-1">
            @foreach ($nav as $item)
                <a href="{{ $item['href'] }}" class="rounded-xl px-3 py-3 font-extrabold text-ink no-underline hover:bg-surface">{{ $item['label'] }}</a>
            @endforeach
        </div>
        <div class="mt-3 flex flex-wrap gap-3">
            @auth
                <x-ui.button :href="$dashboardUrl" size="sm">Dashboard</x-ui.button>
            @else
                <x-ui.button :href="route('login')" variant="secondary" size="sm">Masuk</x-ui.button>
                <x-ui.button :href="route('register')" size="sm">Daftar gratis</x-ui.button>
            @endauth
        </div>
    </nav>
</header>

<main id="main">
    @yield('content')
</main>

<footer class="mt-16 border-t-2 border-line">
    <div class="mx-auto flex max-w-site flex-wrap items-center justify-between gap-4 px-6 py-8 text-sm font-bold text-ink-muted">
        <span>{{ $settings?->copyright ?: '© '.now()->year.' '.config('app.name') }}</span>
        <div class="flex flex-wrap items-center gap-5">
            @if ($settings?->email)
                <a href="mailto:{{ $settings->email }}" class="text-ink-muted">{{ $settings->email }}</a>
            @endif
            @foreach (['facebook' => 'Facebook', 'twitter' => 'Twitter'] as $field => $label)
                @if ($settings?->{$field} && $settings->{$field} !== '#')
                    <a href="{{ $settings->{$field} }}" class="text-ink-muted" rel="noopener" target="_blank">{{ $label }}</a>
                @endif
            @endforeach
        </div>
    </div>
</footer>

@stack('scripts')
</body>
</html>
