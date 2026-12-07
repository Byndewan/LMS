{{-- Student: change password (F5). --}}
@extends('layouts.learn')

@section('title', 'Ganti password')
@section('topbar') @include('learn.partials.page') @endsection

@section('content')
<div class="mx-auto flex max-w-md flex-col gap-6">
    <h1 class="text-3xl font-black">Ganti password</h1>
    <form method="POST" action="{{ route('user.password.update') }}" class="card flex flex-col gap-5 p-6">
        @csrf
        <x-site.errors />
        <div>
            <label for="old_password" class="label">Password sekarang</label>
            <input id="old_password" type="password" name="old_password" required autocomplete="current-password" class="field">
        </div>
        <div>
            <label for="new_password" class="label">Password baru</label>
            <input id="new_password" type="password" name="new_password" required minlength="8" autocomplete="new-password" class="field">
            <p class="mt-1.5 text-sm font-bold text-ink-muted">Minimal 8 karakter.</p>
        </div>
        <div>
            <label for="new_password_confirmation" class="label">Ulangi password baru</label>
            <input id="new_password_confirmation" type="password" name="new_password_confirmation" required autocomplete="new-password" class="field">
        </div>
        <div><x-ui.button type="submit">Simpan password</x-ui.button></div>
    </form>
</div>
@endsection

@section('aside') @include('learn.partials.aside') @endsection
