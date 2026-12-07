@extends('layouts.site')

@section('title', $single && $category ? 'Belajar '.$category->category_name : 'Beranda')

@section('content')

{{-- Hero --}}
@if ($single)
    <section class="bg-brand text-brand-on">
        <div class="mx-auto flex max-w-site flex-wrap items-center gap-12 px-6 py-16 sm:py-20">
            <div class="min-w-0 flex-[1_1_460px]">
                <p class="mb-3 text-sm font-black uppercase tracking-[0.1em] opacity-80">{{ $category?->category_name }}</p>
                <h1 class="mb-5 text-4xl font-black leading-[1.06] tracking-tight sm:text-[54px]">Belajar {{ $category?->category_name }}, sedikit demi sedikit setiap hari.</h1>
                <p class="mb-8 max-w-xl text-lg leading-relaxed opacity-90">Mulai dari nol. Ikuti satu jalur belajar yang jelas, pelajaran demi pelajaran, sambil mengumpulkan XP dan menjaga streak.</p>
                <div class="flex flex-wrap gap-3">
                    <x-ui.button href="#pilih-course" variant="xp" size="lg">Pilih course</x-ui.button>
                    @guest
                        <a href="{{ route('login') }}" class="btn btn-lg border-2 border-b-4 border-brand-on/40 text-brand-on hover:bg-brand-on/10">Saya sudah punya akun</a>
                    @endguest
                </div>
            </div>
            <div class="flex min-w-0 flex-[1_1_320px] justify-center" aria-hidden="true">
                @include('site.partials.hero-path')
            </div>
        </div>
    </section>
@else
    <section class="mx-auto flex max-w-site flex-wrap items-center gap-12 px-6 py-16 sm:py-20">
        <div class="min-w-0 flex-[1_1_440px]">
            <p class="eyebrow mb-3">Belajar apa saja</p>
            <h1 class="mb-5 text-4xl font-black leading-[1.08] tracking-tight sm:text-[52px]">Belajar apa saja, sedikit demi sedikit, setiap hari.</h1>
            <p class="mb-8 max-w-xl text-lg leading-relaxed text-ink-muted">Pilih course, ikuti jalur belajar langkah demi langkah, kumpulkan XP, dan jaga streak harianmu.</p>
            <div class="flex flex-wrap gap-3">
                <x-ui.button :href="route('course.all')" size="lg">Mulai belajar</x-ui.button>
                @guest
                    <x-ui.button :href="route('login')" variant="secondary" size="lg">Saya sudah punya akun</x-ui.button>
                @endguest
            </div>
        </div>
        <div class="flex min-w-0 flex-[1_1_360px] justify-center" aria-hidden="true">
            @include('site.partials.hero-path')
        </div>
    </section>
@endif

{{-- Multi: categories. Single: the courses of the one category. --}}
@if ($single)
    <section id="pilih-course" class="mx-auto max-w-site scroll-mt-24 px-6 py-16" aria-labelledby="h-pick">
        <x-site.section-heading id="h-pick" :title="'Course '.$category?->category_name.' mana yang mau kamu pelajari?'"
                                subtitle="Setiap course punya jalur belajarnya sendiri. Kamu bisa menambah course lain kapan saja.">
            <x-ui.button :href="route('course.all')" variant="secondary" size="sm">Lihat semua</x-ui.button>
        </x-site.section-heading>
        @if ($categoryCourses->isEmpty())
            <x-site.empty title="Belum ada course" icon="book">Course akan tampil di sini setelah disetujui admin.</x-site.empty>
        @else
            <div class="grid grid-cols-[repeat(auto-fill,minmax(250px,1fr))] gap-5">
                @foreach ($categoryCourses as $course)
                    <x-site.course-card :course="$course" />
                @endforeach
            </div>
        @endif
    </section>
@else
    <section class="bg-surface px-6 py-16" aria-labelledby="h-categories">
        <div class="mx-auto max-w-site">
            <x-site.section-heading id="h-categories" title="Mau belajar apa hari ini?" subtitle="Pilih kategori untuk melihat course-nya." />
            <div class="grid grid-cols-[repeat(auto-fill,minmax(170px,1fr))] gap-4">
                @foreach ($categories as $cat)
                    @php $img = $cat->image && is_file(public_path($cat->image)) ? asset($cat->image) : null; @endphp
                    <a href="{{ url('category/'.$cat->id.'/'.$cat->category_slug) }}" class="tile flex flex-col items-center gap-3 px-4 py-6 text-center">
                        @if ($img)
                            <img src="{{ $img }}" alt="" loading="lazy" class="h-16 w-16 rounded-2xl object-cover">
                        @else
                            <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-soft text-2xl font-black text-brand-ink" aria-hidden="true">{{ mb_substr($cat->category_name, 0, 1) }}</span>
                        @endif
                        <span class="text-[17px] font-black">{{ $cat->category_name }}</span>
                        <span class="text-sm font-bold text-ink-muted">{{ $cat->courses_count }} course</span>
                    </a>
                @endforeach
                <a href="{{ route('category.all') }}" class="tile flex flex-col items-center gap-3 px-4 py-6 text-center">
                    <span class="flex h-16 w-16 items-center justify-center rounded-2xl border-2 border-dashed border-line text-ink-muted"><x-ui.icon name="arrow-right" class="h-7 w-7" /></span>
                    <span class="text-[17px] font-black">Semua kategori</span>
                    <span class="text-sm font-bold text-ink-muted">Lihat semua</span>
                </a>
            </div>
        </div>
    </section>
@endif

