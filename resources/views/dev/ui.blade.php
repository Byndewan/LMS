{{-- Local-only preview of the new design foundation (route dev.ui). Not linked from the site. --}}
@extends('layouts.site')

@section('title', 'Pratinjau UI')

@section('content')
<div class="mx-auto max-w-site px-6 py-12">
    <p class="eyebrow mb-2">Pratinjau fondasi (F0)</p>
    <h1 class="mb-3 text-4xl font-black tracking-tight sm:text-5xl">Komponen tampilan baru</h1>
    <p class="mb-10 max-w-2xl text-lg text-ink-muted">
        Mode situs sekarang: <strong class="text-ink">{{ \App\Support\SiteMode::isSingle() ? 'Single kategori ('.\App\Support\SiteMode::category()?->category_name.')' : 'Multi kategori' }}</strong>.
        Warna brand: <strong class="text-ink">{{ \App\Support\SiteMode::brandColor() }}</strong>. Keduanya diatur di Admin › Site Setting.
    </p>

    <section class="mb-12" aria-labelledby="h-buttons">
        <h2 id="h-buttons" class="mb-4 text-2xl font-black">Tombol</h2>
        <div class="flex flex-wrap items-center gap-3">
            <x-ui.button>Primer</x-ui.button>
            <x-ui.button variant="secondary">Sekunder</x-ui.button>
            <x-ui.button variant="success">Benar</x-ui.button>
            <x-ui.button variant="danger">Salah</x-ui.button>
            <x-ui.button variant="xp">Klaim XP</x-ui.button>
            <x-ui.button disabled>Nonaktif</x-ui.button>
            <x-ui.button size="sm">Kecil</x-ui.button>
            <x-ui.button size="lg">Besar</x-ui.button>
        </div>
    </section>

    <section class="mb-12" aria-labelledby="h-labels">
        <h2 id="h-labels" class="mb-4 text-2xl font-black">Label, statistik, progres</h2>
        <div class="flex flex-wrap items-center gap-3">
            <x-ui.pill>Pemula</x-ui.pill>
            <x-ui.pill tone="success">Lulus</x-ui.pill>
            <x-ui.pill tone="danger">Belum lulus</x-ui.pill>
            <x-ui.pill tone="xp">+20 XP</x-ui.pill>
            <x-ui.pill tone="neutral">8 unit</x-ui.pill>
            <x-ui.stat type="streak" value="7" />
            <x-ui.stat type="xp" value="1240" />
        </div>
        <div class="mt-6 grid max-w-xl gap-4">
            <x-ui.progress :value="30" :max="50" color="xp" label="Target harian" />
            <x-ui.progress :value="45" label="Progres course" size="sm" />
            <x-ui.progress :value="100" color="success" label="Unit selesai" size="lg" />
        </div>
    </section>

    <section class="mb-12" aria-labelledby="h-cards">
        <h2 id="h-cards" class="mb-4 text-2xl font-black">Kartu dan form</h2>
        <div class="grid gap-5 md:grid-cols-3">
            <a href="#" class="tile flex flex-col items-center gap-3 p-6 text-center">
                <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-soft text-brand-ink"><x-ui.icon name="book" class="h-8 w-8" /></span>
                <span class="text-lg font-black">Kartu yang bisa diklik</span>
                <span class="text-sm font-bold text-ink-muted">Untuk kategori / bahasa</span>
            </a>
            <div class="card-raised p-6">
                <h3 class="mb-2 text-lg font-black">Kartu panel</h3>
                <p class="text-ink-muted">Dipakai di panel kanan dashboard siswa.</p>
            </div>
            <form class="card p-6" onsubmit="return false">
                <label for="demo-email" class="label">Email</label>
                <input id="demo-email" type="email" class="field" placeholder="nama@email.com">
            </form>
        </div>
    </section>

    <x-ui.button :href="route('dev.learn')" variant="secondary">Lihat layout dashboard siswa</x-ui.button>
</div>
@endsection
