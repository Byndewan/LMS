@extends('instructor.instructor_dashboard')

@section('instructor')


<div class="page-content">
    <div class="row">
        <div class="col-12">
            <div class="card radius-10">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <img src="{{ asset($course->course_image) }}" class="rounded-circle p-1 border" width="90" height="90" alt="...">
                        <div class="flex-grow-1 ms-3">
                            <h5 class="mt-0">{{ $course->course_name }}</h5>
                            <p class="mb-0">{{ $course->course_title }}</p>
                        </div>
                        <a href="{{ route('edit.course', $course->id) }}" class="btn btn-outline-secondary me-2">Aturan belajar (urutan, nilai lulus)</a>
                        <a href="{{ route('all.quiz', $course->id) }}" class="btn btn-outline-secondary me-2">Quiz</a>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#exampleModal">Add Section</button>
                    </div>
                </div>
            </div>

            <div class="alert alert-info">
                Jalur belajar: setiap <strong>section</strong> tampil sebagai <strong>unit</strong> dan setiap <strong>lecture</strong> sebagai pelajaran,
                sesuai urutan di halaman ini (pakai tombol &uarr; &darr;). Quiz unit diatur di halaman Quiz.
                @if ($course->sequential)
                    Course ini <strong>wajib berurutan</strong> (nilai lulus quiz unit {{ $course->pass_mark ?: 75 }}).
                @else
                    Course ini memakai <strong>urutan bebas</strong>.
                @endif
            </div>

            {{-- add section and lecture --}}
            @foreach($section as $key => $item)
            <div class="container">
                <div class="main-body">
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="card">
                                <div class="card-body p-4 d-flex justify-content-between flex-wrap gap-2">
                                    <div>
                                        <small class="text-muted text-uppercase fw-bold">Unit {{ $loop->iteration }}@if ($item->level) &middot; {{ $item->level }}@endif</small>
                                        <h6 class="mb-0">{{ $item->section_title }}</h6>
                                    </div>
                                    <div class="d-flex juxtify-content-between align-items-center flex-wrap gap-1">
                                    <form action="{{ route('move.section', ['id' => $item->id, 'direction' => 'up']) }}" method="POST">@csrf<button type="submit" class="btn btn-outline-secondary btn-sm" title="Naikkan unit" @disabled($loop->first)>&uarr;</button></form>
                                    <form action="{{ route('move.section', ['id' => $item->id, 'direction' => 'down']) }}" method="POST">@csrf<button type="submit" class="btn btn-outline-secondary btn-sm" title="Turunkan unit" @disabled($loop->last)>&darr;</button></form>
                                    <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#unitSettings{{ $item->id }}">Ubah unit</button>
                                    <form action="{{ route('delete.section', ['id' => $item->id]) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-danger px-2 ms-auto">Delete Section</button> &nbsp;
                                    </form>
                                        <a class="btn btn-primary" onclick="addLectureDiv({{ $course->id }}, {{ $item->id }}, 'lectureContainer{{ $key }}' )" id="addLectureBtn($key)">Add Lecture</a>
                                    </div>
                                </div>

                                <div class="collapse px-4 pb-3" id="unitSettings{{ $item->id }}">
                                    <form action="{{ route('update.section', $item->id) }}" method="POST" class="row g-2 align-items-end">
                                        @csrf
                                        <div class="col-md-6">
                                            <label class="form-label">Judul unit</label>
                                            <input type="text" name="section_title" class="form-control" value="{{ $item->section_title }}" required maxlength="255">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Label level (opsional)</label>
                                            <input type="text" name="level" class="form-control" value="{{ $item->level }}" maxlength="50" placeholder="mis. Pemula">
                                        </div>
                                        <div class="col-md-2"><button type="submit" class="btn btn-primary w-100">Simpan</button></div>
                                    </form>
                                </div>

                                <div class="courseHide" id="lectureContainer{{ $key }}">
                                    <div class="container">
                                    @foreach($item->lectures as $lecture)
                                        <div class="lectureDiv mb-3 d-flex align-items-center justify-content-between">
                                            <div>
                                                <strong>{{ $loop->iteration }}. {{ $lecture->lecture_title }}</strong>
                                                @if ($lecture->duration_seconds)
                                                    <small class="text-muted ms-2">{{ intdiv($lecture->duration_seconds, 60) }}:{{ str_pad($lecture->duration_seconds % 60, 2, '0', STR_PAD_LEFT) }}</small>
                                                @endif
                                            </div>

                                            <div class="btn-group align-items-center">
                                                <form action="{{ route('move.lecture', ['id' => $lecture->id, 'direction' => 'up']) }}" method="POST">@csrf<button type="submit" class="btn btn-sm btn-outline-secondary" title="Naikkan" @disabled($loop->first)>&uarr;</button></form> &nbsp;
                                                <form action="{{ route('move.lecture', ['id' => $lecture->id, 'direction' => 'down']) }}" method="POST">@csrf<button type="submit" class="btn btn-sm btn-outline-secondary" title="Turunkan" @disabled($loop->last)>&darr;</button></form> &nbsp;
                                                <a href="{{ route('edit.lecture',['id' => $lecture->id]) }}" class="btn btn-sm btn-primary">Edit</a> &nbsp;
                                                <a href="{{ route('delete.lecture',['id' => $lecture->id]) }}" class="btn btn-sm btn-danger" id="delete">Delete</a>
                                            </div>
                                        </div>
                                    @endforeach

                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach

        </div>
    </div>
