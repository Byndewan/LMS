@extends('layouts.site')

@use('App\Models\Course')
@php
    $image = $course->course_image && is_file(public_path($course->course_image)) ? asset($course->course_image) : null;
    $video = $course->video && is_file(public_path($course->video)) ? asset($course->video) : null;
    $instructor = $course->user;
    $sections = $course->sections;
@endphp

@section('title', $course->course_name)

@push('head')
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags((string) ($course->course_title ?: $course->description)), 155) }}">
@endpush

@section('content')

{{-- Header band --}}
<section class="border-b-2 border-line bg-surface">
    <div class="mx-auto max-w-site px-6 pb-10 pt-8 lg:pr-[420px]">
        <nav aria-label="Breadcrumb" class="mb-4 text-sm font-bold text-ink-muted">
            <a href="{{ route('index') }}" class="text-ink-muted">Beranda</a><span aria-hidden="true"> / </span>
            @if ($course->category)
                <a href="{{ url('category/'.$course->category->id.'/'.$course->category->category_slug) }}" class="text-ink-muted">{{ $course->category->category_name }}</a><span aria-hidden="true"> / </span>
            @endif
            <span aria-current="page">{{ $course->course_name }}</span>
        </nav>
        <div class="mb-4 flex flex-wrap gap-2">
            @if ($course->label)<x-ui.pill>{{ $course->label }}</x-ui.pill>@endif
            @if ((string) $course->bestseller === '1')<x-ui.pill tone="xp">Terlaris</x-ui.pill>@endif
            @if ((string) $course->status !== '1')<x-ui.pill tone="danger">Belum disetujui</x-ui.pill>@endif
        </div>
        <h1 class="mb-3 text-3xl font-black leading-tight tracking-tight sm:text-[42px]">{{ $course->course_name }}</h1>
        @if ($course->course_title)
            <p class="mb-5 text-lg leading-relaxed text-ink-muted">{{ $course->course_title }}</p>
        @endif
        <div class="flex flex-wrap items-center gap-x-5 gap-y-2 font-bold text-ink-muted">
            @if ($rating['total'] > 0)
                <span class="inline-flex items-center gap-2"><span class="font-black text-xp-ink">{{ number_format($rating['average'], 1) }}</span><x-site.stars :value="$rating['average']" /> ({{ $rating['total'] }} ulasan)</span>
            @endif
            <span>{{ $course->students_count }} siswa</span>
            <span>{{ $sections->count() }} unit · {{ $lectureCount }} pelajaran</span>
            @if ($instructor)
                <span>oleh <a href="{{ route('instructor.details', $instructor->id) }}">{{ $instructor->name }}</a></span>
            @endif
            <span>Diperbarui {{ $course->updated_at?->locale('id')->translatedFormat('d M Y') }}</span>
        </div>
    </div>
</section>

