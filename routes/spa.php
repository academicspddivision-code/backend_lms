<?php

/*
|--------------------------------------------------------------------------
| React SPA (frontend/) routes
|--------------------------------------------------------------------------
| Loaded from routes/web.php, so everything here runs in the "web"
| middleware group: session cookie auth + CSRF, the same login as Blade.
|
|   /app/{page}     -> React shell (resources/views/spa.blade.php)
|   /api/v1/...     -> JSON API used by the React pages
|
| Role mapping (React role key => users.role_id):
|   siswa => 3 (Peserta), guru => 2 (Mentor), sekolah => 6 (PIC Sekolah)
| Admin (1) and Karyawan (4) keep using their Blade dashboards.
*/

use App\Http\Controllers\Api\Admin\AdminActionController as AdminAction;
use App\Http\Controllers\Api\Admin\AdminResourceController as AdminResource;
use App\Http\Controllers\Api\Admin\CourseSessionController as AdminSession;
use App\Http\Controllers\Api\Admin\RaporEntryController as RaporEntry;
use App\Http\Controllers\Api\Admin\RekapAbsensiController as RekapAbsensi;
use App\Http\Controllers\Api\Admin\SertifikatAdminController as Sertifikat;
use App\Http\Controllers\Api\AdminApiController;
use App\Http\Controllers\Api\AdminApprovalController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CourseSessionReadController as SessionRead;
use App\Http\Controllers\Api\MentorApiController;
use App\Http\Controllers\Api\PesertaApiController;
use App\Http\Controllers\Api\PublicApiController;
use App\Http\Controllers\Api\RegisterApiController;
use App\Http\Controllers\Api\SekolahApiController;
use App\Http\Controllers\Api\TopbarController;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Middleware\SpaRole;
use Illuminate\Support\Facades\Route;

// ---- SPA shell ------------------------------------------------------------
Route::get('/app/{any?}', SpaController::class)
    ->where('any', '.*')
    ->name('spa');

