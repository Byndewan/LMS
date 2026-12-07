{{-- Toast notifications: the session flash ("message" + "alert-type") and window.toast() calls. --}}
@php
    $flash = session('message');
    $type = in_array(session('alert-type'), ['success', 'error', 'warning', 'info'], true) ? session('alert-type') : 'info';
@endphp
<div x-data x-init="@if ($flash) $store.toasts.push(@js($flash), @js($type)) @endif"
     class="pointer-events-none fixed inset-x-0 top-4 z-[60] flex flex-col items-center gap-2 px-4 sm:items-end sm:pr-6"
     role="status" aria-live="polite">
    <template x-for="toast in $store.toasts.items" :key="toast.id">
        <div class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-2xl border-2 border-b-4 bg-page px-4 py-3 shadow-lg"
             :class="{
                 'border-success text-success-ink': toast.type === 'success',
                 'border-danger text-danger-ink': toast.type === 'error',
                 'border-xp-dark text-xp-ink': toast.type === 'warning',
                 'border-line text-ink': toast.type === 'info',
             }">
            <p class="flex-1 font-bold" x-text="toast.message"></p>
            <button type="button" class="-mr-1 inline-flex h-8 w-8 items-center justify-center rounded-lg text-ink-muted hover:bg-surface"
                    @click="$store.toasts.dismiss(toast.id)" aria-label="Tutup notifikasi">
                <x-ui.icon name="x" class="h-4 w-4" />
            </button>
        </div>
    </template>
</div>
