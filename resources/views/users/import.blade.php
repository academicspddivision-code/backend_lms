@extends('layouts.admin.template')

@section('content')
<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-header pb-0">
                    <h6>Import Users dari CSV</h6>
                </div>
                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if(session('success'))
                        <div class="alert alert-success">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger">
                            {{ session('error') }}
                        </div>
                    @endif

                    <form action="{{ route('users.import') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="csv_file" class="small">File CSV:</label>
                                    <input type="file" name="csv_file" id="csv_file" class="form-control form-control-sm" accept=".csv" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="role_id" class="small">Peran Default:</label>
                                    <select name="role_id" id="role_id" class="form-control form-control-sm" required>
                                        @foreach($roles as $role)
                                            <option value="{{ $role->id }}">{{ $role->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-info py-2 small">
                            <div class="row">
                                <div class="col-md-6">
                                    <strong>Format CSV:</strong>
                                    <ul class="mb-0 ps-3">
                                        <li><b>nama</b>, <b>email</b>, <b>password</b> (wajib)</li>
                                        <li><b>jenjang_id</b>, <b>kelas_id</b> (wajib peserta)</li>
                                        <li><b>sekolah_id</b>, <b>scratch_username</b>, <b>scratch_password</b> (opsional)</li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <strong>Contoh:</strong>
                                    <pre class="mb-0 p-1 bg-white rounded" style="font-size: 0.7rem;">nama,email,password,jenjang_id,kelas_id,sekolah_id,scratch_username,scratch_password
Budi,budi@mail.com,123456,1,1,1,budi_scratch,pass123</pre>
                                    <small class="text-muted">Auto-verified saat import. Scratch creds opsional.</small>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-sm">Import Users</button>
                    </form>

                    <div class="row mt-3">
                        <!-- Tabel Referensi Jenjang dan Kelas (Kiri) -->
                        <div class="col-md-6">
                            <div class="card h-100 border-primary">
                                <div class="card-header bg-primary text-white py-2">
                                    <strong class="small">Referensi Jenjang dan Kelas</strong>
                                    <div class="small opacity-75">Gunakan id (kolom id_jenjang dan id_kelas).</div>
                                </div>
                                <div class="card-body p-0 table-responsive" style="max-height: 300px;">
                                    <table class="table table-bordered table-sm table-hover mb-0" style="font-size: 0.85rem;">
                                        <thead class="bg-light sticky-top">
                                            <tr>
                                                <th style="width:60px;">id Kelas</th>
                                                <th>Nama</th>
                                                <th style="width:70px;">id Jenjang</th>
                                                <th>Jenjang</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($kelas as $k)
                                                <tr>
                                                    <td>{{ $k->id }}</td>
                                                    <td>{{ $k->nama }}</td>
                                                    <td>{{ $k->id_jenjang }}</td>
                                                    <td>{{ $jenjangs->where('id', $k->id_jenjang)->first()->nama_jenjang ?? '-' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Tabel Referensi Sekolah (Kanan) -->
                        <div class="col-md-6">
                            <div class="card h-100 border-success">
                                <div class="card-header bg-success text-white py-2">
                                    <strong class="small">Referensi Sekolah</strong>
                                    <div class="small opacity-75">Gunakan id sekolah untuk kolom sekolah_id (opsional).</div>
                                </div>
                                <div class="card-body p-0 table-responsive" style="max-height: 300px;">
                                    <table class="table table-bordered table-sm table-hover mb-0" style="font-size: 0.85rem;">
                                        <thead class="bg-light sticky-top">
                                            <tr>
                                                <th style="width:60px;">id</th>
                                                <th>Nama Sekolah</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @if($sekolahs->count() > 0)
                                                @foreach($sekolahs as $sekolah)
                                                    <tr>
                                                        <td>{{ $sekolah->id }}</td>
                                                        <td>{{ $sekolah->nama_sekolah }}</td>
                                                    </tr>
                                                @endforeach
                                            @else
                                                <tr>
                                                    <td colspan="2" class="text-center text-muted">Tidak ada data</td>
                                                </tr>
                                            @endif
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection 