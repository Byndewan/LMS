{{--
    Distraction-free layout for the lesson player and the quiz player (F2/F4).
      @section('title')     page title
      @section('close')     URL of the close (X) button
      @section('progress')  bar in the top row (optional)
      @section('content')   main column
      @section('footer')    sticky bottom bar (optional)
--}}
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
<body class="flex min-h-screen flex-col">
<x-ui.toasts />
<header class="mx-auto flex w-full max-w-4xl items-center gap-4 px-5 py-5">
    <a href="@yield('close')" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl text-ink-muted no-underline hover:bg-surface" aria-label="Tutup dan kembali ke jalur belajar">
        <x-ui.icon name="x" class="h-6 w-6" />
    </a>
    <div class="min-w-0 flex-1">@yield('progress')</div>
    @yield('header-end')
</header>

<main id="main" class="mx-auto w-full max-w-3xl flex-1 px-5 pb-10">
    @yield('content')
</main>

@hasSection('footer')
    <footer class="sticky bottom-0 z-30 border-t-2 border-line bg-page">
        <div class="mx-auto flex max-w-4xl flex-wrap items-center justify-between gap-4 px-5 py-4">
            @yield('footer')
        </div>
    </footer>
@endif

@stack('scripts')
</body>
</html>