{{-- Offers (coupons with an announcement) --}}
@if ($offers->isNotEmpty())
    <section class="mx-auto max-w-site px-6 pt-16" aria-labelledby="h-offers">
        <h2 id="h-offers" class="sr-only">Promo</h2>
        <div @class(["grid gap-4", "md:grid-cols-2" => $offers->count() === 2, "md:grid-cols-3" => $offers->count() >= 3])>
            @foreach ($offers as $offer)
                <div class="card-raised flex flex-col gap-3 border-xp-dark/40 bg-xp/10 p-6">
                    <div class="flex items-center justify-between gap-3">
                        <x-ui.pill tone="xp">Diskon {{ rtrim(rtrim(number_format((float) $offer->coupon_discount, 2), '0'), '.') }}%</x-ui.pill>
                        <span class="text-sm font-bold text-ink-muted">s.d. {{ \Carbon\Carbon::parse($offer->coupon_validity)->locale('id')->translatedFormat('d M Y') }}</span>
                    </div>
                    @if ($offer->coupon_title)
                        <h3 class="text-xl font-black">{{ $offer->coupon_title }}</h3>
                    @endif
                    <p class="text-ink-muted">{{ $offer->coupon_announcement }}</p>
                    <p class="mt-auto font-bold">Kode: <span class="rounded-lg bg-page px-2 py-1 font-black tracking-wider">{{ $offer->coupon_name }}</span></p>
                    @if ($offer->course)
                        <a href="{{ $offer->course->url }}" class="font-extrabold">Untuk course {{ $offer->course->course_name }} &rarr;</a>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endif

{{-- Popular courses --}}
<section class="mx-auto max-w-site px-6 py-16" aria-labelledby="h-popular">
    <x-site.section-heading id="h-popular" title="Course populer" subtitle="Diurutkan dari yang paling banyak diikuti.">
        <x-ui.button :href="route('course.all')" variant="secondary" size="sm">Lihat semua</x-ui.button>
    </x-site.section-heading>
    @if ($popular->isEmpty())
        <x-site.empty title="Belum ada course" icon="book">Course akan tampil di sini setelah disetujui admin.</x-site.empty>
    @else
        <div class="grid grid-cols-[repeat(auto-fill,minmax(250px,1fr))] gap-5">
            @foreach ($popular as $course)
                <x-site.course-card :course="$course" />
            @endforeach
        </div>
    @endif
</section>

{{-- How it works --}}
<section class="bg-[#1F1B3A] px-6 py-16 text-white" aria-labelledby="h-how">
    <div class="mx-auto max-w-site">
        <h2 id="h-how" class="mb-8 text-center text-3xl font-black sm:text-[34px]">Cara belajar di {{ config('app.name') }}</h2>
        <div class="grid gap-5 md:grid-cols-3">
            @foreach ([
                ['Pilih course', $single ? 'Pilih course yang ingin kamu kuasai. Setiap course dipecah menjadi unit dan pelajaran pendek.' : 'Bahasa, musik, atau bidang lain. Setiap course dipecah menjadi unit dan pelajaran pendek.'],
                ['Ikuti jalur belajar', 'Tonton materi, kerjakan latihan, lalu buka pelajaran berikutnya. Quiz di akhir unit menguji pemahamanmu.'],
                ['Kumpulkan XP dan streak', 'Capai target harian, jaga streak, naik peringkat di leaderboard mingguan, dan raih badge.'],
            ] as $i => [$title, $text])
                <div class="rounded-3xl bg-white/[0.07] p-7">
                    <span @class(['mb-4 flex h-12 w-12 items-center justify-center rounded-2xl text-xl font-black', 'bg-brand text-brand-on' => $i < 2, 'bg-xp text-[#1F1B3A]' => $i === 2])>{{ $i + 1 }}</span>
                    <h3 class="mb-2 text-xl font-black">{{ $title }}</h3>
                    <p class="leading-relaxed text-[#D6D2EE]">{{ $text }}</p>
                </div>
            @endforeach
        </div>
        @guest
            <div class="mt-10 flex justify-center">
                <x-ui.button :href="route('register')" size="lg">Daftar gratis</x-ui.button>
            </div>
        @endguest
    </div>
</section>

{{-- Testimonials --}}
@if ($testimonials->isNotEmpty())
    <section class="mx-auto max-w-site px-6 py-16" aria-labelledby="h-testimonials">
        <x-site.section-heading id="h-testimonials" title="Kata mereka" />
        <div class="grid gap-5 md:grid-cols-3">
            @foreach ($testimonials as $t)
                <figure class="card flex flex-col gap-4 p-6">
                    <x-site.stars :value="$t->rating" />
                    <blockquote class="flex-1 leading-relaxed">{{ $t->comment }}</blockquote>
                    <figcaption class="flex items-center gap-3">
                        <x-site.avatar :user="$t->user" />
                        <span class="font-black">{{ $t->user?->publicName() }}</span>
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </section>
@endif

{{-- Blog --}}
@if ($posts->isNotEmpty())
    <section class="bg-surface px-6 py-16" aria-labelledby="h-blog">
        <div class="mx-auto max-w-site">
            <x-site.section-heading id="h-blog" title="Dari blog">
                <x-ui.button :href="route('blog')" variant="secondary" size="sm">Semua artikel</x-ui.button>
            </x-site.section-heading>
            <div class="grid gap-5 md:grid-cols-3">
                @foreach ($posts as $post)
                    @include('site.blog.partials.card', ['post' => $post])
                @endforeach
            </div>
        </div>
    </section>
@endif

@endsection
