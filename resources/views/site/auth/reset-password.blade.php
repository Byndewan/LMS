@extends('site.auth.layout')

@section('title', 'Buat password baru')
@section('heading', 'Buat password baru')

@section('form')
<form method="POST" action="{{ route('password.store') }}" class="flex flex-col gap-5">
    @csrf
    <input type="hidden" name="token" value="{{ $request->route('token') }}">
    <div>
        <label for="email" class="label">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autocomplete="username" class="field">
    </div>
    <div>
        <label for="password" class="label">Password baru</label>
        <input id="password" type="password" name="password" required autofocus autocomplete="new-password" minlength="8" class="field">
    </div>
    <div>
        <label for="password_confirmation" class="label">Ulangi password baru</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="field">
    </div>
    <x-ui.button type="submit" size="lg" class="w-full">Simpan password</x-ui.button>
</form>
@endsection
