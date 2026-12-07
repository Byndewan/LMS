@extends('site.auth.layout')

@section('title', 'Daftar')
@section('heading', 'Buat akun')
@section('subheading', 'Gratis. Mulai belajar dalam satu menit.')

@section('form')
<form method="POST" action="{{ route('register') }}" class="flex flex-col gap-5">
    @csrf
    <div>
        <label for="name" class="label">Nama</label>
        <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" maxlength="255" class="field">
    </div>
    <div>
        <label for="email" class="label">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="field">
    </div>
    <div>
        <label for="password" class="label">Password</label>
        <input id="password" type="password" name="password" required autocomplete="new-password" minlength="8" class="field" aria-describedby="pwHelp">
        <p id="pwHelp" class="mt-1.5 text-sm font-bold text-ink-muted">Minimal 8 karakter.</p>
    </div>
    <div>
        <label for="password_confirmation" class="label">Ulangi password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="field">
    </div>
    <x-ui.button type="submit" size="lg" class="w-full">Daftar</x-ui.button>
</form>
@endsection

@section('below')
    Sudah punya akun? <a href="{{ route('login') }}">Masuk</a>
    @if (Route::has('become.instructor'))
        <br><a href="{{ route('become.instructor') }}" class="mt-2 inline-block">Daftar sebagai instruktur</a>
    @endif
@endsection
