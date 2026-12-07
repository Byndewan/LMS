{{-- Student: edit profile (F5). --}}
@extends('layouts.learn')

@section('title', 'Profil')
@section('topbar') @include('learn.partials.page') @endsection

@section('content')
<div class="mx-auto flex max-w-xl flex-col gap-6">
    <div class="flex items-center gap-4">
        <x-site.avatar :user="$profileData" size="h-20 w-20 text-3xl" />
        <div>
            <h1 class="text-3xl font-black">{{ $profileData->name }}</h1>
            <p class="font-bold text-ink-muted">Tampil di leaderboard sebagai <strong>{{ $profileData->publicName() }}</strong></p>
        </div>
    </div>

    <form method="POST" action="{{ route('user.profile.update') }}" enctype="multipart/form-data" class="card flex flex-col gap-5 p-6"
          x-data="{ preview: null }">
        @csrf
        <x-site.errors />
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="name" class="label">Nama</label>
                <input id="name" name="name" value="{{ old('name', $profileData->name) }}" required maxlength="255" autocomplete="name" class="field">
            </div>
            <div>
                <label for="username" class="label">Username <span class="font-bold text-ink-faint">(opsional)</span></label>
                <input id="username" name="username" value="{{ old('username', $profileData->username) }}" maxlength="255" autocomplete="username" class="field">
            </div>
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email', $profileData->email) }}" required maxlength="255" autocomplete="email" class="field">
            </div>
            <div>
                <label for="phone" class="label">Telepon <span class="font-bold text-ink-faint">(opsional)</span></label>
                <input id="phone" type="tel" name="phone" value="{{ old('phone', $profileData->phone) }}" maxlength="30" autocomplete="tel" class="field">
            </div>
            <div class="sm:col-span-2">
                <label for="address" class="label">Alamat <span class="font-bold text-ink-faint">(opsional)</span></label>
                <input id="address" name="address" value="{{ old('address', $profileData->address) }}" maxlength="255" autocomplete="street-address" class="field">
            </div>
            <div class="sm:col-span-2">
                <label for="photo" class="label">Foto profil</label>
                <div class="flex items-center gap-4">
                    <template x-if="preview"><img :src="preview" alt="" class="h-16 w-16 rounded-full object-cover"></template>
                    <input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="field"
                           @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null">
                </div>
                <p class="mt-1.5 text-sm font-bold text-ink-muted">JPG, PNG atau WebP, maksimal 2 MB.</p>
            </div>
        </div>
        <div><x-ui.button type="submit">Simpan profil</x-ui.button></div>
    </form>
</div>
@endsection

@section('aside') @include('learn.partials.aside') @endsection
