@extends('site.auth.layout')

@section('title', 'Masuk')
@section('heading', 'Masuk')
@section('subheading', 'Lanjutkan jalur belajarmu.')

@section('form')
<form method="POST" action="{{ route('login') }}" class="flex flex-col gap-5">
    @csrf
    <div>
        <label for="email" class="label">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="field">
    </div>
    <div x-data="{ show: false }">
        <div class="flex items-center justify-between">
            <label for="password" class="label">Password</label>
            <a href="{{ route('forgot-password') }}" class="mb-1.5 text-sm font-extrabold">Lupa password?</a>
        </div>
        <div class="relative">
            <input id="password" :type="show ? 'text' : 'password'" type="password" name="password" required autocomplete="current-password" class="field pr-24">
            <button type="button" class="absolute inset-y-0 right-2 my-auto h-9 rounded-lg px-3 text-sm font-extrabold text-ink-muted hover:bg-surface"
                    @click="show = !show" x-text="show ? 'Sembunyikan' : 'Lihat'" :aria-pressed="show.toString()">Lihat</button>
        </div>
    </div>
    <label class="flex items-center gap-3 font-bold">
        <input type="checkbox" name="remember" value="1" class="h-5 w-5 rounded accent-brand" @checked(old('remember'))>
        Ingat saya
    </label>
    <x-ui.button type="submit" size="lg" class="w-full">Masuk</x-ui.button>
</form>
@endsection

@section('below')
    Belum punya akun? <a href="{{ route('register') }}">Daftar gratis</a>
@endsection
