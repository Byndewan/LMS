@extends('layouts.site')

@php $img = $blog->post_image && is_file(public_path($blog->post_image)) ? asset($blog->post_image) : null; @endphp

@section('title', $blog->post_title)

@section('content')
<article class="mx-auto max-w-3xl px-6 py-12">
    <nav aria-label="Breadcrumb" class="mb-4 text-sm font-bold text-ink-muted">
        <a href="{{ route('blog') }}" class="text-ink-muted">Blog</a>
        @if ($blog->blog_category)
            <span aria-hidden="true"> / </span><a href="{{ url('blog/cat/list/'.$blog->blog_category->id) }}" class="text-ink-muted">{{ $blog->blog_category->category_name }}</a>
        @endif
    </nav>
    <h1 class="mb-3 text-4xl font-black leading-tight tracking-tight">{{ $blog->post_title }}</h1>
    <p class="mb-8 font-bold text-ink-muted"><time datetime="{{ $blog->created_at?->toDateString() }}">{{ $blog->created_at?->locale('id')->translatedFormat('d F Y') }}</time> · {{ $comments->count() }} komentar</p>

    @if ($img)
        <img src="{{ $img }}" alt="" class="mb-8 w-full rounded-3xl object-cover">
    @endif

    <div class="site-prose text-[17px]">{!! \App\Support\Html::clean($blog->long_descp) !!}</div>

    @if ($tags_all)
        <ul class="mt-8 flex flex-wrap gap-2" aria-label="Tag">
            @foreach ($tags_all as $tag)
                <li><x-ui.pill tone="neutral">#{{ $tag }}</x-ui.pill></li>
            @endforeach
        </ul>
    @endif

    {{-- Comments --}}
    <section class="mt-14" aria-labelledby="h-comments" x-data="{ replyTo: null }">
        <h2 id="h-comments" class="mb-6 text-2xl font-black">Komentar ({{ $comments->count() }})</h2>

        @if ($errors->any())
            <p class="mb-4 rounded-xl bg-danger-soft px-4 py-3 font-bold text-danger-ink">{{ $errors->first() }}</p>
        @endif

        <ul class="flex flex-col gap-4">
            @foreach ($comments as $comment)
                <li class="card p-5">
                    <div class="mb-2 flex items-center gap-3">
                        <x-site.avatar :user="$comment->user" />
                        <div>
                            <p class="font-black">{{ $comment->user?->publicName() }}</p>
                            <p class="text-sm font-bold text-ink-muted">{{ $comment->created_at?->locale('id')->diffForHumans() }}</p>
                        </div>
                    </div>
                    <p class="leading-relaxed">{{ $comment->comment }}</p>

                    @if ($comment->replies->isNotEmpty())
                        <ul class="mt-4 flex flex-col gap-3 border-l-4 border-line pl-4">
                            @foreach ($comment->replies as $reply)
                                <li>
                                    <p class="text-sm font-black">{{ $reply->user?->publicName() }} <span class="font-bold text-ink-muted">· {{ $reply->created_at?->locale('id')->diffForHumans() }}</span></p>
                                    <p class="leading-relaxed">{{ $reply->reply }}</p>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @auth
                        <button type="button" class="mt-3 text-sm font-extrabold text-brand-ink" @click="replyTo = replyTo === {{ $comment->id }} ? null : {{ $comment->id }}"
                                :aria-expanded="(replyTo === {{ $comment->id }}).toString()" aria-expanded="false">Balas</button>
                        <form method="POST" action="{{ route('store.reply') }}" class="mt-3 flex flex-col gap-3" x-show="replyTo === {{ $comment->id }}" x-cloak>
                            @csrf
                            <input type="hidden" name="comment_id" value="{{ $comment->id }}">
                            <label for="reply{{ $comment->id }}" class="sr-only">Balasan</label>
                            <textarea id="reply{{ $comment->id }}" name="reply" rows="3" maxlength="2000" required class="field" placeholder="Tulis balasan"></textarea>
                            <div><x-ui.button type="submit" size="sm">Kirim balasan</x-ui.button></div>
                        </form>
                    @endauth
                </li>
            @endforeach
        </ul>

        <div class="mt-8">
            @auth
                <form method="POST" action="{{ route('store.comment') }}" class="card flex flex-col gap-4 p-6">
                    @csrf
                    <input type="hidden" name="blogpost_id" value="{{ $blog->id }}">
                    <label for="newComment" class="text-xl font-black">Tulis komentar</label>
                    <textarea id="newComment" name="comment" rows="4" maxlength="2000" required class="field">{{ old('comment') }}</textarea>
                    <p class="text-sm font-bold text-ink-muted">Komentar tampil setelah disetujui admin.</p>
                    <div><x-ui.button type="submit">Kirim komentar</x-ui.button></div>
                </form>
            @else
                <p class="font-bold text-ink-muted"><a href="{{ route('login') }}">Masuk</a> untuk menulis komentar.</p>
            @endauth
        </div>
    </section>
</article>

@if ($post->isNotEmpty())
    <section class="bg-surface px-6 py-14" aria-labelledby="h-latest">
        <div class="mx-auto max-w-site">
            <h2 id="h-latest" class="mb-6 text-2xl font-black">Artikel terbaru</h2>
            <div class="grid gap-5 md:grid-cols-3">
                @foreach ($post as $p)
                    @include('site.blog.partials.card', ['post' => $p])
                @endforeach
            </div>
        </div>
    </section>
@endif
@endsection
