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
use App\Http\Controllers\Api\Admin\CertificateTemplateController as TemplateSertifikat;
use App\Http\Controllers\Api\Admin\CourseParticipantController as KursusPeserta;
use App\Http\Controllers\Api\Admin\CourseSessionController as AdminSession;
use App\Http\Controllers\Api\Admin\RaporEntryController as RaporEntry;
use App\Http\Controllers\Api\Admin\RaporImportController as RaporImpor;
use App\Http\Controllers\Api\Admin\RaporSiswaController as RaporSiswa;
use App\Http\Controllers\Api\Admin\RekapAbsensiController as RekapAbsensi;
use App\Http\Controllers\Api\Admin\ScratchAccountController as AkunScratch;
use App\Http\Controllers\Api\Admin\SertifikatAdminController as Sertifikat;
use App\Http\Controllers\Api\AdminApiController;
use App\Http\Controllers\Api\AdminApprovalController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CourseSessionReadController as SessionRead;
use App\Http\Controllers\Api\Facilitator\AssignmentController as FacilitatorAssignment;
use App\Http\Controllers\Api\Facilitator\ClassController as FacilitatorClass;
use App\Http\Controllers\Api\Facilitator\MaterialController as FacilitatorMaterial;
use App\Http\Controllers\Api\Facilitator\ReportController as FacilitatorReport;
use App\Http\Controllers\Api\MentorApiController;
use App\Http\Controllers\Api\PesertaApiController;
use App\Http\Controllers\Api\PublicApiController;
use App\Http\Controllers\Api\EmailVerificationApiController;
use App\Http\Controllers\Api\PasswordResetApiController;
use App\Http\Controllers\Api\RegisterApiController;
use App\Http\Controllers\Api\SchoolEnrollmentController as SekolahKursus;
use App\Http\Controllers\Api\SekolahApiController;
use App\Http\Controllers\Api\Student\LearningController;
use App\Http\Controllers\Api\Student\SubmissionController as StudentSubmission;
use App\Http\Controllers\Api\TopbarController;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Middleware\SpaRole;
use Illuminate\Support\Facades\Route;

// ---- SPA shell ------------------------------------------------------------
Route::get('/app/{any?}', SpaController::class)
    ->where('any', '.*')
    ->name('spa');
// Full pages opened from the facilitator dashboard, e.g. /dashboard/guru/laporan
Route::get('/dashboard/guru/{any?}', SpaController::class)
    ->where('any', '.*')
    ->name('spa.guru');

// Admin pages with their own address, e.g. /dashboard/admin/certificates
Route::get('/dashboard/admin/{any?}', SpaController::class)
    ->where('any', '.*')
    ->name('spa.admin');

