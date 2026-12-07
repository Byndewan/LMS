{{-- Light/dark switch (Alpine store "theme", see resources/js/site.js). --}}
<button type="button" x-data @click="$store.theme.toggle()"
        :aria-label="$store.theme.dark ? 'Pakai mode terang' : 'Pakai mode gelap'"
        aria-label="Ganti tema"
        {{ $attributes->merge(['class' => 'inline-flex h-11 w-11 items-center justify-center rounded-2xl border-2 border-line text-ink-muted hover:bg-surface']) }}>
    <x-ui.icon name="moon" class="h-5 w-5 dark:hidden" />
    <x-ui.icon name="sun" class="hidden h-5 w-5 dark:block" />
</button>
