<!doctype html>
    <html lang="en">

    <head>
        <!-- Required meta tags -->
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <!--favicon-->
        <link rel="icon" href="{{ asset('backend/assets/images/favicon-32x32.png') }}" type="image/png" />

        <meta name="csrf-token" content="{{ csrf_token() }}">
        <script>
            // Apply the saved panel theme before paint (toggle saved by backend/assets/js/app.js).
            try { if (localStorage.getItem('panel-theme') === 'dark') document.documentElement.className = 'dark-theme'; } catch (e) {}
        </script>

        @vite(['resources/js/app.js'])

        <!--plugins-->
        <link href="{{ asset('backend/assets/plugins/vectormap/jquery-jvectormap-2.0.2.css') }}" rel="stylesheet" />
        <link href="{{ asset('backend/assets/plugins/simplebar/css/simplebar.css') }}" rel="stylesheet" />
        <link href="{{ asset('backend/assets/plugins/perfect-scrollbar/css/perfect-scrollbar.css') }}" rel="stylesheet" />
        <link href="{{ asset('backend/assets/plugins/metismenu/css/metisMenu.min.css') }}" rel="stylesheet" />
        <!-- loader-->
        <link href="{{ asset('backend/assets/css/pace.min.css') }}" rel="stylesheet" />
        <script src="{{ asset('backend/assets/js/pace.min.js') }}"></script>
        {{-- jQuery once, before page content: pages' inline scripts use $ (they used to load their own copy, which other plugins then lost). --}}
        <script src="{{ asset('backend/assets/js/jquery.min.js') }}"></script>
        <!-- Bootstrap CSS -->
        <link href="{{ asset('backend/assets/css/bootstrap.min.css') }}" rel="stylesheet">
        <link href="{{ asset('backend/assets/css/bootstrap-extended.css') }}" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
        <link href="{{ asset('backend/assets/css/app.css') }}" rel="stylesheet">
        <link href="{{ asset('backend/assets/css/icons.css') }}" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
        <!-- Theme Style CSS -->
        <link rel="stylesheet" href="{{ asset('backend/assets/css/dark-theme.css') }}" />
        <link rel="stylesheet" href="{{ asset('backend/assets/css/semi-dark.css') }}" />
        <link rel="stylesheet" href="{{ asset('backend/assets/css/header-colors.css"') }}" />

        <!-- Data Table -->
        <link href="{{ asset('backend/assets/plugins/datatable/css/dataTables.bootstrap5.min.css') }}" rel="stylesheet" />
        <!-- End Data Table -->

        <link rel="stylesheet" type="text/css" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/2.1.4/toastr.css">

        <title>Instructor Dashboard</title>
    </head>

    <body>
        <!--wrapper-->
        <div class="wrapper">
            <!--sidebar wrapper -->
            @include('instructor.body.sidebar')
            <!--end sidebar wrapper -->
            <!--start header -->
            @include('instructor.body.header')
            <!--end header -->
            <!--start page wrapper -->
            <div class="page-wrapper">
                @yield('instructor')
            </div>
            <!--end page wrapper -->
            <!--start overlay-->
            <div class="overlay toggle-icon"></div>
            <!--end overlay-->
            <!--Start Back To Top Button-->
            <a href="javaScript:;" class="back-to-top"><i class='bx bxs-up-arrow-alt'></i></a>
            <!--End Back To Top Button-->
            @include('instructor.body.footer')
        </div>
        <!--end wrapper-->


        <!--end switcher-->
        <!-- Bootstrap JS -->
        <script src="{{ asset('backend/assets/js/bootstrap.bundle.min.js') }}"></script>
        <!--plugins-->
        <script src="{{ asset('backend/assets/plugins/simplebar/js/simplebar.min.js') }}"></script>
        <script src="{{ asset('backend/assets/plugins/metismenu/js/metisMenu.min.js') }}"></script>
        <script src="{{ asset('backend/assets/plugins/perfect-scrollbar/js/perfect-scrollbar.js') }}"></script>
        <script src="{{ asset('backend/assets/plugins/vectormap/jquery-jvectormap-2.0.2.min.js') }}"></script>
        <script src="{{ asset('backend/assets/plugins/vectormap/jquery-jvectormap-world-mill-en.js') }}"></script>
        <script src="{{ asset('backend/assets/plugins/chartjs/js/chart.js') }}"></script>
        <script src="{{ asset('backend/assets/js/index.js') }}"></script>
        <!--app JS-->

        <script>
            new PerfectScrollbar('.chat-list');
            new PerfectScrollbar('.chat-content');
	    </script>

        <script src="{{ asset('backend/assets/js/app.js') }}"></script>
        <script src="{{ asset('backend/assets/js/validate.min.js') }}"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@10"></script>
        <script src="{{ asset('backend/assets/js/code.js') }}"></script>

        <script>
            new PerfectScrollbar(".app-container")
        </script>

        <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/2.1.4/toastr.min.js"></script>

        <script>
            @if(Session::has('message'))
            var type = "{{ Session::get('alert-type','info') }}"
            switch (type) {
                case 'info':
                    toastr.info(" {{ Session::get('message') }} ");
                    break;

                case 'success':
                    toastr.success(" {{ Session::get('message') }} ");
                    break;

                case 'warning':
                    toastr.warning(" {{ Session::get('message') }} ");
                    break;

                case 'error':
                    toastr.error(" {{ Session::get('message') }} ");
                    break;
            }
            @endif

        </script>

        <script src="{{ asset('backend/assets/plugins/datatable/js/jquery.dataTables.min.js') }}"></script>
        <script src="{{ asset('backend/assets/plugins/datatable/js/dataTables.bootstrap5.min.js') }}"></script>
        <script>
            $(document).ready(function() {
                $('#example').DataTable();
            });

        </script>

        <script src="https://cdn.tiny.cloud/1/a8fb9z4oshzj8bqmngh4fdu71rrxjv3hwtudu5pg4m4wtbl4/tinymce/7/tinymce.min.js" referrerpolicy="origin"></script>
        <script>
            tinymce.init({
                selector: 'textarea#myeditorinstance', // Replace this CSS selector to match the placeholder element for TinyMCE
                plugins: 'powerpaste advcode table lists checklist',
                toolbar: 'undo redo | blocks| bold italic | bullist numlist checklist | code | table'
            });
        </script>

    </body>

    </html>
