{{-- Simple pager for LengthAwarePaginator. --}}
@props(['paginator'])
@if ($paginator->hasPages())
    <nav aria-label="Halaman" class="mt-10 flex flex-wrap items-center justify-center gap-2">
        @if ($paginator->onFirstPage())
            <span class="btn btn-secondary btn-sm opacity-50" aria-disabled="true">Sebelumnya</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="btn btn-secondary btn-sm" rel="prev">Sebelumnya</a>
        @endif
        <span class="px-3 font-extrabold text-ink-muted">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="btn btn-secondary btn-sm" rel="next">Berikutnya</a>
        @else
            <span class="btn btn-secondary btn-sm opacity-50" aria-disabled="true">Berikutnya</span>
        @endif
    </nav>
@endif
