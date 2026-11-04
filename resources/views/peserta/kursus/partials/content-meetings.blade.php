@if($course->lessons && $course->lessons->count() > 0)
    <div class="list-group list-group-flush">
        @foreach ($course->lessons as $lesson)
            <div class="list-group-item d-flex flex-column flex-md-row justify-content-between align-items-md-center py-3 px-0 border-bottom">
                <div class="mb-2 mb-md-0 d-flex align-items-center">
                    <span class="badge bg-primary text-white rounded-pill me-3 py-2 px-3 fw-bold flex-shrink-0">Pertemuan {{ $lesson->meeting->pertemuan ?? 'N/A' }}</span>
                    <h6 class="mb-0 text-dark fw-semibold flex-grow-1">{{ $lesson->meeting->judul ?? $lesson->judul }}</h6>
                </div>
                <div class="text-end">
                    <a href="{{ route('courses.showLesson', [$course->id, $lesson->id]) }}" class="btn btn-info btn-sm text-white rounded-pill px-3 py-2">
                        <i class="bi bi-eye me-2"></i>Lihat Materi
                    </a>
                </div>
            </div>
        @endforeach
    </div>
@else
    <div class="alert alert-info text-center py-4 rounded-3">
        <i class="bi bi-info-circle-fill fs-3 mb-2"></i>
        <h4>Belum ada materi tersedia untuk kursus ini.</h4>
        <p class="mb-0">Mohon cek kembali nanti atau hubungi pengajar Anda.</p>
    </div>
@endif