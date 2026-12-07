@extends('site.auth.layout')

@section('title', 'Lupa password')
@section('heading', 'Lupa password')
@section('subheading', 'Masukkan email akunmu. Kami kirim tautan untuk membuat password baru.')

@section('form')
<form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-5">
    @csrf
    <div>
        <label for="email" class="label">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="field">
    </div>
    <x-ui.button type="submit" size="lg" class="w-full">Kirim tautan reset</x-ui.button>
</form>
@endsection

@section('below')
    Ingat password? <a href="{{ route('login') }}">Masuk</a>
@endsection