// ---- JSON API -------------------------------------------------------------
Route::prefix('api/v1')->name('api.v1.')->middleware('throttle:120,1')->group(function () {

    // Public
    Route::get('/faq', [PublicApiController::class, 'faq'])->name('faq');
    Route::get('/sertifikat/verify/{token}', [PublicApiController::class, 'verifikasiSertifikat'])
        ->where('token', '[A-Za-z0-9]{20,64}')->middleware('throttle:30,1,sertifikat-verify')->name('sertifikat.verify');

    // Third throttle value = own counter. Without it a guest's limits all share one counter, so
    // merely opening pages (GET /me, options) would use up the 6 attempts.

    // Self sign-up: accounts start as 'pending' until an admin approves them
    Route::get('/register/options', [RegisterApiController::class, 'options'])->name('register.options');
    Route::post('/register', [RegisterApiController::class, 'register'])->middleware('throttle:6,1,register')->name('register');

    // Forgot / reset password
    Route::post('/forgot-password', [PasswordResetApiController::class, 'send'])->middleware('throttle:6,1,forgot-password')->name('password.forgot');
    Route::post('/reset-password', [PasswordResetApiController::class, 'reset'])->middleware('throttle:6,1,reset-password')->name('password.reset');

    // Auth (session based)
    Route::post('/login', [AuthController::class, 'login'])->name('login');
    Route::get('/me', [AuthController::class, 'me'])->name('me');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
    Route::post('/email/verification-notification', [EmailVerificationApiController::class, 'send'])
        ->middleware(['auth', 'throttle:6,1,verification-send'])->name('verification.send');

    // Peserta (role 3)
    Route::prefix('peserta')->name('peserta.')->middleware(SpaRole::class.':3')->group(function () {
        Route::get('/dashboard', [PesertaApiController::class, 'dashboard'])->name('dashboard');
        Route::get('/kursus', [PesertaApiController::class, 'kursus'])->name('kursus');
        Route::get('/kursus/{course}/pertemuan', [SessionRead::class, 'peserta'])->whereNumber('course')->name('kursus.pertemuan');
        Route::get('/kegiatan', [PesertaApiController::class, 'kegiatan'])->name('kegiatan');
        Route::post('/projects', [PesertaApiController::class, 'simpanProject'])->name('projects.store');
        Route::get('/eraport', [PesertaApiController::class, 'eraport'])->name('eraport');
        Route::get('/eraport/{eraport}', [PesertaApiController::class, 'lihatRapor'])->whereNumber('eraport')->name('eraport.lihat');
        Route::get('/eraport/{eraport}/pdf', [PesertaApiController::class, 'pdfRapor'])->whereNumber('eraport')->name('eraport.pdf');
        Route::get('/eraport/{eraport}/lampiran', [PesertaApiController::class, 'lampiranRapor'])->whereNumber('eraport')->name('eraport.lampiran');
        Route::get('/scratch', [PesertaApiController::class, 'scratch'])->name('scratch');
        Route::get('/absensi', [PesertaApiController::class, 'riwayatAbsensi'])->name('absensi');
        Route::get('/absen-hari-ini', [PesertaApiController::class, 'absenHariIni'])->name('absen.today');
        Route::post('/absen', [PesertaApiController::class, 'absen'])->name('absen.store');
        Route::get('/sertifikat', [PesertaApiController::class, 'sertifikat'])->name('sertifikat');
        Route::get('/sertifikat/{certificate}/file', [PesertaApiController::class, 'sertifikatFile'])
            ->whereNumber('certificate')->name('sertifikat.file');
    });

    // Learning page of the student (role 3): own courses, materials, progress, tasks and quizzes
    Route::middleware(SpaRole::class.':3')->whereNumber('id')->group(function () {
        Route::get('/courses', [LearningController::class, 'index'])->name('courses');
        Route::get('/courses/{id}/overview', [LearningController::class, 'overview'])->name('courses.overview');
        Route::get('/courses/{id}/curriculum', [LearningController::class, 'curriculum'])->name('courses.curriculum');
        Route::patch('/materials/{id}/progress', [LearningController::class, 'updateProgress'])->name('materials.progress');
        Route::patch('/modules/{id}/progress', [LearningController::class, 'updateProgress'])->name('modules.progress');
        Route::post('/assignments/{id}/submissions', [StudentSubmission::class, 'store'])->name('assignments.submit');
    });

    // Materials of a class: Fasilitator (own classes) and Admin (every class)
    Route::middleware(SpaRole::class.':1,2')->whereNumber(['id', 'courseId', 'meetingId'])->group(function () {
        Route::get('/classes/{id}/materials', [FacilitatorMaterial::class, 'index'])->name('classes.materials');
        Route::post('/classes/{id}/materials', [FacilitatorMaterial::class, 'store'])->name('classes.materials.store');
        Route::post('/facilitator/classes/{courseId}/meetings/{meetingId}/materials', [FacilitatorMaterial::class, 'storeForMeeting'])->name('facilitator.meetings.materials.store');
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

        // Detail kursus: participants, documents and requests of school PICs
        Route::prefix('kursus/{course}')->whereNumber(['course', 'user'])->name('kursus.')->group(function () {
            Route::get('/detail', [KursusPeserta::class, 'detail'])->name('detail');
            Route::put('/dokumen', [KursusPeserta::class, 'dokumen'])->name('dokumen');
            Route::get('/project', [KursusPeserta::class, 'project'])->name('project');
            Route::get('/kandidat', [KursusPeserta::class, 'kandidat'])->name('kandidat');
            Route::get('/peserta', [KursusPeserta::class, 'index'])->name('peserta');
            Route::post('/peserta', [KursusPeserta::class, 'store'])->name('peserta.store');
            Route::post('/peserta/baru', [KursusPeserta::class, 'storeBaru'])->name('peserta.baru');
            Route::put('/peserta/{user}', [KursusPeserta::class, 'update'])->name('peserta.update');
            Route::delete('/peserta/{user}', [KursusPeserta::class, 'destroy'])->name('peserta.destroy');
        });
        Route::get('/pengajuan-peserta', [KursusPeserta::class, 'pengajuan'])->name('pengajuan');
        Route::post('/pengajuan-peserta/proses', [KursusPeserta::class, 'proses'])->name('pengajuan.proses');

        // Scratch accounts: stock, import and the account of one student
        Route::get('/scratch-akun', [AkunScratch::class, 'index'])->name('scratch.index');
        Route::post('/scratch-akun', [AkunScratch::class, 'store'])->name('scratch.store');
        Route::post('/scratch-akun/impor', [AkunScratch::class, 'impor'])->name('scratch.impor');
        Route::get('/scratch-akun/{id}/password', [AkunScratch::class, 'password'])->whereNumber('id')->name('scratch.password');
        Route::delete('/scratch-akun/{id}', [AkunScratch::class, 'destroy'])->whereNumber('id')->name('scratch.destroy');
        Route::put('/siswa/{user}/scratch', [AkunScratch::class, 'pasang'])->whereNumber('user')->name('scratch.pasang');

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
            Route::get('/template', [TemplateSertifikat::class, 'index'])->name('template');
            Route::post('/template', [TemplateSertifikat::class, 'store'])->name('template.store');
            Route::post('/template/{id}', [TemplateSertifikat::class, 'update'])->name('template.update');
            Route::delete('/template/{id}', [TemplateSertifikat::class, 'destroy'])->name('template.destroy');
            Route::get('/template/{id}/background', [TemplateSertifikat::class, 'background'])->name('template.background');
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
        Route::get('/rekap-absensi/orang', [RekapAbsensi::class, 'perOrang'])->name('rekap-absensi.per-orang');
        Route::get('/rekap-absensi/orang/{user}', [RekapAbsensi::class, 'orang'])->whereNumber('user')->name('rekap-absensi.orang');
        Route::get('/rekap-absensi/orang/{user}/riwayat', [RekapAbsensi::class, 'riwayat'])->whereNumber('user')->name('rekap-absensi.riwayat');
        Route::get('/absensi/export', [RekapAbsensi::class, 'export'])->name('absensi.export');
        Route::get('/absensi/{id}', [RekapAbsensi::class, 'show'])->whereNumber('id')->name('absensi.show');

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

        Route::put('/laporan-nilai/{course}/nilai-massal', [AdminAction::class, 'laporanNilaiMassal'])->whereNumber('course')->name('laporan-nilai.massal');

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
        Route::get('/eraport/siswa/meta', [RaporSiswa::class, 'meta'])->name('eraport.siswa-meta');
        Route::get('/eraport/siswa', [RaporSiswa::class, 'index'])->name('eraport.siswa');
        Route::get('/eraport/siswa/{user}/{course}', [RaporSiswa::class, 'show'])->whereNumber(['user', 'course'])->name('eraport.siswa-show');
        Route::put('/eraport/siswa/{user}/{course}', [RaporSiswa::class, 'simpan'])->whereNumber(['user', 'course'])->name('eraport.siswa-simpan');
        Route::post('/eraport/siswa/{user}/{course}/tarik', [RaporSiswa::class, 'tarik'])->whereNumber(['user', 'course'])->name('eraport.siswa-tarik');
        Route::get('/eraport/batch', [AdminAction::class, 'eraportBatches'])->name('eraport.batches');
        Route::post('/eraport/batch', [AdminAction::class, 'eraportBuat'])->name('eraport.buat');
        Route::get('/eraport/batch/{id}', [AdminAction::class, 'eraportShow'])->whereNumber('id')->name('eraport.show');
        Route::post('/eraport/batch/{id}/{aksi}', [AdminAction::class, 'eraportAksi'])->whereNumber('id')->whereIn('aksi', ['validasi', 'publish', 'reopen'])->name('eraport.aksi');
        Route::get('/eraport/batch/{id}/zip', [AdminAction::class, 'eraportZip'])->whereNumber('id')->name('eraport.zip');
        Route::get('/eraport/batch/{id}/entry/{entry}/pdf', [AdminAction::class, 'eraportEntryPdf'])->whereNumber(['id', 'entry'])->name('eraport.entry-pdf');
        Route::get('/eraport/batch/{id}/export', [RaporEntry::class, 'export'])->whereNumber('id')->name('eraport.export');
        Route::get('/eraport/batch/{id}/impor/contoh', [RaporImpor::class, 'contoh'])->whereNumber('id')->name('eraport.impor-contoh');
        Route::post('/eraport/batch/{id}/impor', [RaporImpor::class, 'impor'])->whereNumber('id')->name('eraport.impor');
        Route::get('/eraport/batch/{id}/entry/{entry}/lampiran', [RaporImpor::class, 'lampiran'])->whereNumber(['id', 'entry'])->name('eraport.lampiran');
        Route::post('/eraport/batch/{id}/entry/{entry}/lampiran', [RaporImpor::class, 'simpanLampiran'])->whereNumber(['id', 'entry'])->name('eraport.lampiran-simpan');
        Route::delete('/eraport/batch/{id}/entry/{entry}/lampiran', [RaporImpor::class, 'hapusLampiran'])->whereNumber(['id', 'entry'])->name('eraport.lampiran-hapus');
        Route::get('/eraport/batch/{id}/entry/{entry}', [RaporEntry::class, 'show'])->whereNumber(['id', 'entry'])->name('eraport.entry');
        Route::put('/eraport/batch/{id}/entry/{entry}', [RaporEntry::class, 'update'])->whereNumber(['id', 'entry'])->name('eraport.entry-update');
        Route::post('/eraport/batch/{id}/entry/{entry}/otomatis', [RaporEntry::class, 'otomatis'])->whereNumber(['id', 'entry'])->name('eraport.entry-otomatis');
        Route::get('/eraport/batch/{id}/entry/{entry}/preview', [RaporEntry::class, 'preview'])->whereNumber(['id', 'entry'])->name('eraport.entry-preview');
    });

    // Topbar search + notifications (Mentor, Peserta, Sekolah)
    Route::middleware(SpaRole::class.':2,3,6')->group(function () {
        Route::get('/search', [TopbarController::class, 'search'])->middleware('throttle:60,1,search')->name('search');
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
        Route::get('/kursus', [SekolahKursus::class, 'kursus'])->name('kursus');
        Route::get('/kursus/{course}/peserta', [SekolahKursus::class, 'peserta'])->whereNumber('course')->name('kursus.peserta');
        Route::get('/kursus/{course}/kandidat', [SekolahKursus::class, 'kandidat'])->whereNumber('course')->name('kursus.kandidat');
        Route::post('/kursus/{course}/pengajuan', [SekolahKursus::class, 'ajukan'])->whereNumber('course')->name('kursus.ajukan');
        Route::delete('/pengajuan/{id}', [SekolahKursus::class, 'batal'])->whereNumber('id')->name('pengajuan.batal');
        Route::put('/peserta/{user}/scratch', [SekolahKursus::class, 'scratch'])->whereNumber('user')->name('peserta.scratch');
        Route::get('/kursus/{course}/pertemuan', [SessionRead::class, 'sekolah'])->whereNumber('course')->name('kursus.pertemuan');
        Route::get('/silabus', [SekolahApiController::class, 'silabus'])->name('silabus');
        Route::get('/eraport', [SekolahApiController::class, 'eraport'])->name('eraport');
    });

    // Facilitator tools (role 2): classes, tasks/quizzes and reports
    Route::middleware(SpaRole::class.':2')->whereNumber('id')->group(function () {
        Route::get('/classes/options', [FacilitatorClass::class, 'options'])->name('classes.options');
        Route::post('/classes', [FacilitatorClass::class, 'store'])->name('classes.store');
        Route::get('/classes/{id}/assignments', [FacilitatorAssignment::class, 'index'])->name('classes.assignments');
        Route::post('/classes/{id}/assignments', [FacilitatorAssignment::class, 'store'])->name('classes.assignments.store');
        Route::patch('/assignments/{id}/publish', [FacilitatorAssignment::class, 'publish'])->name('assignments.publish');
        Route::get('/assignments/{id}/submissions', [FacilitatorAssignment::class, 'submissions'])->name('assignments.submissions');
        Route::get('/reports/facilitator', [FacilitatorReport::class, 'show'])->name('reports.facilitator');
        Route::get('/reports/facilitator/export', [FacilitatorReport::class, 'export'])->name('reports.facilitator.export');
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
        Route::get('/submissions/{submission}/file', [MentorApiController::class, 'submissionFile'])->whereNumber('submission')->name('submissions.file');
        Route::get('/kegiatan', [MentorApiController::class, 'kegiatan'])->name('kegiatan');
        Route::post('/kegiatan/{activity}/absen', [MentorApiController::class, 'absenKegiatan'])->name('kegiatan.absen');
        Route::get('/eraport', [MentorApiController::class, 'eraport'])->name('eraport');
        Route::put('/eraport/entries/{entry}', [MentorApiController::class, 'simpanEraport'])->name('eraport.update');
    });
});
