{{-- Become an instructor, step 1: account (AdminController::InstructorRegister). --}}
@extends('layouts.site')

@section('title', 'Jadi instruktur')

@section('content')
<div class="mx-auto flex max-w-site flex-wrap items-start gap-10 px-6 py-14">
    <div class="min-w-0 flex-[1_1_360px]">
        <p class="eyebrow mb-3">Langkah 1 dari 2</p>
        <h1 class="mb-4 text-4xl font-black leading-tight tracking-tight">Ajar di {{ config('app.name') }}</h1>
        <p class="mb-6 text-lg leading-relaxed text-ink-muted">Buat course, susun jalur belajarnya unit demi unit, dan bantu siswa belajar sedikit demi sedikit setiap hari.</p>
        <ul class="flex flex-col gap-3 font-bold">
            <li class="flex items-start gap-3"><x-ui.icon name="check" class="mt-0.5 h-5 w-5 text-success" />Atur unit, pelajaran, dan quiz unit sendiri</li>
            <li class="flex items-start gap-3"><x-ui.icon name="check" class="mt-0.5 h-5 w-5 text-success" />Jawab pertanyaan dan chat dengan siswa</li>
            <li class="flex items-start gap-3"><x-ui.icon name="check" class="mt-0.5 h-5 w-5 text-success" />Akun aktif setelah disetujui admin</li>
        </ul>
    </div>
    <form method="POST" action="{{ route('instructor.register') }}" class="card flex min-w-0 flex-[1_1_420px] flex-col gap-5 p-6 sm:p-8">
        @csrf
        <h2 class="text-xl font-black">Data akun</h2>
        <x-site.errors />
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="name" class="label">Nama lengkap</label>
                <input id="name" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name" class="field">
            </div>
            <div>
                <label for="username" class="label">Username <span class="font-bold text-ink-faint">(opsional)</span></label>
                <input id="username" name="username" value="{{ old('username') }}" maxlength="255" autocomplete="username" class="field">
            </div>
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" class="field">
            </div>
            <div>
                <label for="phone" class="label">Telepon</label>
                <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" maxlength="30" autocomplete="tel" class="field">
            </div>
            <div class="sm:col-span-2">
                <label for="address" class="label">Alamat</label>
                <input id="address" name="address" value="{{ old('address') }}" maxlength="255" autocomplete="street-address" class="field">
            </div>
            <div class="sm:col-span-2">
                <label for="password" class="label">Password</label>
                <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" class="field">
                <p class="mt-1.5 text-sm font-bold text-ink-muted">Minimal 8 karakter.</p>
            </div>
        </div>
        <x-ui.button type="submit" size="lg">Lanjut: latar belakang</x-ui.button>
        <p class="text-center font-bold text-ink-muted">Sudah punya akun instruktur? <a href="{{ route('login') }}">Masuk</a></p>
    </form>
</div>
@endsection
