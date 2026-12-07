{{-- Local-only preview of the student layout (route dev.learn). Sample content only. --}}
@extends('layouts.learn')

@section('title', 'Pratinjau dashboard siswa')

@section('topbar')
    <x-ui.stat type="streak" value="7" />
@endsection

@section('content')
<div class="mx-auto max-w-xl">
    <div class="rounded-3xl border-b-[5px] border-brand-dark bg-brand px-6 py-5 text-brand-on">
        <p class="text-sm font-black uppercase tracking-wider opacity-80">Contoh · Unit 2</p>
        <h1 class="text-2xl font-black">Pratinjau layout siswa</h1>
    </div>
    <p class="mt-6 text-ink-muted">Halaman ini hanya pratinjau layout: menu kiri (bar bawah di HP), kolom tengah, dan panel kanan. Jalur belajar yang asli ada di <a href="{{ route('dashboard') }}">/dashboard</a>.</p>
</div>
@endsection

@section('aside')
    <div class="flex items-center justify-between">
        <x-ui.pill>EN</x-ui.pill>
        <x-ui.stat type="streak" value="7" />
        <x-ui.stat type="xp" value="1240" />
    </div>
    <section class="card p-5" aria-labelledby="h-goal">
        <h2 id="h-goal" class="mb-3 text-lg font-black">Target harian</h2>
        <div class="flex items-center gap-3">
            <x-ui.progress :value="30" :max="50" color="xp" label="Target harian" class="flex-1" />
            <span class="font-black text-ink-muted">30/50 XP</span>
        </div>
    </section>
@endsection
