@extends('layouts.admin.template')

@section('content')
<div class="container mt-4">
    <h5 class="mb-4">{{ isset($meeting) ? 'Edit Pertemuan' : 'Tambah Pertemuan' }}</h5>

    <form action="{{ isset($meeting) ? route('meetings.update', [$course->id, $meeting->id]) : route('meetings.store', $course->id) }}" method="POST">
        @csrf
        @if(isset($meeting))
            @method('PUT')
        @endif

        <div class="row g-2">
            <div class="col-md-6 mb-2">
                <label for="judul" class="form-label">Judul Pertemuan</label>
                <input type="text" name="judul" class="form-control form-control-sm" id="judul" value="{{ old('judul', $meeting->judul ?? '') }}" required>
                @error('judul') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6 mb-2">
                <label for="pertemuan_ke" class="form-label">Pertemuan Ke</label>
                <input type="number" name="pertemuan" class="form-control form-control-sm" id="pertemuan_ke" value="{{ old('pertemuan', $meeting->pertemuan ?? '') }}" required>
                @error('pertemuan') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="row g-2">
            <div class="col-md-4 mb-2">
                <label for="tanggal" class="form-label">Tanggal Pertemuan</label>
                <input type="date" name="tanggal_pelaksanaan" class="form-control form-control-sm" id="tanggal" value="{{ old('tanggal_pelaksanaan', isset($meeting->tanggal_pelaksanaan) ? $meeting->tanggal_pelaksanaan->format('Y-m-d') : '') }}" required>
                @error('tanggal_pelaksanaan') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4 mb-2">
                <label for="jam_mulai" class="form-label">Jam Mulai</label>
                <input type="time" name="jam_mulai" class="form-control form-control-sm" id="jam_mulai" value="{{ old('jam_mulai', isset($meeting->jam_mulai) ? $meeting->jam_mulai->format('H:i') : '') }}" required>
                @error('jam_mulai') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4 mb-2">
                <label for="jam_selesai" class="form-label">Jam Selesai</label>
                <input type="time" name="jam_selesai" class="form-control form-control-sm" id="jam_selesai" value="{{ old('jam_selesai', isset($meeting->jam_selesai) ? $meeting->jam_selesai->format('H:i') : '') }}" required>
                @error('jam_selesai') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="row g-2">
            <div class="col-12 mb-2">
                <label for="deskripsi" class="form-label">Deskripsi Pertemuan</label>
                <textarea name="description" class="form-control form-control-sm" id="deskripsi" rows="3" required>{{ old('description', $meeting->description ?? '') }}</textarea>
                @error('description') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>
        </div>

        @if(isset($meeting))
        <div class="row g-2">
            <div class="col-12 mb-2">
                <label for="reason" class="form-label">Alasan Perubahan Jadwal (Opsional)</label>
                <textarea name="reason" class="form-control form-control-sm" id="reason" rows="2">{{ old('reason') }}</textarea>
                @error('reason') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>
        </div>
        @endif

        <button type="submit" class="btn btn-primary btn-sm">
            {{ isset($meeting) ? 'Update' : 'Simpan' }}
        </button>
        <a href="{{ route('courses.show', $course->id) }}" class="btn btn-secondary btn-sm">Batal</a>
    </form>
</div>
@endsection