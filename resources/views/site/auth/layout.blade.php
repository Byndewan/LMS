{{-- Shared frame for the sign-in pages: one centred card. --}}
@extends('layouts.site')

@section('content')
<div class="mx-auto flex max-w-md flex-col px-6 py-14 sm:py-20">
    <h1 class="mb-2 text-center text-3xl font-black tracking-tight">@yield('heading')</h1>
    @hasSection('subheading')
        <p class="mb-8 text-center text-ink-muted">@yield('subheading')</p>
    @else
        <div class="mb-8"></div>
    @endif
    <div class="card flex flex-col gap-5 p-6 sm:p-8">
        @if (session('status'))
            <p class="rounded-2xl border-2 border-success bg-success-soft px-4 py-3 font-bold text-success-ink" role="status">{{ session('status') }}</p>
        @endif
        <x-site.errors />
        @yield('form')
    </div>
    @hasSection('below')
        <p class="mt-6 text-center font-bold text-ink-muted">@yield('below')</p>
    @endif
</div>
@endsection
