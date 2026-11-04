@php
    $activeSubTab = $activeSubTab ?? 'overview';
    $coursePrefix = isset($course) ? $course->id : '';
@endphp

<ul class="nav nav-pills mb-4 nav-inline-tabs">
    <li class="nav-item">
        <a class="nav-link {{ $activeSubTab === 'overview' ? 'active' : '' }}" href="#course-tab-{{ $coursePrefix }}-overview" data-bs-toggle="pill">
            <i class="bi bi-info-circle-fill me-1"></i> Overview
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $activeSubTab === 'meetings' ? 'active' : '' }}" href="#course-tab-{{ $coursePrefix }}-meetings" data-bs-toggle="pill">
            <i class="bi bi-calendar-event-fill me-1"></i> Materi & Video
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $activeSubTab === 'assignments' ? 'active' : '' }}" href="#course-tab-{{ $coursePrefix }}-assignments" data-bs-toggle="pill">
            <i class="bi bi-file-earmark-ruled-fill me-1"></i> Tugas
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $activeSubTab === 'projects' ? 'active' : '' }}" href="#course-tab-{{ $coursePrefix }}-projects" data-bs-toggle="pill">
            <i class="bi bi-folder-fill me-1"></i> Projek
        </a>
    </li>
</ul>