</div>

<div class="modal fade" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Add Section</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="{{ route('add.course.section') }}" method="POST">
                    @csrf

                    <input type="hidden" name="id" value="{{ $course->id }}">

                    <div class="form-group mb-3">
                        <label class="form-label">Course Section</label>
                        <input type="text" name="section_title" class="form-control">
                    </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary">Save changes</button>
            </div>
            </form>
        </div>
    </div>
</div>

<script>
    function addLectureDiv(courseId, sectionId, containerId) {
        const lectureContainer = document.getElementById(containerId);

        const newLectureDiv = document.createElement('div');
        newLectureDiv.classList.add('lectureDiv', 'mb-3');

        newLectureDiv.innerHTML = `
            <div class="container">
                <h6>Lecture Title</h6>
                <input type="text" class="form-control" placeholder="Enter Lecture Title">
                <textarea class="form-control mt-2" placeholder="Enter Lecture Content"></textarea>

                <h6 class="mt-3">Add Video Url</h6>
                <input type="text" name="url" class="form-control" placeholder="Add URL">
                <h6 class="mt-3">Add File Video</h6>
                <input type="file" name="video" accept="video/*" class="form-control" placeholder="Add Video">
                <h6 class="mt-3">Durasi video (menit:detik, opsional)</h6>
                <input type="text" name="duration" class="form-control" placeholder="mis. 12:30" pattern="\\d{1,3}(:[0-5]?\\d)?">
                <small class="text-muted">Siswa baru bisa menandai selesai setelah menonton sekitar 80% durasi.</small>

                <button class="btn btn-primary mt-3" onclick="saveLecture('${courseId}',${sectionId},'${containerId}')">Save Lecture</button>
                <button class="btn btn-secondary mt-3" onclick="hideLectureContainer('${containerId}')">Cancel</button>
            </div>`;

        lectureContainer.appendChild(newLectureDiv);
    }

    function hideLectureContainer(containerId) {
        const lectureContainer = document.getElementById(containerId);
        lectureContainer.style.display = 'none';
        location.reload();
    }

</script>

<script>
    function saveLecture(courseId, sectionId, containerId) {
    const lectureContainer = document.getElementById(containerId);
    const lectureTitle = lectureContainer.querySelector('input[type="text"]').value;
    const lectureContent = lectureContainer.querySelector('textarea').value;
    const lectureUrl = lectureContainer.querySelector('input[name="url"]').value;
    const lectureVideo = lectureContainer.querySelector('input[name="video"]').files[0];

    const formData = new FormData();
    formData.append('course_id', courseId);
    formData.append('section_id', sectionId);
    formData.append('lecture_title', lectureTitle);
    formData.append('lecture_url', lectureUrl);
    formData.append('lecture_video', lectureVideo);
    formData.append('content', lectureContent);
    formData.append('duration', lectureContainer.querySelector('input[name="duration"]').value);

    fetch('/save-lecture', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: formData,
    })
    .then(response => response.json())
    .then(data => {
        console.log(data);

        lectureContainer.style.display = 'none';
        location.reload();

        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            icon: 'success',
            showConfirmButton: false,
            timer: 6000
        });

        if (!data.error) {
            Toast.fire({
                icon: 'success',
                title: data.success,
            });
        } else {
            Toast.fire({
                icon: 'error',
                title: data.error,
            });
        }
    })
    .catch(error => {
        console.log(error);
    });
}

</script>

@endsection
