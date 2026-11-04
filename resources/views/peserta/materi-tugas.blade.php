@extends('layouts.peserta.template')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <h3 class="fw-bold py-3 mb-2 text-primary">
        <i class="bi bi-journal-bookmark me-2"></i>Materi & Tugas
    </h3>
    <p class="text-muted mb-4">Semua materi, tugas, dan projek dari kursus yang Anda ikuti.</p>

    @if($courses->isNotEmpty())
    <div class="card border-0 shadow-sm rounded-3 mb-4 overflow-hidden">
        <div class="card-header p-0 border-bottom course-tabs-header animated fadeInDown">
            <ul class="nav nav-tabs nav-fill flex-nowrap overflow-auto scrollbar-hidden px-3 pt-2" role="tablist">
                @foreach ($courses as $index => $course)
                <li class="nav-item flex-grow-0 flex-shrink-0 mx-1" role="presentation">
                    <button class="nav-link custom-tab-link {{ $index === 0 ? 'active' : '' }}" 
                            data-bs-toggle="tab" 
                            data-bs-target="#course-pane-{{ $course->id }}" 
                            type="button" role="tab">
                        <i class="bi bi-book-fill"></i>
                        <span>{{ $course->nama_kelas }}</span>
                    </button>
                </li>
                @endforeach
            </ul>
        </div>
        <div class="card-body p-4">
            <div class="tab-content" id="mainCourseContent">
                @foreach ($courses as $index => $course)
                <div class="tab-pane fade {{ $index === 0 ? 'show active' : '' }}" id="course-pane-{{ $course->id }}" role="tabpanel">
                    
                    {{-- Sub Tabs --}}
                    <div class="mb-4">
                        <ul class="nav nav-pills nav-fill flex-nowrap overflow-auto scrollbar-hidden nav-inline-tabs" id="subTabs-{{ $course->id }}" role="tablist">
                            <li class="nav-item flex-grow-0 flex-shrink-0 mx-1 mb-1">
                                <button class="nav-link custom-tab-link {{ $tab === 'overview' || !$tab ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#course-tab-{{ $course->id }}-overview">
                                    <i class="bi bi-info-circle-fill"></i>
                                    <span>Overview</span>
                                </button>
                            </li>
                            <li class="nav-item flex-grow-0 flex-shrink-0 mx-1 mb-1">
                                <button class="nav-link custom-tab-link {{ $tab === 'meetings' ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#course-tab-{{ $course->id }}-meetings">
                                    <i class="bi bi-calendar-event-fill"></i>
                                    <span>Materi & Video</span>
                                </button>
                            </li>
                            <li class="nav-item flex-grow-0 flex-shrink-0 mx-1 mb-1">
                                <button class="nav-link custom-tab-link {{ $tab === 'assignments' ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#course-tab-{{ $course->id }}-assignments">
                                    <i class="bi bi-file-earmark-ruled-fill"></i>
                                    <span>Tugas</span>
                                </button>
                            </li>
                            <li class="nav-item flex-grow-0 flex-shrink-0 mx-1 mb-1">
                                <button class="nav-link custom-tab-link {{ $tab === 'projects' ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#course-tab-{{ $course->id }}-projects">
                                    <i class="bi bi-folder-fill"></i>
                                    <span>Project</span>
                                </button>
                            </li>
                        </ul>
                    </div>

                    {{-- Sub Content --}}
                    <div class="tab-content" id="courseMT-{{ $course->id }}">
                        <div class="tab-pane fade {{ $tab === 'overview' || !$tab ? 'show active' : '' }}" id="course-tab-{{ $course->id }}-overview" role="tabpanel">
                            @include('peserta.kursus.partials.overview-content', ['showNavTabs' => false])
                        </div>

                        <div class="tab-pane fade {{ $tab === 'meetings' ? 'show active' : '' }}" id="course-tab-{{ $course->id }}-meetings" role="tabpanel">
                            <h6 class="mb-3"><i class="bi bi-calendar-event me-2"></i>Materi & Video</h6>
                            @include('peserta.kursus.partials.content-meetings')
                        </div>

                        <div class="tab-pane fade {{ $tab === 'assignments' ? 'show active' : '' }}" id="course-tab-{{ $course->id }}-assignments" role="tabpanel">
                            <h6 class="mb-3"><i class="bi bi-file-earmark-ruled me-2"></i>Tugas</h6>
                            @include('peserta.kursus.partials.content-assignments')
                        </div>

                        <div class="tab-pane fade {{ $tab === 'projects' ? 'show active' : '' }}" id="course-tab-{{ $course->id }}-projects" role="tabpanel">
                            <h6 class="mb-3"><i class="bi bi-folder me-2"></i>Projek</h6>
                            @include('peserta.kursus.partials.content-projects')
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @else
    <div class="alert alert-info text-center py-5 rounded-3">
        <i class="bi bi-info-circle fs-1 mb-3 d-block"></i>
        <h4>Belum ada kursus aktif.</h4>
        <p class="mb-0">Silakan gabung kursus terlebih dahulu di halaman Daftar Kursus.</p>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const hash = window.location.hash;
        if (hash) {
            const target = document.querySelector(hash);
            if (target) {
                const current = target.closest('.tab-content')?.querySelector('.tab-pane.active');
                if (current && current !== target) {
                    current.classList.remove('show', 'active');
                    target.classList.add('show', 'active');
                }
                document.querySelectorAll('[data-bs-target="' + hash + '"]').forEach(l => {
                    l.closest('.nav')?.querySelectorAll('.nav-link').forEach(x => x.classList.remove('active'));
                    l.classList.add('active');
                });
            }
        }
    });
</script>
@endpush

@push('css')
<style>
.course-tabs-header {
    background: #f8f9fa;
}
.nav-tabs .custom-tab-link {
    border: none;
    border-bottom: 3px solid transparent;
    background: none !important;
    color: #6c757d;
    padding: 1rem 1.5rem;
    border-radius: 0;
}
.nav-tabs .custom-tab-link.active {
    color: #0d6efd !important;
    border-bottom: 3px solid #0d6efd;
    background: none !important;
    box-shadow: none !important;
}
.custom-tab-link {
    color: #495057;
    border-radius: 0.5rem;
    padding: 0.75rem 1.25rem;
    transition: all 0.2s ease-in-out;
    white-space: nowrap;
    font-weight: 500;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: row;
}
.custom-tab-link i { font-size: 1.1em; margin-right: 0.5rem; }
.custom-tab-link:hover {
    color: #0d6efd;
    background-color: #e9f2ff;
    transform: translateY(-2px);
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
}
.custom-tab-link.active {
    background-color: #0d6efd !important;
    color: white !important;
    font-weight: 600;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
}
.scrollbar-hidden::-webkit-scrollbar { display: none; }
.scrollbar-hidden { -ms-overflow-style: none; scrollbar-width: none; }
.animated { animation-duration: 0.8s; animation-fill-mode: both; }
@keyframes fadeInDown {
    from { opacity: 0; transform: translate3d(0, -20px, 0); }
    to { opacity: 1; transform: translate3d(0, 0, 0); }
}
.fadeInDown { animation-name: fadeInDown; }
@media (max-width: 767.98px) {
    .nav-fill .nav-item { flex: 0 0 auto; width: auto; }
    .custom-tab-link {
        padding: 0.75rem 0.6rem;
        font-size: 0.8rem;
        flex-direction: column;
        gap: 0.25rem;
        min-width: 75px;
    }
    .custom-tab-link i { margin-right: 0; }
}
</style>
@endpush
