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
                </ol>
            </nav>
        </div>
    </div>
    <!--end breadcrumb-->

    <div class="card">
        <div class="card-body p-4">

        <div class="row">
            <div class="col-md-4">
                <form id="myForm" action="{{ route('search.by.date') }}" method="POST" class="row g-3" enctype="multipart/form-data">
                    @csrf
                    <div class="form-group col-md-12">
                        <label class="form-label">Search By Date</label>
                        <input type="date" name="date" class="form-control">
                    </div>
                    <div class="col-md-12">
                        <div class="d-md-flex d-grid align-items-center gap-3">
                            <button type="submit" class="btn btn-primary px-4">Save Changes</button>
                        </div>
                    </div>
                </form>
            </div>
            <div class="col-md-4">
                <form id="myForm" action="{{ route('search.by.month') }}" method="POST" class="row g-3" enctype="multipart/form-data">
                    @csrf
                    <div class="form-group col-md-12">
                        <label class="form-label">Search By Month</label>
                        <select name="month" class="form-select mb-3" aria-label="Default select example">
                            <option selected="">Open this select menu</option>
                            <option value="January">January</option>
                            <option value="February">February</option>
                            <option value="March">March</option>
                            <option value="April">April</option>
                            <option value="May">May</option>
                            <option value="June">June</option>
                            <option value="July">July</option>
                            <option value="August">August</option>
                            <option value="September">September</option>
                            <option value="October">October</option>
                            <option value="November">November</option>
                            <option value="December">December</option>
						</select>
                    </div>

                    <div class="form-group col-md-12">
                        <label class="form-label">Search By Year</label>
                        <select name="year_name" class="form-select mb-3" aria-label="Default select example">
                            <option selected="" disabled>Open this select menu</option>
                            @foreach ($years as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                            @endforeach
						</select>
                    </div>
                    <div class="col-md-12">
                        <div class="d-md-flex d-grid align-items-center gap-3">
                            <button type="submit" class="btn btn-primary px-4">Save Changes</button>
                        </div>
                    </div>
                </form>
            </div>
            <div class="col-md-4">
            <form id="myForm" action="{{ route('search.by.year') }}" method="POST" class="row g-3" enctype="multipart/form-data">
                    @csrf
                    <div class="form-group col-md-12">
                        <label class="form-label">Search By Year</label>
                        <select name="year" class="form-select mb-3" aria-label="Default select example">
                            <option selected="" disabled>Open this select menu</option>
                            @foreach ($years as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                            @endforeach
						</select>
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
    </div>

</div>

@endsection