<div class="mx-auto grid max-w-site gap-10 px-6 py-10 lg:grid-cols-[minmax(0,1fr)_380px]">

    {{-- Purchase card (first on phones, right column on desktop) --}}
    <aside class="lg:order-2 lg:-mt-72" aria-label="Beli course">
        <div class="card-raised overflow-hidden lg:sticky lg:top-24" x-data="{ preview: false, coupon: '' }">
            <div class="relative aspect-[16/9] bg-brand-soft">
                @if ($image)
                    <img src="{{ $image }}" alt="" class="h-full w-full object-cover">
                @endif
                @if ($video)
                    <button type="button" @click="preview = true; $nextTick(() => $refs.video.play())"
                            class="absolute inset-0 flex flex-col items-center justify-center gap-2 bg-black/35 font-black text-white">
                        <span class="flex h-16 w-16 items-center justify-center rounded-full bg-white text-[#1F1B3A]"><x-ui.icon name="play" class="h-8 w-8" /></span>
                        Tonton pratinjau
                    </button>
                @endif
            </div>

            <div class="flex flex-col gap-4 p-6">
                @if ($isEnrolled)
                    <p class="font-black text-success-ink">Kamu sudah memiliki course ini.</p>
                    <x-ui.button :href="route('course.view', $course->id)" size="lg">Lanjutkan belajar</x-ui.button>
                @else
                    <div class="flex flex-wrap items-baseline gap-3">
                        <span class="text-4xl font-black">{{ Course::formatPrice($course->price) }}</span>
                        @if ($course->has_discount)
                            <span class="text-lg font-bold text-ink-faint line-through">{{ Course::formatPrice($course->selling_price) }}</span>
                            <x-ui.pill tone="xp">-{{ round($course->discount_percent) }}%</x-ui.pill>
                        @endif
                    </div>

                    <div x-data="{ inCart: @js($inCart), busy: false }" class="flex flex-col gap-3">
                        <template x-if="!inCart">
                            <button type="button" class="btn btn-primary btn-lg" :disabled="busy"
                                    @click="busy = true; inCart = await LMS.addToCart({{ $course->id }}); busy = false">Tambah ke keranjang</button>
                        </template>
                        <template x-if="inCart">
                            <a href="{{ route('mycart') }}" class="btn btn-success btn-lg">Lihat keranjang</a>
                        </template>
                        <button type="button" class="btn btn-secondary" :disabled="busy" @click="busy = true; await LMS.buyNow({{ $course->id }}); busy = false">Beli sekarang</button>
                        <button type="button" class="btn btn-secondary" @click="LMS.addToWishlist({{ $course->id }})">
                            <x-ui.icon name="heart" class="h-5 w-5" />Simpan ke wishlist
                        </button>
                    </div>

                    @if ($courseCoupons->isNotEmpty())
                        <form class="flex flex-col gap-2 border-t-2 border-line pt-4"
                              @submit.prevent="if (await LMS.applyCourseCoupon(coupon, {{ $course->id }})) coupon = ''">
                            <label for="courseCoupon" class="label">Punya kupon untuk course ini?</label>
                            <div class="flex gap-2">
                                <input id="courseCoupon" type="text" x-model="coupon" class="field py-2.5" autocomplete="off" required>
                                <button type="submit" class="btn btn-secondary btn-sm">Pakai</button>
                            </div>
                            <p class="text-sm font-bold text-ink-muted">Kupon tersedia:
                                @foreach ($courseCoupons as $c)
                                    <span class="rounded-md bg-surface px-1.5 py-0.5 font-black text-ink">{{ $c->coupon_name }}</span> ({{ rtrim(rtrim(number_format((float) $c->coupon_discount, 2), '0'), '.') }}%)@if (! $loop->last), @endif
                                @endforeach
                            </p>
                        </form>
                    @endif
                @endif

                <dl class="grid grid-cols-2 gap-3 border-t-2 border-line pt-4 text-sm">
                    @foreach (array_filter([
                        'Durasi' => $course->duration ? $course->duration.' jam' : null,
                        'Pelajaran' => $lectureCount,
                        'Level' => $course->label,
                        'Materi tambahan' => $course->resources,
                        'Sertifikat' => $course->certificate,
                    ], fn ($v) => $v !== null && $v !== '') as $term => $value)
                        <div>
                            <dt class="font-bold text-ink-muted">{{ $term }}</dt>
                            <dd class="font-black">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            @if ($video)
                <div x-show="preview" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4"
                     @keydown.escape.window="preview = false; $refs.video.pause()" role="dialog" aria-modal="true" aria-label="Pratinjau course">
                    <div class="w-full max-w-3xl" @click.outside="preview = false; $refs.video.pause()">
                        <div class="mb-3 flex justify-end">
                            <button type="button" class="btn btn-secondary btn-sm" @click="preview = false; $refs.video.pause()">Tutup</button>
                        </div>
                        <video x-ref="video" controls playsinline preload="none" @if ($image) poster="{{ $image }}" @endif class="w-full rounded-2xl bg-black">
                            <source src="{{ $video }}" type="video/mp4">
                        </video>
                    </div>
                </div>
            @endif
        </div>
    </aside>

    {{-- Main column --}}
    <div class="flex min-w-0 flex-col gap-12 lg:order-1">

        @if ($goals->isNotEmpty())
            <section class="card p-6" aria-labelledby="h-goals">
                <h2 id="h-goals" class="mb-4 text-2xl font-black">Yang akan kamu pelajari</h2>
                <ul class="grid gap-3 sm:grid-cols-2">
                    @foreach ($goals as $goal)
                        <li class="flex gap-3"><x-ui.icon name="check" class="mt-0.5 h-5 w-5 text-success" />{{ $goal->goal_name }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section aria-labelledby="h-content">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
                <h2 id="h-content" class="text-2xl font-black">Isi course</h2>
                <p class="font-bold text-ink-muted">{{ $sections->count() }} unit · {{ $lectureCount }} pelajaran @if ($course->duration) · {{ $course->duration }} jam @endif</p>
            </div>
            @if ($sections->isEmpty())
                <x-site.empty title="Materi sedang disiapkan" icon="book" />
            @else
                <div class="flex flex-col gap-3">
                    @foreach ($sections as $i => $section)
                        <details class="card group" @if ($i === 0) open @endif>
                            <summary class="flex cursor-pointer list-none items-center gap-4 p-5 [&::-webkit-details-marker]:hidden">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-brand-soft font-black text-brand-ink">{{ $i + 1 }}</span>
                                <span class="flex min-w-0 flex-1 flex-col">
                                    <span class="text-sm font-black uppercase tracking-wider text-ink-muted">Unit {{ $i + 1 }}</span>
                                    <span class="text-lg font-black">{{ $section->section_title }}</span>
                                </span>
                                <span class="text-sm font-bold text-ink-muted">{{ $section->lectures->count() }} pelajaran</span>
                                <x-ui.icon name="chevron-down" class="h-5 w-5 text-ink-muted transition-transform group-open:rotate-180" />
                            </summary>
                            <ol class="border-t-2 border-line px-5 py-3">
                                @foreach ($section->lectures->sortBy('id') as $lecture)
                                    <li class="flex items-center gap-3 py-2.5">
                                        <x-ui.icon :name="$lecture->video || $lecture->url ? 'play' : 'book'" class="h-5 w-5 text-ink-faint" />
                                        <span>{{ $lecture->lecture_title }}</span>
                                        @unless ($isEnrolled)
                                            <x-ui.icon name="lock" class="ml-auto h-4 w-4 text-ink-faint" label="Terkunci" />
                                        @endunless
                                    </li>
                                @endforeach
                            </ol>
                        </details>
                    @endforeach
                </div>
            @endif
        </section>

        @if ($course->prerequisite)
            <section aria-labelledby="h-req">
                <h2 id="h-req" class="mb-3 text-2xl font-black">Persyaratan</h2>
                <p class="leading-relaxed text-ink-muted">{{ $course->prerequisite }}</p>
            </section>
        @endif

        @if ($course->description)
            <section aria-labelledby="h-desc" x-data="{ more: false }">
                <h2 id="h-desc" class="mb-3 text-2xl font-black">Deskripsi</h2>
                <div class="relative overflow-hidden" :class="more ? '' : 'max-h-72'">
                    <div class="site-prose">{!! \App\Support\Html::clean($course->description) !!}</div>
                    <div x-show="!more" class="pointer-events-none absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-page"></div>
                </div>
                <button type="button" class="mt-3 font-extrabold text-brand-ink" @click="more = !more" x-text="more ? 'Tampilkan lebih sedikit' : 'Tampilkan semua'">Tampilkan semua</button>
            </section>
        @endif

        @if ($instructor)
            <section aria-labelledby="h-instructor">
                <h2 id="h-instructor" class="mb-4 text-2xl font-black">Instruktur</h2>
                <div class="card flex flex-col gap-4 p-6 sm:flex-row">
                    <x-site.avatar :user="$instructor" size="h-20 w-20 text-3xl" />
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('instructor.details', $instructor->id) }}" class="text-xl font-black">{{ $instructor->name }}</a>
                        <p class="mb-3 mt-1 text-sm font-bold text-ink-muted">{{ $instructorStats['courses'] }} course · {{ $instructorStats['students'] }} siswa · {{ $instructorStats['reviews'] }} ulasan</p>
                        @if ($bio = optional($instructor->instructorDescription)->description)
                            <p class="leading-relaxed text-ink-muted">{{ \Illuminate\Support\Str::limit(strip_tags($bio), 320) }}</p>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        <section aria-labelledby="h-reviews">
            <h2 id="h-reviews" class="mb-4 text-2xl font-black">Ulasan siswa</h2>
            @if ($rating['total'] > 0)
                <div class="card mb-6 flex flex-col gap-6 p-6 sm:flex-row sm:items-center">
                    <div class="text-center sm:w-40">
                        <p class="text-5xl font-black text-xp-ink">{{ number_format($rating['average'], 1) }}</p>
                        <x-site.stars :value="$rating['average']" class="mt-1" />
                        <p class="mt-1 text-sm font-bold text-ink-muted">{{ $rating['total'] }} ulasan</p>
                    </div>
                    <ul class="flex flex-1 flex-col gap-2">
                        @foreach ($rating['bars'] as $star => $pct)
                            <li class="flex items-center gap-3 text-sm font-bold">
                                <span class="w-14 text-ink-muted">{{ $star }} bintang</span>
                                <x-ui.progress :value="$pct" color="xp" size="sm" :label="$star.' bintang: '.$pct.'%'" class="flex-1" />
                                <span class="w-10 text-right text-ink-muted">{{ $pct }}%</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <ul class="flex flex-col gap-4">
                    @foreach ($reviews as $review)
                        <li class="card p-5">
                            <div class="mb-2 flex items-center gap-3">
                                <x-site.avatar :user="$review->user" />
                                <div>
                                    <p class="font-black">{{ $review->user?->publicName() }}</p>
                                    <p class="text-sm font-bold text-ink-muted">{{ $review->created_at?->locale('id')->diffForHumans() }}</p>
                                </div>
                                <x-site.stars :value="$review->rating" class="ml-auto" />
                            </div>
                            <p class="leading-relaxed">{{ $review->comment }}</p>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-ink-muted">Belum ada ulasan untuk course ini.</p>
            @endif

            <div class="mt-6">
                @guest
                    <p class="font-bold text-ink-muted"><a href="{{ route('login') }}">Masuk</a> untuk menulis ulasan.</p>
                @else
                    @if ($isEnrolled && ! $hasReviewed)
                        <form method="POST" action="{{ route('store.review') }}" class="card flex flex-col gap-4 p-6">
                            @csrf
                            <input type="hidden" name="course_id" value="{{ $course->id }}">
                            <h3 class="text-xl font-black">Tulis ulasan</h3>
                            @if ($errors->any())
                                <p class="rounded-xl bg-danger-soft px-4 py-3 font-bold text-danger-ink">{{ $errors->first() }}</p>
                            @endif
                            <fieldset>
                                <legend class="label">Rating</legend>
                                <div class="flex flex-row-reverse justify-end gap-1">
                                    @for ($star = 5; $star >= 1; $star--)
                                        <input type="radio" name="rate" id="rate{{ $star }}" value="{{ $star }}" class="peer sr-only" @checked((int) old('rate') === $star) required>
                                        <label for="rate{{ $star }}" class="cursor-pointer rounded-md text-line hover:text-xp peer-checked:text-xp [&:hover~label]:text-xp [input:focus-visible+&]:outline [input:focus-visible+&]:outline-2 [input:focus-visible+&]:outline-brand" title="{{ $star }} bintang">
                                            <x-ui.icon name="star" class="h-8 w-8" /><span class="sr-only">{{ $star }} bintang</span>
                                        </label>
                                    @endfor
                                </div>
                            </fieldset>
                            <div>
                                <label for="reviewComment" class="label">Ulasan</label>
                                <textarea id="reviewComment" name="comment" rows="4" maxlength="2000" required class="field">{{ old('comment') }}</textarea>
                            </div>
                            <div><x-ui.button type="submit">Kirim ulasan</x-ui.button></div>
                        </form>
                    @elseif ($hasReviewed)
                        <p class="font-bold text-ink-muted">Terima kasih, ulasanmu sudah terkirim. Ulasan tampil setelah disetujui admin.</p>
                    @endif
                @endguest
            </div>
        </section>
    </div>
</div>

@if ($relatedCourses->isNotEmpty() || $instructorCourses->isNotEmpty())
    <section class="bg-surface px-6 py-14" aria-labelledby="h-more">
        <div class="mx-auto max-w-site">
            <h2 id="h-more" class="mb-6 text-2xl font-black">Course lainnya</h2>
            <div class="grid grid-cols-[repeat(auto-fill,minmax(250px,1fr))] gap-5">
                @foreach ($relatedCourses->concat($instructorCourses) as $other)
                    <x-site.course-card :course="$other" />
                @endforeach
            </div>
        </div>
    </section>
@endif

@endsection
