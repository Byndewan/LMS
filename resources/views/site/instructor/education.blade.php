{{-- Become an instructor, step 2: background + CV (AdminController::StoreEducationBackground). --}}
@extends('layouts.site')

@section('title', 'Latar belakang instruktur')

@php
    $degrees = ['High School Diploma' => 'SMA/SMK', 'Associate Degree' => 'Diploma', "Bachelor's Degree" => 'Sarjana (S1)', "Master's Degree" => 'Magister (S2)', 'Doctorate' => 'Doktor (S3)', 'Other' => 'Lainnya'];
@endphp

@section('content')
<div class="mx-auto max-w-3xl px-6 py-14">
    <p class="eyebrow mb-3">Langkah 2 dari 2</p>
    <h1 class="mb-8 text-4xl font-black tracking-tight">Latar belakang</h1>

    <form method="POST" action="{{ route('store.education.background') }}" enctype="multipart/form-data" class="flex flex-col gap-6">
        @csrf
        <x-site.errors />

        <fieldset class="card grid gap-5 p-6 sm:grid-cols-2">
            <legend class="sr-only">Pendidikan</legend>
            <h2 class="text-xl font-black sm:col-span-2" aria-hidden="true">Pendidikan</h2>
            <div>
                <label for="degree" class="label">Pendidikan terakhir</label>
                <select id="degree" name="degree" required class="field">
                    <option value="">Pilih</option>
                    @foreach ($degrees as $value => $label)
                        <option value="{{ $value }}" @selected(old('degree') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="graduation_year" class="label">Tahun lulus</label>
                <select id="graduation_year" name="graduation_year" required class="field">
                    <option value="">Pilih</option>
                    @for ($y = (int) date('Y'); $y >= 1970; $y--)
                        <option value="{{ $y }}" @selected((int) old('graduation_year') === $y)>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div>
                <label for="field_of_study" class="label">Bidang studi</label>
                <input id="field_of_study" name="field_of_study" value="{{ old('field_of_study') }}" required maxlength="255" class="field" placeholder="mis. Sastra Inggris">
            </div>
            <div>
                <label for="university_name" class="label">Kampus / sekolah</label>
                <input id="university_name" name="university_name" value="{{ old('university_name') }}" required maxlength="255" class="field">
            </div>
        </fieldset>

        <fieldset class="card grid gap-5 p-6 sm:grid-cols-2">
            <legend class="sr-only">Pengalaman mengajar</legend>
            <h2 class="text-xl font-black sm:col-span-2" aria-hidden="true">Pengalaman mengajar <span class="text-base font-bold text-ink-faint">(opsional)</span></h2>
            <div>
                <label for="organization_name" class="label">Lembaga</label>
                <input id="organization_name" name="organization_name" value="{{ old('organization_name') }}" maxlength="255" class="field">
            </div>
            <div>
                <label for="position" class="label">Posisi</label>
                <input id="position" name="position" value="{{ old('position') }}" maxlength="255" class="field">
            </div>
            <div>
                <label for="subject_taught" class="label">Mata pelajaran</label>
                <input id="subject_taught" name="subject_taught" value="{{ old('subject_taught') }}" maxlength="255" class="field">
            </div>
            <div>
                <label for="years_experience" class="label">Lama pengalaman (tahun)</label>
                <input id="years_experience" type="number" min="0" max="80" name="years_experience" value="{{ old('years_experience') }}" class="field">
            </div>
            <div>
                <label for="start_date" class="label">Mulai</label>
                <input id="start_date" type="date" name="start_date" value="{{ old('start_date') }}" class="field">
            </div>
            <div>
                <label for="end_date" class="label">Selesai</label>
                <input id="end_date" type="date" name="end_date" value="{{ old('end_date') }}" class="field">
            </div>
            <div class="sm:col-span-2">
                <label for="description" class="label">Ceritakan pengalamanmu</label>
                <textarea id="description" name="description" rows="5" maxlength="5000" class="field">{{ old('description') }}</textarea>
            </div>
        </fieldset>

        <fieldset class="card flex flex-col gap-4 p-6">
            <legend class="sr-only">Kategori dan CV</legend>
            <h2 class="text-xl font-black" aria-hidden="true">Yang akan kamu ajarkan</h2>
            <div class="flex flex-wrap gap-3" role="radiogroup" aria-label="Kategori">
                @foreach ($categories as $cat)
                    <label class="cursor-pointer">
                        <input type="radio" name="language" value="{{ $cat->id }}" class="peer sr-only" required @checked((string) old('language', $categories->count() === 1 ? $cat->id : '') === (string) $cat->id)>
                        <span class="inline-flex rounded-2xl border-2 border-b-4 border-line px-4 py-2.5 font-black peer-checked:border-brand peer-checked:bg-brand-soft peer-checked:text-brand-ink peer-focus-visible:ring-4 peer-focus-visible:ring-brand/40">{{ $cat->category_name }}</span>
                    </label>
                @endforeach
            </div>
            <div>
                <label for="curriculum_vitae" class="label">CV (PDF, maks. 2 MB)</label>
                <input id="curriculum_vitae" type="file" name="curriculum_vitae" accept="application/pdf" required class="field">
                <p class="mt-1.5 text-sm font-bold text-ink-muted">CV hanya bisa dilihat admin.</p>
            </div>
        </fieldset>

        <div><x-ui.button type="submit" size="lg">Kirim pendaftaran</x-ui.button></div>
    </form>
</div>
@endsection
