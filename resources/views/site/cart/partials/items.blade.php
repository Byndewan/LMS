{{-- Cart rows. $removable: show the remove button. --}}
<ul class="flex flex-col divide-y-2 divide-line">
    @foreach ($carts as $item)
        @php
            $course = $courses->get($item->id);
            $img = $course?->course_image && is_file(public_path($course->course_image)) ? asset($course->course_image) : null;
        @endphp
        <li class="flex items-center gap-4 py-4 first:pt-0 last:pb-0">
            <a href="{{ $course?->url ?? '#' }}" class="block h-16 w-24 shrink-0 overflow-hidden rounded-xl bg-brand-soft">
                @if ($img)<img src="{{ $img }}" alt="" class="h-full w-full object-cover">@endif
            </a>
            <div class="min-w-0 flex-1">
                <a href="{{ $course?->url ?? '#' }}" class="line-clamp-2 font-black text-ink no-underline hover:underline">{{ $item->name }}</a>
                @if ($course?->user)
                    <p class="text-sm font-bold text-ink-muted">{{ $course->user->name }}</p>
                @endif
            </div>
            <div class="text-right">
                <p class="font-black">{{ \App\Models\Course::formatPrice($item->price) }}</p>
                @if ($course?->has_discount)
                    <p class="text-sm font-bold text-ink-faint line-through">{{ \App\Models\Course::formatPrice($course->selling_price) }}</p>
                @endif
            </div>
            @if ($removable ?? false)
                <button type="button" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-ink-muted hover:bg-danger-soft hover:text-danger-ink"
                        @click="LMS.removeFromCart(@js($item->rowId))" aria-label="Hapus {{ $item->name }} dari keranjang">
                    <x-ui.icon name="x" class="h-5 w-5" />
                </button>
            @endif
        </li>
    @endforeach
</ul>
