@extends('admin.admin_dashboard')

@section('admin')


<div class="page-content">
    <!--breadcrumb-->
    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="ps-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item"><a href="javascript:;"><i class="bx bx-home-alt"></i></a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">Add Coupon Announcement</li>
                </ol>
            </nav>
        </div>
    </div>
    <!--end breadcrumb-->

    <div class="card">
        <div class="card-body p-4">
            <h5 class="mb-4">Add Coupon Announcement</h5>
            <form id="myForm" action="{{ route('admin.store.coupon.announcement') }}" method="POST" class="row g-3" enctype="multipart/form-data">
            @csrf
                <div class="form-group col-md-6">
                    <label class="form-label">Coupon</label>
                    <select name="coupon_id" class="form-select" required>
                        <option value="" disabled {{ old('coupon_id') ? '' : 'selected' }}>Select a valid coupon</option>
                        @foreach ($coupons as $item)
                            <option value="{{ $item->id }}" @selected(old('coupon_id') == $item->id)>
                                {{ $item->coupon_name }} ({{ $item->coupon_discount }}%, until {{ $item->coupon_validity }})
                            </option>
                        @endforeach
                    </select>
                    @error('coupon_id') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="form-group col-md-6">
                    <label class="form-label">Announcement Title</label>
                    <input type="text" name="coupon_title" class="form-control" value="{{ old('coupon_title') }}" required>
                    @error('coupon_title') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="form-group col-md-12">
                    <label class="form-label">Coupon Announcement</label>
                    <textarea name="coupon_announcement" rows="5" class="form-control" required>{{ old('coupon_announcement') }}</textarea>
                    @error('coupon_announcement') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-12">
                    <div class="d-md-flex d-grid align-items-center gap-3">
                        <button type="submit" class="btn btn-primary px-4">Save Changes</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

</div>

@endsection
