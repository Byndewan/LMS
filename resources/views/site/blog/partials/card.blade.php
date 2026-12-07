{{-- Blog post card. --}}
@php $img = $post->post_image && is_file(public_path($post->post_image)) ? asset($post->post_image) : null; @endphp
<article class="tile group relative flex flex-col overflow-hidden">
    <div class="aspect-[16/9] overflow-hidden bg-brand-soft">
        @if ($img)
            <img src="{{ $img }}" alt="" loading="lazy" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]">
        @endif
    </div>
    <div class="flex flex-1 flex-col gap-2 p-5">
        <p class="text-sm font-bold text-ink-muted"><time datetime="{{ $post->created_at?->toDateString() }}">{{ $post->created_at?->locale('id')->translatedFormat('d M Y') }}</time></p>
        <h3 class="text-lg font-black leading-snug">
            <a href="{{ url('blog/details/'.$post->post_slug) }}" class="text-ink no-underline after:absolute after:inset-0 after:content-['']">{{ $post->post_title }}</a>
        </h3>
        <p class="line-clamp-3 text-ink-muted">{{ \Illuminate\Support\Str::limit(strip_tags(html_entity_decode((string) $post->long_descp)), 140) }}</p>
    </div>
</article>
