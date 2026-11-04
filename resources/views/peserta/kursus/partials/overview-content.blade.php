@php
    $showNavTabs = $showNavTabs ?? true;
@endphp

@if ($showNavTabs)
    @include('peserta.kursus.partials.nav-tabs', ['activeTab' => 'overview'])
@endif

<div class="row mb-4">
    <div class="col-md-6">
        <div class="card bg-light mb-3 border-0">
            <div class="card-body py-3">
                <h6 class="text-muted mb-3">Informasi Dasar</h6>
                <div class="d-flex mb-2">
                    <div class="text-primary" style="width: 120px;"><i class="fas fa-fingerprint mr-2"></i>Kode Unik</div>
                    <div>{{ $course->kode_unik ?? '-' }}</div>
                </div>
                <div class="d-flex mb-2">
                    <div class="text-primary" style="width: 120px;"><i class="fas fa-tag mr-2"></i>Kategori</div>
                    <div>{{ $course->kategori->nama_kategori ?? '-' }}</div>
                </div>
                <div class="d-flex mb-2">
                    <div class="text-primary" style="width: 120px;"><i class="fas fa-layer-group mr-2"></i>Jenjang</div>
                    <div>{{ $course->jenjang->nama_jenjang ?? '-' }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card bg-light mb-3 border-0">
            <div class="card-body py-3">
                <h6 class="text-muted mb-3">Detail Kursus</h6>
                <div class="d-flex mb-2">
                    <div class="text-primary" style="width: 120px;"><i class="fas fa-signal mr-2"></i>Level</div>
                    <div><span class="badge badge-info text-dark">{{ ucfirst($course->level) }}</span></div>
                </div>
                <div class="d-flex mb-2">
                    <div class="text-primary" style="width: 120px;"><i class="fas fa-calendar-alt mr-2"></i>Mulai</div>
                    <div>{{ \Carbon\Carbon::parse($course->waktu_mulai)->translatedFormat('d M Y') }}</div>
                </div>
                <div class="d-flex mb-2">
                    <div class="text-primary" style="width: 120px;"><i class="fas fa-calendar-check mr-2"></i>Berakhir</div>
                    <div>{{ \Carbon\Carbon::parse($course->waktu_akhir)->translatedFormat('d M Y') }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4 border-0 shadow-sm overflow-hidden">
    <div class="card-body p-4">
        <ul class="nav nav-tabs nav-fill mb-4" id="overviewTab-{{ $course->id }}" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="deskripsi-tab-{{ $course->id }}" data-bs-toggle="tab" data-bs-target="#deskripsi-{{ $course->id }}" type="button" role="tab" aria-controls="deskripsi-{{ $course->id }}" aria-selected="true">
                    <i class="bi bi-info-circle me-1"></i> Deskripsi Kursus
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="rpp-tab-{{ $course->id }}" data-bs-toggle="tab" data-bs-target="#rpp-{{ $course->id }}" type="button" role="tab" aria-controls="rpp-{{ $course->id }}" aria-selected="false">
                    <i class="bi bi-file-earmark-text me-1"></i> RPP (Rencana Pelaksanaan dan Pembelajaran)
                </button>
            </li>
        </ul>

        <div class="tab-content" id="overviewTabContent-{{ $course->id }}">
            <!-- Tab Deskripsi -->
            <div class="tab-pane fade show active" id="deskripsi-{{ $course->id }}" role="tabpanel" aria-labelledby="deskripsi-tab-{{ $course->id }}">
                <div class="p-3 bg-light rounded shadow-sm">
                    <div class="description-content">
                        {!! nl2br(e($course->deskripsi)) !!}
                    </div>
                </div>
            </div>

            <!-- Tab RPP -->
            <div class="tab-pane fade" id="rpp-{{ $course->id }}" role="tabpanel" aria-labelledby="rpp-tab-{{ $course->id }}">
                <div class="row">
                    @if($course->rpp_drive_link)
                        <div class="col-12">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white d-flex align-items-center">
                                    <h6 class="mb-0"><i class="bi bi-file-earmark-text text-primary me-2"></i>Dokumen RPP</h6>
                                </div>
                                <div class="card-body p-0">
                                    <div class="ratio ratio-16x9">
                                        <iframe 
                                            src="{{ convertToPreview($course->rpp_drive_link) }}" 
                                            allowfullscreen
                                            sandbox="allow-scripts allow-same-origin allow-forms">
                                        </iframe>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-file-excel text-muted" style="font-size: 3rem;"></i>
                            <p class="text-muted mt-3">Belum ada rencana pelaksanaan dan pembelajaran untuk kursus ini.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@if ($includeStyles ?? true)
<style>
    .nav-tabs .nav-link {
        border: none;
        color: #6c757d;
        font-weight: 500;
        padding: 1rem 1.5rem;
        transition: all 0.3s ease;
    }
    
    .nav-tabs .nav-link.active {
        color: #007bff !important;
        border-bottom: 3px solid #007bff !important;
        background-color: transparent;
    }
    
    .nav-tabs .nav-link:hover:not(.active) {
        background-color: rgba(0, 123, 255, 0.05);
        border-bottom: 3px solid rgba(0, 123, 255, 0.2);
    }

    .description-content {
        line-height: 1.6;
        font-size: 1.05rem;
    }

    @media (max-width: 576px) {
        .nav-tabs.nav-fill .nav-item {
            width: 100%;
        }
        .nav-tabs .nav-link {
            width: 100%;
            padding: 0.75rem 1rem;
        }
    }
</style>
@endif
