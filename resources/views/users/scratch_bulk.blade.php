@extends('layouts.admin.template')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h2 class="fw-bold mb-0">
            <i class="bi bi-code-slash text-info me-2"></i>Tambah Akun Scratch
        </h2>
        <div class="d-flex align-items-center gap-3 text-muted small">
            <span>Dipilih: <strong id="checkedCount">0</strong></span>
            <span>| Terisi: <strong id="filledCount">0</strong></span>
            <span>| Total: <strong>{{ $users->count() }}</strong></span>
        </div>
    </div>

    <p class="text-muted mb-4">Centang peserta, lalu klik "Isi otomatis terpilih" atau isi manual. Hanya yang dicek & terisi yang akan disimpan.</p>

    <!-- Filter Card -->
    <div class="card shadow-sm mb-4 border-0 rounded-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.users.scratch.bulk') }}" class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-6">
                    <label class="form-label fw-semibold">
                        <i class="bi bi-building me-1"></i>Sekolah
                    </label>
                    <select name="sekolah_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua sekolah</option>
                        @foreach($sekolahs as $s)
                            <option value="{{ $s->id }}" {{ request('sekolah_id') == $s->id ? 'selected' : '' }}>{{ $s->nama_sekolah }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-3 col-md-6">
                    <label class="form-label fw-semibold">
                        <i class="bi bi-layers me-1"></i>Jenjang
                    </label>
                    <select name="jenjang_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua jenjang</option>
                        @foreach($jenjangs as $j)
                            <option value="{{ $j->id }}" {{ request('jenjang_id') == $j->id ? 'selected' : '' }}>{{ $j->nama_jenjang }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-3 col-md-6">
                    <label class="form-label fw-semibold">
                        <i class="bi bi-people me-1"></i>Kelas
                    </label>
                    <select name="kelas_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua kelas</option>
                        @foreach($kelas as $k)
                            <option value="{{ $k->id }}" {{ request('kelas_id') == $k->id ? 'selected' : '' }}>{{ $k->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="d-grid gap-2 d-md-flex">
                        <button type="button" onclick="toggleAll(true)" class="btn btn-outline-info btn-sm">
                            <i class="bi bi-check2-square me-1"></i> Pilih Semua
                        </button>
                        <button type="button" onclick="toggleAll(false)" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-square me-1"></i> Batal Pilih
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Table Card -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <form action="{{ route('admin.users.scratch.bulk.store') }}" method="POST" id="scratchForm">
                @csrf
                <input type="hidden" name="selected_ids" id="selectedIdsInput">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="min-width: 900px;">
                        <thead class="bg-light">
                            <tr>
                                <th class="py-3" style="width: 50px;">
                                    <input type="checkbox" id="selectAllHeader" class="form-check-input" title="Pilih/Batal Semua">
                                </th>
                                <th class="py-3">Peserta</th>
                                <th class="py-3">Kelas</th>
                                <th class="py-3">Username Scratch</th>
                                <th class="py-3">Password Scratch</th>
                            </tr>
                        </thead>
                        <tbody>
                    @forelse($users as $u)
                    <tr class="tr-clickable">
                                <td>
                                    <input type="checkbox" class="form-check-input row-check" value="{{ $u->id }}" data-name="{{ $u->name }}">
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar avatar-sm bg-primary me-3 rounded-circle text-white d-flex align-items-center justify-content-center">
                                            {{ substr($u->name, 0, 1) }}
                                        </div>
                                        <span class="fw-medium">{{ $u->name }}</span>
                                    </div>
                                </td>
                                <td>{{ $u->kelas->nama ?? '-' }}</td>
                                <td>
                                    <input type="text" name="scratch_usernames[{{ $u->id }}]"
                                           class="form-control form-control-sm user-scratch-input"
                                           placeholder="Username" disabled>
                                </td>
                                <td>
                                    <input type="text" name="scratch_passwords[{{ $u->id }}]"
                                           class="form-control form-control-sm pass-scratch-input"
                                           placeholder="Password" disabled>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">Semua peserta difilter ini sudah memiliki akun Scratch.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="d-flex justify-content-end gap-2 mt-4">
        <button type="button" onclick="clearSelected()" class="btn btn-outline-secondary">
            <i class="bi bi-eraser me-1"></i> Kosongkan Terpilih
        </button>
        <button type="button" onclick="autoFillSelected()" class="btn btn-outline-info">
            <i class="bi bi-magic me-1"></i> Isi Otomatis Terpilih
        </button>
        <button type="submit" form="scratchForm" class="btn btn-success">
            <i class="bi bi-save me-1"></i> Simpan Akun Scratch
        </button>
    </div>
</div>

@push('styles')
<style>
    .tr-clickable:hover { background-color: rgba(0,0,0,.02); }
    .tr-clickable.selected { background-color: rgba(13, 110, 253, 0.1); }
    .form-control:disabled { background-color: #f8f9fa; opacity: 0.6; }
    .form-control:not(:disabled) { background-color: #fff; opacity: 1; }
    .avatar { width: 32px; height: 32px; font-size: 14px; }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectAllHeader = document.getElementById('selectAllHeader');
    const rowChecks = document.querySelectorAll('.row-check');
    const userInputs = document.querySelectorAll('.user-scratch-input');
    const passInputs = document.querySelectorAll('.pass-scratch-input');
    const selectedIdsInput = document.getElementById('selectedIdsInput');

    // Update hidden input & counters
    function updateState() {
        const checked = document.querySelectorAll('.row-check:checked');
        const ids = Array.from(checked).map(cb => cb.value);
        selectedIdsInput.value = ids.join(',');

        document.getElementById('checkedCount').innerText = ids.length;

        let filled = 0;
        checked.forEach(cb => {
            const row = cb.closest('tr');
            row.classList.toggle('selected', cb.checked);
            const uInput = row.querySelector('.user-scratch-input');
            const pInput = row.querySelector('.pass-scratch-input');
            const hasVal = uInput.value.trim() !== '' && pInput.value.trim() !== '';
            if (hasVal) filled++;
            // Enable inputs only if checked
            uInput.disabled = !cb.checked;
            pInput.disabled = !cb.checked;
        });
        document.getElementById('filledCount').innerText = filled;
    }

    // Header checkbox
    selectAllHeader.addEventListener('change', function() {
        rowChecks.forEach(cb => cb.checked = this.checked);
        updateState();
    });

    // Row checkboxes
    rowChecks.forEach(cb => cb.addEventListener('change', updateState));

    // Toggle all / none
    window.toggleAll = function(check) {
        rowChecks.forEach(cb => cb.checked = check);
        selectAllHeader.checked = check;
        updateState();
    }

    // Auto fill ONLY checked rows
    window.autoFillSelected = function() {
        document.querySelectorAll('.row-check:checked').forEach(cb => {
            const row = cb.closest('tr');
            const uInput = row.querySelector('.user-scratch-input');
            const pInput = row.querySelector('.pass-scratch-input');
            const name = cb.dataset.name.toLowerCase().split(' ').filter(Boolean);
            const username = name.slice(0, 2).join('_');
            uInput.value = username;
            pInput.value = 'codingmu';
        });
        updateState();
    }

    // Clear ONLY checked rows
    window.clearSelected = function() {
        document.querySelectorAll('.row-check:checked').forEach(cb => {
            const row = cb.closest('tr');
            row.querySelector('.user-scratch-input').value = '';
            row.querySelector('.pass-scratch-input').value = '';
        });
        updateState();
    }

    // Live count on manual typing
    document.querySelectorAll('.user-scratch-input, .pass-scratch-input').forEach(input => {
        input.addEventListener('input', updateState);
    });

    // Initial state
    updateState();
});
</script>
@endpush
@endsection