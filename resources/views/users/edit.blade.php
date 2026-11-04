@extends('layouts.admin.template')

@section('content')
    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">
                <div class="card shadow-sm border-0 rounded-3">
                    <div class="card-header bg-white py-3 border-bottom">
                        <div class="d-flex justify-content-between align-items-center">
                            <h4 class="fw-bold mb-0">
                                <i class="bi bi-person-gear text-primary me-2"></i>Edit Pengguna
                            </h4>
                            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-arrow-left me-1"></i> Kembali
                            </a>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <form action="{{ route('users.update', $user->id) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')

                            <!-- Informasi Dasar -->
                            <h6 class="text-primary fw-bold mb-3 border-bottom pb-2">Informasi Dasar</h6>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Nama Lengkap</label>
                                    <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control form-control-sm shadow-none" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Email</label>
                                    <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control form-control-sm shadow-none" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Role</label>
                                    <select name="role_id" id="role_id" class="form-select form-select-sm shadow-none">
                                        @foreach ($roles as $role)
                                            <option value="{{ $role->id }}" {{ $user->role_id == $role->id ? 'selected' : '' }}>
                                                {{ $role->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">No. Telepon</label>
                                    <input type="text" name="no_telepon" value="{{ old('no_telepon', $user->no_telepon) }}" class="form-control form-control-sm shadow-none">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Foto Profil</label>
                                    <input type="file" name="foto_diri" class="form-control form-control-sm shadow-none">
                                    @if($user->foto_diri)
                                        <div class="mt-2 small text-muted">
                                            <i class="bi bi-image me-1"></i> <a href="{{ asset('storage/' . $user->foto_diri) }}" target="_blank">Lihat foto saat ini</a>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Data Akademik/Pekerjaan -->
                            <h6 class="text-primary fw-bold mb-3 border-bottom pb-2">Data Akademik & Pekerjaan</h6>
                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Jenjang</label>
                                    <select name="jenjang_id" id="jenjang_id" class="form-select form-select-sm shadow-none">
                                        <option value="">Pilih Jenjang</option>
                                        @foreach ($jenjangs as $jenjang)
                                            <option value="{{ $jenjang->id }}" {{ $user->jenjang_id == $jenjang->id ? 'selected' : '' }}>
                                                {{ $jenjang->nama_jenjang }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Kelas</label>
                                    <select name="kelas_id" id="kelas_id" class="form-select form-select-sm shadow-none" {{ !$user->jenjang_id ? 'disabled' : '' }}>
                                        <option value="">Pilih Kelas</option>
                                        @if($user->jenjang_id)
                                            @foreach ($kelas->where('id_jenjang', $user->jenjang_id) as $k)
                                                <option value="{{ $k->id }}" {{ $user->kelas_id == $k->id ? 'selected' : '' }}>
                                                    {{ $k->nama }}
                                                </option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Jabatan</label>
                                    <input type="text" name="jabatan" value="{{ old('jabatan', $user->jabatan) }}" class="form-control form-control-sm shadow-none">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Instansi</label>
                                    <textarea name="instansi" class="form-control form-control-sm shadow-none" rows="2">{{ old('instansi', $user->instansi) }}</textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Alamat Tinggal</label>
                                    <textarea name="alamat_tempat_tinggal" class="form-control form-control-sm shadow-none" rows="2">{{ old('alamat_tempat_tinggal', $user->alamat_tempat_tinggal) }}</textarea>
                                </div>
                            </div>


                            <!-- Scratch Credential (Peserta Only) -->
                            <div id="scratch_credential_section" style="{{ $user->role_id == 3 ? '' : 'display: none;' }}">
                                <h6 class="text fw-bold mb-3 border-bottom pb-2">Akun Scratch</h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small">Username Scratch</label>
                                        <input type="text" name="scratch_username" value="{{ old('scratch_username', $user->scratchCredentials->scratch_username ?? '') }}" class="form-control form-control-sm shadow-none border" placeholder="Belum ada akun scratch">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small">Password Scratch</label>
                                        <input type="text" name="scratch_password" value="{{ old('scratch_password', $user->scratchCredentials->scratch_password ?? '') }}" class="form-control form-control-sm shadow-none border" placeholder="Isi untuk membuat/mengubah">
                                    </div>
                                </div>
                            </div>

                            <!-- Lainnya -->
                            <h6 class="text-secondary fw-bold mb-3 border-bottom pb-2">Informasi Tambahan</h6>
                            <div class="row g-3 mb-4">
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small">Tempat Lahir</label>
                                    <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir', $user->tempat_lahir) }}" class="form-control form-control-sm shadow-none">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small">Tanggal Lahir</label>
                                    <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', $user->tanggal_lahir) }}" class="form-control form-control-sm shadow-none">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small">Tgl Bergabung</label>
                                    <input type="date" name="tanggal_bergabung" value="{{ old('tanggal_bergabung', $user->tanggal_bergabung) }}" class="form-control form-control-sm shadow-none">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small">Divisi</label>
                                    <input type="text" name="divisi" value="{{ old('divisi', $user->divisi) }}" class="form-control form-control-sm shadow-none">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Surat Tugas</label>
                                    <input type="text" name="surat_tugas" value="{{ old('surat_tugas', $user->surat_tugas) }}" class="form-control form-control-sm shadow-none">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Bidang Pengajaran</label>
                                    <textarea name="bidang_pengajaran" class="form-control form-control-sm shadow-none" rows="1">{{ old('bidang_pengajaran', $user->bidang_pengajaran) }}</textarea>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                                <button type="submit" class="btn btn-primary px-4">
                                    <i class="bi bi-save me-1"></i> Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>


@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const roleSelect = document.getElementById('role_id');
    const scratchSection = document.getElementById('scratch_credential_section');
    const jenjangSelect = document.getElementById('jenjang_id');
    const kelasSelect = document.getElementById('kelas_id');

    // Toggle Scratch Section
    function toggleScratch() {
        if (roleSelect.value == '3') {
            scratchSection.style.display = '';
        } else {
            scratchSection.style.display = 'none';
        }
    }

    roleSelect.addEventListener('change', toggleScratch);

    // Dependent Dropdown Jenjang -> Kelas
    jenjangSelect.addEventListener('change', function() {
        const jenjangId = this.value;
        
        if (!jenjangId) {
            kelasSelect.innerHTML = '<option value="">Pilih Kelas</option>';
            kelasSelect.disabled = true;
            return;
        }

        kelasSelect.disabled = false;
        fetch(`/api/jenjang/${jenjangId}/kelas`)
            .then(response => response.json())
            .then(data => {
                let options = '<option value="">Pilih Kelas</option>';
                data.forEach(kelas => {
                    options += `<option value="${kelas.id}">${kelas.nama}</option>`;
                });
                kelasSelect.innerHTML = options;
            });
    });
});
</script>
@endpush
@endsection
