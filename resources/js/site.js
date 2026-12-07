// New public site + student area: Alpine only (the old pages keep resources/js/app.js).
import Alpine from 'alpinejs';

// ---------------------------------------------------------------------------
// Light/dark theme. The <head> script in <x-ui.brand-style /> applies the saved
// choice before paint (no flash); this store keeps it in sync with the toggle.
// ---------------------------------------------------------------------------
Alpine.store('theme', {
    mode: localStorage.getItem('theme') || 'system', // 'light' | 'dark' | 'system'
    get dark() {
        return this.mode === 'dark'
            || (this.mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
    },
    set(mode) {
        this.mode = mode;
        if (mode === 'system') localStorage.removeItem('theme');
        else localStorage.setItem('theme', mode);
        this.apply();
    },
    toggle() {
        this.set(this.dark ? 'light' : 'dark');
    },
    apply() {
        document.documentElement.classList.toggle('dark', this.dark);
    },
});

window.matchMedia('(prefers-color-scheme: dark)')
    .addEventListener('change', () => Alpine.store('theme').apply());

// ---------------------------------------------------------------------------
// Toasts. Server flash messages are rendered by <x-ui.toasts />; scripts call
// window.toast('Pesan', 'success' | 'error' | 'info').
// ---------------------------------------------------------------------------
Alpine.store('toasts', {
    items: [],
    next: 1,
    push(message, type = 'info') {
        if (!message) return;
        const id = this.next++;
        this.items.push({ id, message, type });
        setTimeout(() => this.dismiss(id), 5000);
    },
    dismiss(id) {
        this.items = this.items.filter((t) => t.id !== id);
    },
});
window.toast = (message, type = 'info') => Alpine.store('toasts').push(message, type);

// Message left by a page that redirected with JavaScript (e.g. the Midtrans page).
document.addEventListener('alpine:initialized', () => {
    const message = localStorage.getItem('toastr_message');
    if (message) {
        window.toast(message, localStorage.getItem('toastr_type') || 'info');
        localStorage.removeItem('toastr_message');
        localStorage.removeItem('toastr_type');
    }
});

// ---------------------------------------------------------------------------
// Cart, wishlist and coupons. Same endpoints as the old pages; prices and
// coupons are always recomputed by the server (CartController).
// ---------------------------------------------------------------------------
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

async function send(url, { method = 'POST', body = null } = {}) {
    const response = await fetch(url, {
        method,
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: body ? JSON.stringify(body) : null,
        credentials: 'same-origin',
    });
    let data = {};
    try {
        data = await response.json();
    } catch (e) {
        // non-JSON (e.g. a redirect to the login page)
    }
    if (response.status === 401 || response.status === 419) {
        data.error = data.error || 'Sesi kamu habis. Muat ulang halaman lalu coba lagi.';
    }
    return { ok: response.ok && !data.error, data };
}

Alpine.store('cart', { count: 0 });

window.LMS = {
    async addToCart(courseId) {
        const { ok, data } = await send(`/cart/data/store/${courseId}`);
        window.toast(data.success || data.error || 'Gagal menambahkan ke keranjang.', ok ? 'success' : 'error');
        if (ok) Alpine.store('cart').count++;
        return ok;
    },
    async buyNow(courseId) {
        const { ok, data } = await send(`/buy/data/store/${courseId}`);
        // Already in the cart is fine: go to checkout anyway.
        if (ok || /already in your cart/i.test(data.error || '')) {
            window.location.href = '/checkout';
            return true;
        }
        window.toast(data.error || 'Gagal memproses pembelian.', 'error');
        return false;
    },
    async addToWishlist(courseId) {
        const { ok, data } = await send(`/add-to-wishlist/${courseId}`);
        window.toast(data.success || data.error || 'Gagal menambahkan ke wishlist.', ok ? 'success' : 'error');
        return ok;
    },
    async removeFromCart(rowId) {
        const { ok } = await send(`/cart-remove/${rowId}`);
        if (ok) window.location.reload();
        else window.toast('Gagal menghapus course dari keranjang.', 'error');
    },
    async applyCoupon(name) {
        const { ok, data } = await send('/coupon-apply', { body: { coupon_name: name } });
        if (ok) window.location.reload();
        else window.toast(data.error || 'Kupon tidak valid.', 'error');
    },
    async applyCourseCoupon(name, courseId) {
        const { ok, data } = await send('/inscoupon-apply', { body: { coupon_name: name, course_id: courseId } });
        window.toast(data.success || data.error || 'Kupon tidak valid.', ok ? 'success' : 'error');
        return ok;
    },
    async removeCoupon() {
        await send('/coupon-remove', { method: 'GET' });
        window.location.reload();
    },
};

// ---------------------------------------------------------------------------
// Light feedback sounds (quiz, lesson done). Muted choice is remembered.
// ---------------------------------------------------------------------------
Alpine.store('sound', {
    on: localStorage.getItem('sound') !== 'off',
    toggle() {
        this.on = !this.on;
        localStorage.setItem('sound', this.on ? 'on' : 'off');
    },
    play(kind) {
        if (!this.on) return;
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const notes = { good: [660, 880], bad: [300, 220], done: [523, 659, 784] }[kind] || [440];
            notes.forEach((freq, i) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.value = freq;
                const t = ctx.currentTime + i * 0.12;
                gain.gain.setValueAtTime(0.0001, t);
                gain.gain.exponentialRampToValueAtTime(0.18, t + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.0001, t + 0.18);
                osc.connect(gain).connect(ctx.destination);
                osc.start(t);
                osc.stop(t + 0.2);
            });
        } catch (e) {
            // no audio: fine
        }
    },
});

