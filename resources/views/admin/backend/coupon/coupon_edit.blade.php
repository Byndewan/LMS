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
                    <li class="breadcrumb-item active" aria-current="page">Edit Coupon</li>
                </ol>
            </nav>
        </div>
    </div>
    <!--end breadcrumb-->

    <div class="card">
        <div class="card-body p-4">
            <h5 class="mb-4">Edit Coupon</h5>
            <form id="myForm" action="{{ route('admin.update.coupon') }}" method="POST" class="row g-3" enctype="multipart/form-data">
                @include('partials.form-errors')
            @csrf

            <input type="hidden" name="id" value="{{ $coupon->id }}">

                <div class="form-group col-md-6">
                    <label class="form-label">Coupon Name</label>
                    <input type="text" name="coupon_name" class="form-control" value="{{ $coupon->coupon_name }}">
                </div>
                <div class="form-group col-md-6">
                    <label class="form-label">Coupon Discount</label>
                    <input type="text" name="coupon_discount" class="form-control" value="{{ $coupon->coupon_discount }}">
                </div>
                <div class="form-group col-md-6">
                    <label class="form-label">Coupon Validity Date</label>
                    <input type="date" name="coupon_validity" class="form-control" min="{{ Carbon\Carbon::now()->format('Y-m-d') }}" value="{{ $coupon->coupon_validity }}">
                </div>
                <div class="mt-4">
                <h5 class="mb-4">Add Coupon Announcement (Optional)</h5>
                    <div class="form-group col-md-6">
                        <label class="form-label">Coupon Title Announcement</label>
                        <input type="text" name="coupon_title" class="form-control" value="{{ $coupon->coupon_title }}">
                    </div>
                    <div class="form-group col-md-12">
                        <label class="form-label">Coupon Description Announcement</label>
                        <textarea name="coupon_announcement" rows="5" class="form-control">{{ $coupon->coupon_announcement }}</textarea>
                    </div>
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

<script type="text/javascript">
    $(document).ready(function() {
        $('#image').change(function(e) {
            var reader = new FileReader();
            reader.onload = function(e) {
                $('#showImage').attr('src', e.target.result);
            }
            reader.readAsDataURL(e.target.files['0']);
        });
    });

</script>

@endsection
