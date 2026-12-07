@extends('admin.admin_dashboard')

@section('admin')

@php
    $mode = old('course_mode', $site->course_mode ?? 'multi');
    $brand = old('brand_color', $site->brand_color ?? \App\Support\SiteMode::DEFAULT_BRAND);
    $palette = \App\Support\BrandColor::palette($brand);
@endphp

<div class="page-content">
    <!--breadcrumb-->
    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="ps-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item"><a href="javascript:;"><i class="bx bx-home-alt"></i></a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">Site Setting</li>
                </ol>
            </nav>
        </div>
    </div>
    <!--end breadcrumb-->

    <form id="myForm" action="{{ route('update.site') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="id" value="{{ $site->id }}">

        @include('partials.form-errors')

        {{-- Category mode --}}
        <div class="card">
            <div class="card-body p-4">
                <h5 class="mb-1">Mode kategori</h5>
                <p class="text-muted mb-4">Menentukan apa yang tampil dan dijual di website publik. Course yang sudah dibeli siswa tetap bisa diakses di mode apa pun, dan panel admin/instruktur selalu melihat semua data.</p>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="d-block border rounded-3 p-3 h-100" style="cursor:pointer">
                            <input class="form-check-input me-2" type="radio" name="course_mode" value="multi" @checked($mode === 'multi')>
                            <strong>Multi kategori</strong>
                            <span class="d-block text-muted mt-1">Banyak kategori tampil, misalnya Bahasa, Piano, dan Gitar, masing-masing berisi banyak course. Pengunjung memilih kategori dulu, lalu course-nya.</span>
                        </label>
                    </div>
                    <div class="col-md-6">
                        <label class="d-block border rounded-3 p-3 h-100" style="cursor:pointer">
                            <input class="form-check-input me-2" type="radio" name="course_mode" value="single" @checked($mode === 'single')>
                            <strong>Single kategori</strong>
                            <span class="d-block text-muted mt-1">Hanya satu kategori yang tampil, misalnya Bahasa saja, tapi isinya tetap boleh banyak course (Inggris, Jepang, Korea, …). Menu kategori disembunyikan dan beranda langsung menampilkan semua course di kategori itu.</span>
                        </label>
                    </div>

                    <div class="col-md-6" id="singleCategoryBox" @if ($mode !== 'single') style="display:none" @endif>
                        <label class="form-label" for="single_category_id">Kategori yang ditampilkan</label>
                        <select name="single_category_id" id="single_category_id" class="form-select">
                            <option value="">Pilih kategori</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" @selected((int) old('single_category_id', $site->single_category_id) === $cat->id)>
                                    {{ $cat->category_name }} ({{ $cat->courses_count }} course)
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">Semua course di kategori ini tampil. Course dari kategori lain tidak tampil dan tidak bisa dibeli selama mode Single kategori aktif. Datanya tidak dihapus: kembali ke Multi, semuanya tampil lagi.</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Brand colour --}}
        <div class="card">
            <div class="card-body p-4">
                <h5 class="mb-1">Warna brand</h5>
                <p class="text-muted mb-4">Dipakai untuk tombol, link, dan sorotan di website publik dan dashboard siswa. Warna teks di atasnya dipilih otomatis supaya tetap mudah dibaca.</p>
                <div class="row g-3 align-items-center">
                    <div class="col-md-4">
                        <label class="form-label" for="brand_color_text">Warna (hex)</label>
                        <div class="input-group">
                            <input type="color" id="brand_color_picker" class="form-control form-control-color" value="{{ $palette['primary'] }}" aria-label="Pilih warna">
                            <input type="text" name="brand_color" id="brand_color_text" class="form-control" value="{{ $brand }}" maxlength="7" pattern="#[0-9a-fA-F]{6}">
                        </div>
                    </div>
                    <div class="col-md-8">
                        <span class="form-label d-block">Contoh (setelah disimpan)</span>
                        <div class="d-flex flex-wrap gap-3 align-items-center">
                            <span class="px-4 py-2 rounded-3 fw-bold" style="background: {{ $palette['primary'] }}; color: {{ $palette['on'] }}; border-bottom: 4px solid {{ $palette['dark'] }}">TOMBOL</span>
                            <span class="px-3 py-2 rounded-3 fw-bold" style="background: {{ $palette['soft'] }}; color: {{ $palette['ink'] }}">Label</span>
                            <span class="fw-bold" style="color: {{ $palette['ink'] }}">Link teks</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Contact & identity --}}
        <div class="card">
            <div class="card-body p-4">
                <h5 class="mb-4">Kontak dan identitas</h5>
                <div class="row g-3">
                    <div class="form-group col-md-6">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone', $site->phone) }}">
                    </div>
                    <div class="form-group col-md-6">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email', $site->email) }}">
                    </div>
                    <div class="form-group col-md-6">
                        <label class="form-label">Address</label>
                        <input type="text" name="address" class="form-control" value="{{ old('address', $site->address) }}">
                    </div>
                    <div class="form-group col-md-6">
                        <label class="form-label">Facebook</label>
                        <input type="text" name="facebook" class="form-control" value="{{ old('facebook', $site->facebook) }}" placeholder="https://facebook.com/...">
                    </div>
                    <div class="form-group col-md-6">
                        <label class="form-label">Twitter</label>
                        <input type="text" name="twitter" class="form-control" value="{{ old('twitter', $site->twitter) }}" placeholder="https://x.com/...">
                    </div>
                    <div class="form-group col-md-6">
                        <label class="form-label">Copyright</label>
                        <input type="text" name="copyright" class="form-control" value="{{ old('copyright', $site->copyright) }}">
                    </div>
                    <div class="form-group col-md-6">
                        <label class="form-label">Site Logo </label>
                        <input type="file" class="form-control" name="logo" id="image" accept="image/png,image/jpeg,image/webp">
                    </div>
                    <div class="col-md-6">
                        <img id="showImage" src="{{ asset($site->logo ?: 'upload/no_image.jpg') }}" alt="Logo" class="rounded p-1 bg-light" height="48">
                    </div>
                </div>
            </div>
        </div>

        <div class="d-md-flex d-grid align-items-center gap-3 mb-4">
            <button type="submit" class="btn btn-primary px-4">Save Changes</button>
        </div>
    </form>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        $('#image').change(function(e) {
            var reader = new FileReader();
            reader.onload = function(e) {
                $('#showImage').attr('src', e.target.result);
            }
            reader.readAsDataURL(e.target.files['0']);
        });

        $('input[name="course_mode"]').on('change', function () {
            $('#singleCategoryBox').toggle(this.value === 'single');
        });

        $('#brand_color_picker').on('input', function () {
            $('#brand_color_text').val(this.value.toUpperCase());
        });
        $('#brand_color_text').on('input', function () {
            if (/^#[0-9a-fA-F]{6}$/.test(this.value)) {
                $('#brand_color_picker').val(this.value);
            }
        });
    });
</script>

@endsection
