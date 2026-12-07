{{-- Student: chat with instructors (F5). Same endpoints as the instructor's chat (ChatController). --}}
@extends('layouts.learn')

@section('title', 'Chat instruktur')

@section('content')
<div class="mx-auto flex max-w-4xl flex-col gap-6"
     x-data="studentChat(@js(['me' => auth()->id(), 'instructors' => $instructors->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'avatar' => $u->avatarUrl()])->values()]))">
    <h1 class="text-3xl font-black">Chat instruktur</h1>

    <div class="card flex min-h-[520px] flex-wrap overflow-hidden">
        <nav class="w-full border-b-2 border-line p-3 sm:w-64 sm:border-b-0 sm:border-r-2" aria-label="Percakapan">
            <p class="px-2 pb-2 text-sm font-black uppercase tracking-wider text-ink-muted">Percakapan</p>
            <template x-if="contacts.length === 0">
                <p class="px-2 text-sm font-bold text-ink-muted">Belum ada percakapan. Beli course untuk bisa chat dengan instrukturnya.</p>
            </template>
            <ul class="flex gap-1 overflow-x-auto sm:flex-col">
                <template x-for="c in contacts" :key="c.id">
                    <li>
                        <button type="button" @click="open(c)" :aria-current="active && active.id === c.id ? 'true' : null"
                                class="flex w-full items-center gap-3 whitespace-nowrap rounded-xl px-3 py-2.5 text-left font-bold"
                                :class="active && active.id === c.id ? 'bg-brand-soft text-brand-ink' : 'hover:bg-surface'">
                            <template x-if="c.avatar"><img :src="c.avatar" alt="" class="h-9 w-9 rounded-full object-cover"></template>
                            <template x-if="!c.avatar"><span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-soft font-black uppercase text-brand-ink" x-text="c.name.charAt(0)"></span></template>
                            <span class="truncate" x-text="c.name"></span>
                        </button>
                    </li>
                </template>
            </ul>
        </nav>

        <section class="flex min-w-0 flex-1 flex-col" aria-live="polite">
            <template x-if="!active">
                <div class="flex flex-1 items-center justify-center p-8 text-center font-bold text-ink-muted">Pilih instruktur untuk mulai chat.</div>
            </template>
            <template x-if="active">
                <div class="flex flex-1 flex-col">
                    <header class="border-b-2 border-line px-5 py-3 font-black" x-text="active.name"></header>
                    <ol class="flex max-h-[420px] flex-1 flex-col gap-3 overflow-y-auto p-5" x-ref="list">
                        <template x-for="m in messages" :key="m.id">
                            <li class="flex" :class="m.sender_id === me ? 'justify-end' : 'justify-start'">
                                <div class="max-w-[80%] rounded-2xl px-4 py-2.5" :class="m.sender_id === me ? 'bg-brand text-brand-on' : 'bg-surface'">
                                    <p class="whitespace-pre-line" x-text="m.msg"></p>
                                    <p class="mt-1 text-xs font-bold opacity-70" x-text="new Date(m.created_at).toLocaleString('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })"></p>
                                </div>
                            </li>
                        </template>
                        <template x-if="messages.length === 0"><li class="text-center font-bold text-ink-muted">Belum ada pesan.</li></template>
                    </ol>
                    <form class="flex gap-2 border-t-2 border-line p-3" @submit.prevent="sendMsg()">
                        <label for="chat-msg" class="sr-only">Pesan</label>
                        <input id="chat-msg" x-model="draft" maxlength="2000" required class="field flex-1" placeholder="Tulis pesan" autocomplete="off">
                        <x-ui.button type="submit" x-bind:disabled="busy || !draft.trim()">Kirim</x-ui.button>
                    </form>
                </div>
            </template>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
function studentChat(cfg) {
    const headers = () => ({ 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content });
    return {
        me: cfg.me,
        contacts: [...cfg.instructors],
        active: null,
        messages: [],
        draft: '',
        busy: false,
        timer: null,
        async init() {
            try {
                const res = await fetch('/user-all', { headers: headers() });
                const users = res.ok ? await res.json() : [];
                users.filter((u) => u.id !== this.me && !this.contacts.some((c) => c.id === u.id))
                    .forEach((u) => this.contacts.push({ id: u.id, name: u.name, avatar: null }));
            } catch (e) { /* list stays as is */ }
            const to = Number(new URLSearchParams(location.search).get('to'));
            const first = this.contacts.find((c) => c.id === to);
            if (first) this.open(first);
        },
        async open(contact) {
            this.active = contact;
            await this.load();
            clearInterval(this.timer);
            this.timer = setInterval(() => { if (document.visibilityState === 'visible') this.load(); }, 4000);
        },
        async load() {
            if (!this.active) return;
            const res = await fetch('/user-message/' + this.active.id, { headers: headers() });
            if (!res.ok) return;
            const data = await res.json();
            const atBottom = !this.$refs.list || this.$refs.list.scrollTop + this.$refs.list.clientHeight >= this.$refs.list.scrollHeight - 40;
            this.messages = data.messages || [];
            if (atBottom) this.$nextTick(() => { if (this.$refs.list) this.$refs.list.scrollTop = this.$refs.list.scrollHeight; });
        },
        async sendMsg() {
            const msg = this.draft.trim();
            if (!msg || !this.active) return;
            this.busy = true;
            const res = await fetch('/send-message', { method: 'POST', headers: headers(), body: JSON.stringify({ receiver_id: this.active.id, msg }) });
            this.busy = false;
            if (!res.ok) { window.toast('Pesan gagal dikirim.', 'error'); return; }
            this.draft = '';
            await this.load();
            this.$nextTick(() => { if (this.$refs.list) this.$refs.list.scrollTop = this.$refs.list.scrollHeight; });
        },
    };
}
</script>
@endpush
