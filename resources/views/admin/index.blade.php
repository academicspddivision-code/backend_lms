@extends('layouts.admin.template')

@section('content')
<div class="container-fluid">
    <h2 class="mb-4">Daftar Pengguna</h2>

    <a href="{{ route('users.create') }}" class="btn btn-primary mb-3">
        <i class="fas fa-plus"></i> Tambah Pengguna
    </a>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- ============================================ -->
    <!-- FILTER SECTION - FORM PENCARIAN              -->
    <!-- ============================================ -->
    <div class="card mb-4">
        <div class="card-header bg-light">
            <h5 class="mb-0"><i class="fas fa-filter"></i> Filter Pengguna</h5>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('users.index') }}" class="row g-3">
                <!-- Search / Cari Nama atau Email -->
                <div class="col-md-4">
                    <label for="search" class="form-label fw-bold">Cari Nama / Email</label>
                    <input type="text"
                           name="search"
                           id="search"
                           class="form-control"
                           placeholder="Ketik nama atau email..."
                           value="{{ request('search') }}">
                </div>

                <!-- Filter Role -->
                <div class="col-md-3">
                    <label for="role" class="form-label fw-bold">Peran</label>
                    <select name="role" id="role" class="form-select">
                        <option value="">Semua Peran</option>
                        @foreach($roles as $r)
                            <option value="{{ $r->id }}" {{ request('role') == $r->id ? 'selected' : '' }}>
                                {{ $r->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Status -->
                <div class="col-md-2">
                    <label for="status" class="form-label fw-bold">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="AKTIF" {{ request('status') == 'AKTIF' ? 'selected' : '' }}>AKTIF</option>
                        <option value="NONAKTIF" {{ request('status') == 'NONAKTIF' ? 'selected' : '' }}>NONAKTIF</option>
                    </select>
                </div>

                <!-- Filter Verifikasi -->
                <div class="col-md-2">
                    <label for="verification" class="form-label fw-bold">Verifikasi</label>
                    <select name="verification" id="verification" class="form-select">
                        <option value="">Semua</option>
                        <option value="verified" {{ request('verification') == 'verified' ? 'selected' : '' }}>
                            Email Terverifikasi
                        </option>
                        <option value="unverified" {{ request('verification') == 'unverified' ? 'selected' : '' }}>
                            Belum Verifikasi
                        </option>
                    </select>
                </div>

                <!-- Tombol Filter & Reset -->
                <div class="col-md-1 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary w-100" title="Terapkan Filter">
                        <i class="fas fa-search"></i>
                    </button>
                    <a href="{{ route('users.index') }}" class="btn btn-secondary w-100" title="Reset Filter">
                        <i class="fas fa-undo"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================ -->
    <!-- TABLE - DAFTAR PENGGUNA                      -->
    <!-- ============================================ -->
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0">
                    <thead class="table-dark">
                        <tr>
                            <!-- # - ID -->
                            <th style="width: 50px; text-align: center;">
                                <a href="{{ route('users.index', array_merge(request()->query(), ['sort_by' => 'id', 'sort_direction' => (request('sort_by') == 'id' && request('sort_direction') == 'asc') ? 'desc' : 'asc'])) }}"
                                   class="text-white text-decoration-none d-flex align-items-center justify-content-center gap-1">
                                    #
                                    @if(request('sort_by') == 'id')
                                        <i class="fas fa-sort-{{ request('sort_direction') == 'asc' ? 'up' : 'down' }}"></i>
                                    @else
                                        <i class="fas fa-sort text-white-50"></i>
                                    @endif
                                </a>
                            </th>

                            <!-- NAMA - Sorting A-Z / Z-A -->
                            <th>
                                <a href="{{ route('users.index', array_merge(request()->query(), ['sort_by' => 'name', 'sort_direction' => (request('sort_by') == 'name' && request('sort_direction') == 'asc') ? 'desc' : 'asc'])) }}"
                                   class="text-white text-decoration-none d-flex align-items-center gap-1">
                                    NAMA
                                    @if(request('sort_by') == 'name')
                                        @if(request('sort_direction') == 'asc')
                                            <i class="fas fa-sort-alpha-up" title="A-Z"></i>
                                        @else
                                            <i class="fas fa-sort-alpha-down" title="Z-A"></i>
                                        @endif
                                    @else
                                        <i class="fas fa-sort text-white-50"></i>
                                    @endif
                                </a>
                            </th>

                            <!-- EMAIL -->
                            <th>
                                <a href="{{ route('users.index', array_merge(request()->query(), ['sort_by' => 'email', 'sort_direction' => (request('sort_by') == 'email' && request('sort_direction') == 'asc') ? 'desc' : 'asc'])) }}"
                                   class="text-white text-decoration-none d-flex align-items-center gap-1">
                                    EMAIL
                                    @if(request('sort_by') == 'email')
                                        <i class="fas fa-sort-{{ request('sort_direction') == 'asc' ? 'up' : 'down' }}"></i>
                                    @else
                                        <i class="fas fa-sort text-white-50"></i>
                                    @endif
                                </a>
                            </th>

                            <!-- PERAN -->
                            <th>
                                <a href="{{ route('users.index', array_merge(request()->query(), ['sort_by' => 'role_id', 'sort_direction' => (request('sort_by') == 'role_id' && request('sort_direction') == 'asc') ? 'desc' : 'asc'])) }}"
                                   class="text-white text-decoration-none d-flex align-items-center gap-1">
                                    PERAN
                                    @if(request('sort_by') == 'role_id')
                                        <i class="fas fa-sort-{{ request('sort_direction') == 'asc' ? 'up' : 'down' }}"></i>
                                    @else
                                        <i class="fas fa-sort text-white-50"></i>
                                    @endif
                                </a>
                            </th>

                            <!-- STATUS -->
                            <th>
                                <a href="{{ route('users.index', array_merge(request()->query(), ['sort_by' => 'status', 'sort_direction' => (request('sort_by') == 'status' && request('sort_direction') == 'asc') ? 'desc' : 'asc'])) }}"
                                   class="text-white text-decoration-none d-flex align-items-center gap-1">
                                    STATUS
                                    @if(request('sort_by') == 'status')
                                        <i class="fas fa-sort-{{ request('sort_direction') == 'asc' ? 'up' : 'down' }}"></i>
                                    @else
                                        <i class="fas fa-sort text-white-50"></i>
                                    @endif
                                </a>
                            </th>

                            <!-- VERIFIKASI -->
                            <th style="text-align: center;">VERIFIKASI</th>

                            <!-- AKSI -->
                            <th style="width: 150px; text-align: center;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $index => $user)
                            <tr>
                                <!-- # -->
                                <td style="text-align: center;">
                                    {{ ($users->currentPage() - 1) * $users->perPage() + $loop->iteration }}
                                </td>

                                <!-- NAMA + Avatar / Inisial -->
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        @if(!empty($user->profile_photo_path))
                                            <img src="{{ asset('storage/' . $user->profile_photo_path) }}"
                                                 alt="{{ $user->name }}"
                                                 class="avatar-img">
                                        @else
                                            <div class="avatar-initial"
                                                 style="background-color: {{ $colors[$user->id % count($colors)] ?? '#6B7280' }}">
                                                {{ strtoupper(substr($user->name, 0, 1)) }}
                                            </div>
                                        @endif
                                        <span class="fw-bold">{{ $user->name }}</span>
                                    </div>
                                </td>

                                <!-- EMAIL -->
                                <td>{{ $user->email }}</td>

                                <!-- PERAN - Badge Warna -->
                                <td>
                                    @php
                                        $roleColors = [
                                            'PESERTA' => 'primary',
                                            'SEKOLAH' => 'success',
                                            'ADMIN' => 'danger',
                                            'GURU' => 'warning',
                                            'DOSEN' => 'info',
                                            'MENTOR' => 'secondary',
                                        ];
                                        $roleColor = $roleColors[$user->role->name] ?? 'secondary';
                                    @endphp
                                    <span class="badge bg-{{ $roleColor }}">
                                        {{ $user->role->name }}
                                    </span>
                                </td>

                                <!-- STATUS -->
                                <td>
                                    @if($user->status == 'AKTIF')
                                        <span class="badge bg-success">AKTIF</span>
                                    @else
                                        <span class="badge bg-danger">NONAKTIF</span>
                                    @endif
                                </td>

                                <!-- VERIFIKASI -->
                                <td style="text-align: center;">
                                    @if($user->email_verified_at)
                                        <span class="badge bg-info">VERIFIED</span>
                                    @else
                                        <span class="badge bg-warning">UNVERIFIED</span>
                                    @endif
                                </td>

                                <!-- AKSI -->
                                <td>
                                    <div class="d-flex gap-1 justify-content-center">
                                        <a href="{{ route('users.edit', $user->id) }}"
                                           class="btn btn-warning btn-sm"
                                           title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('users.destroy', $user->id) }}"
                                              method="POST"
                                              style="display:inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Yakin ingin menghapus pengguna ini?')"
                                                    title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox fa-2x d-block mb-2"></i>
                                    Tidak ada data yang ditemukan
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<!-- ============================================ -->
<!-- PAGINATION                                   -->
<!-- ============================================ -->
<div class="d-flex justify-content-between align-items-center mt-4">
    <div class="text-muted">
        <i class="fas fa-info-circle"></i>
        Menampilkan {{ $users->firstItem() ?? 0 }} - {{ $users->lastItem() ?? 0 }}
        dari {{ $users->total() }} data
    </div>
    <div>
        {{ $users->appends(request()->except('page'))->onEachSide(1)->links('pagination.custom') }}
    </div>