// ---------------------------------------------------------------------------
// Lesson player (F2). The server measures time on the lesson: the page only
// reports while it is visible (and the uploaded video, if any, is playing).
// ---------------------------------------------------------------------------
Alpine.data('lessonPlayer', (cfg) => ({
    seconds: cfg.seconds,
    required: cfg.required,
    done: cfg.done,
    busy: false,
    finished: null, // response of the complete call
    playing: !cfg.nativeVideo,
    get ready() {
        return this.done || this.seconds >= this.required;
    },
    get left() {
        return Math.max(0, this.required - this.seconds);
    },
    get active() {
        return document.visibilityState === 'visible' && this.playing;
    },
    init() {
        if (this.done) return;
        // Local countdown between server reports (the server stays the judge).
        setInterval(() => {
            if (this.active && !this.ready) this.seconds++;
        }, 1000);
        setInterval(() => this.ping(), cfg.interval * 1000);
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') this.ping();
        });
    },
    async ping() {
        if (this.done || !this.active) return;
        const { ok, data } = await send(cfg.pingUrl);
        if (ok) {
            this.seconds = data.seconds;
            this.required = data.required;
            this.done = data.done;
        }
    },
    async complete() {
        if (this.busy) return;
        this.busy = true;
        await this.ping();
        const { ok, data } = await send(cfg.completeUrl);
        this.busy = false;
        if (!ok) {
            if (data.state) {
                this.seconds = data.state.seconds;
                this.required = data.state.required;
            }
            window.toast(data.error || 'Belum bisa ditandai selesai.', 'error');
            return;
        }
        this.done = true;
        this.finished = data;
        Alpine.store('sound').play('done');
        (data.badges || []).forEach((b) => window.toast(`Badge baru: ${b}`, 'success'));
    },
}));

// ---------------------------------------------------------------------------
// Quiz player (F4): one question per screen. Each answer is checked (and locked)
// by the server; the score is computed by the server on submit.
// ---------------------------------------------------------------------------
Alpine.data('quizPlayer', (cfg) => ({
    stage: 'intro', // intro | question | submitting | result
    questions: [],
    index: 0,
    answer: '',
    feedback: null,
    answered: 0,
    busy: false,
    result: null,
    answerUrl: null,
    submitUrl: null,
    get question() {
        return this.questions[this.index] || null;
    },
    get isEssay() {
        return this.question && this.question.type.startsWith('essay');
    },
    get last() {
        return this.index >= this.questions.length - 1;
    },
    get progress() {
        return this.questions.length ? Math.round((this.answered / this.questions.length) * 100) : 0;
    },
    async start() {
        this.busy = true;
        const { ok, data } = await send(cfg.startUrl);
        this.busy = false;
        if (!ok || !data.questions) {
            window.toast(data.error || data.message || 'Quiz belum bisa dimulai.', 'error');
            return;
        }
        Object.assign(this, {
            questions: data.questions, answerUrl: data.answer_url, submitUrl: data.submit_url,
            index: 0, answered: 0, answer: '', feedback: null, result: null, stage: 'question',
        });
        this.$nextTick(() => this.$refs.questionTitle?.focus());
    },
    async check() {
        if (this.busy || this.feedback || (!this.isEssay && this.answer === '')) return;
        this.busy = true;
        const { ok, data } = await send(this.answerUrl, { body: { question_id: this.question.id, answer: this.answer } });
        this.busy = false;
        if (!ok) {
            window.toast(data.error || data.message || 'Jawaban gagal dikirim. Coba lagi.', 'error');
            return;
        }
        this.feedback = data;
        this.answered++;
        if (data.type === 'choice') Alpine.store('sound').play(data.correct ? 'good' : 'bad');
        this.$nextTick(() => this.$refs.feedback?.focus());
    },
    async next() {
        if (!this.feedback) return;
        if (this.last) return this.submit();
        this.index++;
        this.answer = '';
        this.feedback = null;
        this.$nextTick(() => this.$refs.questionTitle?.focus());
    },
    async submit() {
        this.stage = 'submitting';
        const { ok, data } = await send(this.submitUrl);
        if (!ok) {
            this.stage = 'question';
            window.toast(data.error || data.message || 'Gagal mengumpulkan quiz. Coba lagi.', 'error');
            return;
        }
        this.result = data;
        this.stage = 'result';
        Alpine.store('sound').play(data.passed ? 'done' : 'bad');
        (data.badges || []).forEach((b) => window.toast(`Badge baru: ${b}`, 'success'));
    },
}));

window.Alpine = Alpine;
Alpine.start();