// ---- JSON API -------------------------------------------------------------
Route::prefix('api/v1')->name('api.v1.')->middleware('throttle:120,1')->group(function () {

    // Public
    Route::get('/faq', [PublicApiController::class, 'faq'])->name('faq');
    Route::get('/sertifikat/verify/{token}', [PublicApiController::class, 'verifikasiSertifikat'])
        ->where('token', '[A-Za-z0-9]{20,64}')->middleware('throttle:30,1')->name('sertifikat.verify');

    // Self sign-up: accounts start as 'pending' until an admin approves them
    Route::get('/register/options', [RegisterApiController::class, 'options'])->name('register.options');
    Route::post('/register', [RegisterApiController::class, 'register'])->middleware('throttle:6,1')->name('register');

    // Auth (session based)
    Route::post('/login', [AuthController::class, 'login'])->name('login');
    Route::get('/me', [AuthController::class, 'me'])->name('me');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

    // Peserta (role 3)
    Route::prefix('peserta')->name('peserta.')->middleware(SpaRole::class.':3')->group(function () {
        Route::get('/dashboard', [PesertaApiController::class, 'dashboard'])->name('dashboard');
        Route::get('/kursus', [PesertaApiController::class, 'kursus'])->name('kursus');
        Route::get('/kursus/{course}/pertemuan', [SessionRead::class, 'peserta'])->whereNumber('course')->name('kursus.pertemuan');
        Route::get('/kegiatan', [PesertaApiController::class, 'kegiatan'])->name('kegiatan');
        Route::get('/materi', [PesertaApiController::class, 'materi'])->name('materi');
        Route::post('/tugas/{assignment}', [PesertaApiController::class, 'submitTugas'])->name('tugas.submit');
        Route::post('/projects', [PesertaApiController::class, 'simpanProject'])->name('projects.store');
        Route::get('/eraport', [PesertaApiController::class, 'eraport'])->name('eraport');
        Route::get('/absensi', [PesertaApiController::class, 'riwayatAbsensi'])->name('absensi');
        Route::get('/absen-hari-ini', [PesertaApiController::class, 'absenHariIni'])->name('absen.today');
        Route::post('/absen', [PesertaApiController::class, 'absen'])->name('absen.store');
        Route::get('/sertifikat', [PesertaApiController::class, 'sertifikat'])->name('sertifikat');
        Route::get('/sertifikat/{certificate}/file', [PesertaApiController::class, 'sertifikatFile'])
            ->whereNumber('certificate')->name('sertifikat.file');
    });

    // Own profile: every SPA role (Admin, Mentor, Peserta, Sekolah)
    Route::middleware(SpaRole::class.':1,2,3,6')->group(function () {
        Route::get('/biodata', [PesertaApiController::class, 'biodata'])->name('biodata');
        Route::put('/biodata', [PesertaApiController::class, 'updateBiodata'])->name('biodata.update');
        Route::post('/biodata/foto', [PesertaApiController::class, 'uploadFoto'])->name('biodata.foto');
        Route::delete('/biodata/foto', [PesertaApiController::class, 'hapusFoto'])->name('biodata.foto.hapus');
    });

    // Admin (1): the whole admin panel of the SPA (old Blade pages keep working alongside)
    Route::prefix('admin')->name('admin.')->middleware(SpaRole::class.':1')->group(function () {
        Route::get('/dashboard', [AdminApiController::class, 'dashboard'])->name('dashboard');
        Route::get('/kelola-data', [AdminApiController::class, 'kelolaData'])->name('kelola');
        Route::get('/data/pengguna', [AdminApiController::class, 'dataPengguna'])->name('data.pengguna');
        Route::get('/data/sekolah', [AdminApiController::class, 'dataSekolah'])->name('data.sekolah');
        Route::get('/data/kursus', [AdminApiController::class, 'dataKursus'])->name('data.kursus');
        Route::get('/pendaftar', [AdminApprovalController::class, 'index'])->name('pendaftar');
        Route::post('/pendaftar/{user}/approve', [AdminApprovalController::class, 'approve'])->whereNumber('user')->name('pendaftar.approve');
        Route::post('/pendaftar/{user}/reject', [AdminApprovalController::class, 'reject'])->whereNumber('user')->name('pendaftar.reject');

        // Generic table modules: /admin/r/{pengguna|semester|kursus|...}
        $res = implode('|', array_map('preg_quote', array_keys(AdminResource::RESOURCES)));
        Route::prefix('r/{resource}')->where(['resource' => $res, 'id' => '[0-9]+'])->name('r.')->group(function () {
            Route::get('/', [AdminResource::class, 'index'])->name('index');
            Route::post('/', [AdminResource::class, 'store'])->name('store');
            Route::get('/{id}', [AdminResource::class, 'show'])->name('show');
            Route::put('/{id}', [AdminResource::class, 'update'])->name('update');
            Route::delete('/{id}', [AdminResource::class, 'destroy'])->name('destroy');
            Route::post('/{id}/restore', [AdminResource::class, 'restore'])->name('restore');
        });

        // Detail kegiatan per pertemuan
        Route::prefix('kursus/{course}/pertemuan')->whereNumber(['course', 'id'])->name('pertemuan.')->group(function () {
            Route::get('/', [AdminSession::class, 'index'])->name('index');
            Route::post('/', [AdminSession::class, 'store'])->name('store');
            Route::post('/bulk', [AdminSession::class, 'bulk'])->name('bulk');
            Route::put('/reorder', [AdminSession::class, 'reorder'])->name('reorder');
            Route::put('/{id}', [AdminSession::class, 'update'])->name('update');
            Route::delete('/{id}', [AdminSession::class, 'destroy'])->name('destroy');
        });
        Route::post('/pertemuan/lampiran', [AdminSession::class, 'upload'])->name('pertemuan.lampiran');

        Route::get('/lookup/users', [AdminAction::class, 'lookupUsers'])->name('lookup.users');
        Route::get('/dokumen-sekolah/{id}/download', [AdminAction::class, 'downloadDokumen'])->whereNumber('id')->name('dokumen.download');

        Route::get('/kegiatan/{id}/peserta', [AdminAction::class, 'kegiatanPeserta'])->whereNumber('id')->name('kegiatan.peserta');
        Route::get('/kegiatan/{id}/kandidat', [AdminAction::class, 'kegiatanKandidat'])->whereNumber('id')->name('kegiatan.kandidat');
        Route::post('/kegiatan/{id}/peserta', [AdminAction::class, 'kegiatanTambahPeserta'])->whereNumber('id')->name('kegiatan.peserta.tambah');
        Route::delete('/kegiatan/{id}/peserta/{user}', [AdminAction::class, 'kegiatanHapusPeserta'])->whereNumber(['id', 'user'])->name('kegiatan.peserta.hapus');

        // Kelola sertifikat (manual uploads stay in the generic module r/sertifikat)
        Route::prefix('sertifikat')->whereNumber('id')->name('sertifikat.')->group(function () {
            Route::get('/', [Sertifikat::class, 'index'])->name('index');
            Route::get('/opsi', [Sertifikat::class, 'opsi'])->name('opsi');
            Route::get('/kandidat', [Sertifikat::class, 'kandidat'])->name('kandidat');
            Route::get('/contoh', [Sertifikat::class, 'contoh'])->name('contoh');
            Route::post('/terbitkan', [Sertifikat::class, 'terbitkan'])->name('terbitkan');
            Route::put('/{id}', [Sertifikat::class, 'update'])->name('update');
            Route::post('/{id}/cabut', [Sertifikat::class, 'cabut'])->name('cabut');
            Route::post('/{id}/terbit-ulang', [Sertifikat::class, 'terbitUlang'])->name('terbit-ulang');
            Route::get('/{id}/file', [Sertifikat::class, 'file'])->name('file');
        });

        // Rekap absensi mentor + siswa (/absensi/export: old address of the CSV)
        Route::get('/rekap-absensi', [RekapAbsensi::class, 'index'])->name('rekap-absensi');
        Route::get('/rekap-absensi/opsi', [RekapAbsensi::class, 'opsi'])->name('rekap-absensi.opsi');
        Route::get('/rekap-absensi/kelayakan', [RekapAbsensi::class, 'kelayakan'])->name('rekap-absensi.kelayakan');
        Route::get('/rekap-absensi/export', [RekapAbsensi::class, 'export'])->name('rekap-absensi.export');
        Route::get('/absensi/export', [RekapAbsensi::class, 'export'])->name('absensi.export');

        Route::get('/helpdesk/{id}', [AdminAction::class, 'helpdeskShow'])->whereNumber('id')->name('helpdesk.show');
        Route::post('/helpdesk/{id}/balas', [AdminAction::class, 'helpdeskBalas'])->whereNumber('id')->name('helpdesk.balas');
        Route::post('/helpdesk/{id}/tutup', [AdminAction::class, 'helpdeskTutup'])->whereNumber('id')->name('helpdesk.tutup');
        Route::post('/helpdesk/{id}/buka', [AdminAction::class, 'helpdeskBuka'])->whereNumber('id')->name('helpdesk.buka');

        Route::get('/mentor-notes', [AdminAction::class, 'mentorNotes'])->name('mentor-notes');
        Route::get('/mentor-notes/{course}', [AdminAction::class, 'mentorNotesKursus'])->whereNumber('course')->name('mentor-notes.kursus');

        Route::get('/laporan-nilai', [AdminAction::class, 'laporanNilai'])->name('laporan-nilai');
        Route::get('/laporan-nilai/{course}', [AdminAction::class, 'laporanNilaiShow'])->whereNumber('course')->name('laporan-nilai.show');
        Route::get('/laporan-nilai/{course}/excel', [AdminAction::class, 'laporanNilaiExcel'])->whereNumber('course')->name('laporan-nilai.excel');
        Route::get('/laporan-nilai/{course}/pdf', [AdminAction::class, 'laporanNilaiPdf'])->whereNumber('course')->name('laporan-nilai.pdf');
        Route::put('/laporan-nilai/{course}/nilai', [AdminAction::class, 'laporanNilaiSimpan'])->whereNumber('course')->name('laporan-nilai.simpan');

        Route::get('/kenaikan/meta', [AdminAction::class, 'kenaikanMeta'])->name('kenaikan.meta');
        Route::post('/kenaikan/preview', [AdminAction::class, 'kenaikanPreview'])->name('kenaikan.preview');
        Route::post('/kenaikan/run', [AdminAction::class, 'kenaikanRun'])->name('kenaikan.run');
        Route::post('/kenaikan/aktivasi', [AdminAction::class, 'kenaikanAktivasi'])->name('kenaikan.aktivasi');

        Route::get('/pemindahan/meta', [AdminAction::class, 'pemindahanMeta'])->name('pemindahan.meta');
        Route::post('/pemindahan/cek', [AdminAction::class, 'pemindahanCek'])->name('pemindahan.cek');
        Route::post('/pemindahan/terapkan', [AdminAction::class, 'pemindahanTerapkan'])->name('pemindahan.terapkan');

        Route::get('/infografis', [AdminAction::class, 'infografis'])->name('infografis');
        Route::get('/infografis/export', [AdminAction::class, 'infografisExport'])->name('infografis.export');
        Route::post('/infografis/resume/{aksi}', [AdminAction::class, 'infografisResume'])->whereIn('aksi', ['simpan', 'setujui', 'batal'])->name('infografis.resume');

        Route::get('/eraport/meta', [AdminAction::class, 'eraportMeta'])->name('eraport.meta');
        Route::get('/eraport/batch', [AdminAction::class, 'eraportBatches'])->name('eraport.batches');
        Route::post('/eraport/batch', [AdminAction::class, 'eraportBuat'])->name('eraport.buat');
        Route::get('/eraport/batch/{id}', [AdminAction::class, 'eraportShow'])->whereNumber('id')->name('eraport.show');
        Route::post('/eraport/batch/{id}/{aksi}', [AdminAction::class, 'eraportAksi'])->whereNumber('id')->whereIn('aksi', ['validasi', 'publish', 'reopen'])->name('eraport.aksi');
        Route::get('/eraport/batch/{id}/zip', [AdminAction::class, 'eraportZip'])->whereNumber('id')->name('eraport.zip');
        Route::get('/eraport/batch/{id}/entry/{entry}/pdf', [AdminAction::class, 'eraportEntryPdf'])->whereNumber(['id', 'entry'])->name('eraport.entry-pdf');
        Route::get('/eraport/batch/{id}/export', [RaporEntry::class, 'export'])->whereNumber('id')->name('eraport.export');
        Route::get('/eraport/batch/{id}/entry/{entry}', [RaporEntry::class, 'show'])->whereNumber(['id', 'entry'])->name('eraport.entry');
        Route::put('/eraport/batch/{id}/entry/{entry}', [RaporEntry::class, 'update'])->whereNumber(['id', 'entry'])->name('eraport.entry-update');
        Route::post('/eraport/batch/{id}/entry/{entry}/otomatis', [RaporEntry::class, 'otomatis'])->whereNumber(['id', 'entry'])->name('eraport.entry-otomatis');
        Route::get('/eraport/batch/{id}/entry/{entry}/preview', [RaporEntry::class, 'preview'])->whereNumber(['id', 'entry'])->name('eraport.entry-preview');
    });

    // Topbar search + notifications (Mentor, Peserta, Sekolah)
    Route::middleware(SpaRole::class.':2,3,6')->group(function () {
        Route::get('/search', [TopbarController::class, 'search'])->middleware('throttle:60,1')->name('search');
        Route::get('/notifications', [TopbarController::class, 'notifications'])->name('notifications');
        Route::post('/notifications/read', [TopbarController::class, 'markRead'])->name('notifications.read');
    });

    // Sekolah (role 6, linked to a sekolah)
    Route::prefix('sekolah')->name('sekolah.')->middleware(SpaRole::class.':6')->group(function () {
        Route::get('/dashboard', [SekolahApiController::class, 'dashboard'])->name('dashboard');
        Route::get('/peserta', [SekolahApiController::class, 'peserta'])->name('peserta');
        Route::get('/dokumen', [SekolahApiController::class, 'dokumen'])->name('dokumen');
        Route::post('/dokumen', [SekolahApiController::class, 'uploadDokumen'])->name('dokumen.upload');
        Route::delete('/dokumen/{document}', [SekolahApiController::class, 'hapusDokumen'])->name('dokumen.destroy');
        Route::get('/dokumen/{document}/download', [SekolahApiController::class, 'downloadDokumen'])->name('dokumen.download');
        Route::get('/laporan-nilai', [SekolahApiController::class, 'laporanNilai'])->name('laporan.nilai');
        Route::get('/laporan-absensi', [SekolahApiController::class, 'laporanAbsensi'])->name('laporan.absensi');
        Route::get('/laporan-mentor', [SekolahApiController::class, 'laporanMentor'])->name('laporan.mentor');
        Route::get('/kursus/{course}/pertemuan', [SessionRead::class, 'sekolah'])->whereNumber('course')->name('kursus.pertemuan');
        Route::get('/silabus', [SekolahApiController::class, 'silabus'])->name('silabus');
        Route::get('/eraport', [SekolahApiController::class, 'eraport'])->name('eraport');
    });

    // Mentor (role 2)
    Route::prefix('mentor')->name('mentor.')->middleware(SpaRole::class.':2')->group(function () {
        Route::get('/dashboard', [MentorApiController::class, 'dashboard'])->name('dashboard');
        Route::get('/kelas', [MentorApiController::class, 'kelas'])->name('kelas');
        Route::get('/kelas/{course}', [MentorApiController::class, 'kelasDetail'])->whereNumber('course')->name('kelas.show');
        Route::get('/kelas/{course}/pertemuan', [SessionRead::class, 'mentor'])->whereNumber('course')->name('kelas.pertemuan');
        Route::post('/kelas/{course}/absensi', [MentorApiController::class, 'simpanAbsensi'])->whereNumber('course')->name('kelas.absensi');
        Route::post('/kelas/{course}/nilai', [MentorApiController::class, 'simpanNilai'])->whereNumber('course')->name('kelas.nilai');
        Route::post('/kelas/{course}/tugas', [MentorApiController::class, 'simpanTugas'])->whereNumber('course')->name('kelas.tugas');
        Route::get('/kelas/{course}/rekap-nilai', [MentorApiController::class, 'rekapNilai'])->whereNumber('course')->name('kelas.rekap');
        Route::get('/kelas/{course}/rekap-nilai/excel', [MentorApiController::class, 'rekapNilaiExcel'])->whereNumber('course')->name('kelas.rekap.excel');
        Route::get('/kelas/{course}/rekap-nilai/pdf', [MentorApiController::class, 'rekapNilaiPdf'])->whereNumber('course')->name('kelas.rekap.pdf');
        Route::get('/materi/{course}', [MentorApiController::class, 'materi'])->whereNumber('course')->name('materi');
        Route::get('/catatan', [MentorApiController::class, 'catatan'])->name('catatan');
        Route::post('/catatan', [MentorApiController::class, 'simpanCatatan'])->name('catatan.store');
        Route::get('/absensi-mentor', [MentorApiController::class, 'absensiMentor'])->name('absensi.mentor');
        Route::get('/absen-kursus/{course}', [MentorApiController::class, 'absenKursus'])->whereNumber('course')->name('absen.kursus');
        Route::post('/absen-kursus', [MentorApiController::class, 'simpanAbsenKursus'])->name('absen.kursus.store');
        Route::get('/projects', [MentorApiController::class, 'projects'])->name('projects');
        Route::post('/submissions/{submission}/nilai', [MentorApiController::class, 'nilaiSubmission'])->name('submissions.nilai');
        Route::get('/kegiatan', [MentorApiController::class, 'kegiatan'])->name('kegiatan');
        Route::post('/kegiatan/{activity}/absen', [MentorApiController::class, 'absenKegiatan'])->name('kegiatan.absen');
        Route::get('/eraport', [MentorApiController::class, 'eraport'])->name('eraport');
        Route::put('/eraport/entries/{entry}', [MentorApiController::class, 'simpanEraport'])->name('eraport.update');
    });
});