</div>

<!-- ============================================ -->
<!-- FONT AWESOME & CSS STYLE                     -->
<!-- ============================================ -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
    /* ========================================== */
    /* CARD STYLE                                */
    /* ========================================== */
    .card {
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    /* ========================================== */
    /* TABLE HEADER                              */
    /* ========================================== */
    .table thead th {
        background-color: #1E293B;
        color: white;
        font-weight: 600;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 12px 16px;
        vertical-align: middle;
    }

    .table thead th a {
        color: white !important;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .table thead th a:hover {
        color: #94A3B8 !important;
    }

    .table thead th a i {
        font-size: 12px;
    }

    /* ========================================== */
    /* AVATAR / FOTO PROFILE                     */
    /* ========================================== */
    .avatar-img {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #E2E8F0;
        transition: transform 0.2s, border-color 0.2s;
        flex-shrink: 0;
    }

    .avatar-img:hover {
        transform: scale(1.1);
        border-color: #3B82F6;
    }

    .avatar-initial {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        font-weight: 700;
        color: white;
        text-transform: uppercase;
        user-select: none;
        flex-shrink: 0;
        transition: transform 0.2s, box-shadow 0.2s;
    }

    .avatar-initial:hover {
        transform: scale(1.1);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    }

    /* ========================================== */
    /* BADGE STYLE                               */
    /* ========================================== */
    .badge {
        font-size: 0.75rem;
        padding: 5px 12px;
        border-radius: 50px;
        font-weight: 600;
    }

    /* ========================================== */
    /* TABLE HOVER EFFECT                        */
    /* ========================================== */
    .table-hover tbody tr:hover {
        background-color: #F8FAFC;
        transition: background-color 0.2s;
    }

    /* ========================================== */
    /* FILTER FORM STYLE                         */
    /* ========================================== */
    .form-label {
        font-weight: 600;
        font-size: 14px;
        color: #1E293B;
    }

    .form-control:focus,
    .form-select:focus {
        border-color: #3B82F6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    /* ========================================== */
    /* PAGINATION STYLE                          */
    /* ========================================== */
    .pagination .page-item.active .page-link {
        background-color: #1E293B;
        border-color: #1E293B;
        color: white;
    }

    .pagination .page-link {
        color: #1E293B;
    }

    .pagination .page-link:hover {
        background-color: #F1F5F9;
        color: #0F172A;
    }

    /* ========================================== */
    /* RESPONSIVE                                */
    /* ========================================== */
    @media (max-width: 768px) {
        .table thead th {
            font-size: 11px;
            padding: 8px 10px;
        }

        .table tbody td {
            font-size: 12px;
            padding: 8px 10px;
        }

        .avatar-img,
        .avatar-initial {
            width: 28px;
            height: 28px;
            font-size: 11px;
        }

        .badge {
            font-size: 0.65rem;
            padding: 3px 8px;
        }
    }
</style>
