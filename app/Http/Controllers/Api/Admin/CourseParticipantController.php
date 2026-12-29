<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Admin\Resources\PenggunaResource;
use App\Http\Controllers\Api\Concerns\FormatsLms;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\EnrollmentRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\AkunScratchService;
use App\Services\PesertaKursusService;
use App\Support\Tabel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Admin: "Detail Kursus": course facts, participants, documents and the requests of school PICs. */
class CourseParticipantController extends Controller
{
    use FormatsLms;

    public function __construct(private PesertaKursusService $layanan) {}

    /** GET /admin/kursus/{course}/detail */
    public function detail(int $course): JsonResponse
    {
        $c = Course::with(['mentor:id,name', 'mentor2:id,name', 'mentor3:id,name', 'kategori:id,nama_kategori', 'jenjang:id,nama_jenjang',
            'kelas:id,nama', 'sekolah:id,nama_sekolah,npsn', 'program:id,nama_program'])->findOrFail($course);

        return response()->json([
            'id' => $c->id, 'nama' => $c->nama_kelas, 'kode' => $c->kode_unik, 'status' => $c->status,
            'mentor' => $c->mentor?->name, 'mentor2' => $c->mentor2?->name, 'mentor3' => $c->mentor3?->name,
            'sekolah' => $c->sekolah?->nama_sekolah, 'sekolahId' => $c->sekolah_id, 'npsn' => $c->sekolah?->npsn, 'program' => $c->program?->nama_program,
            'kategori' => $c->kategori?->nama_kategori, 'level' => $c->level, 'jenjang' => $c->jenjang?->nama_jenjang, 'jenjangId' => $c->jenjang_id,
            'kelas' => $c->kelas?->nama, 'periode' => $this->tgl($c->waktu_mulai, 'd M Y').' – '.$this->tgl($c->waktu_akhir, 'd M Y'),
            'jadwal' => $c->jadwal, 'harga' => (float) $c->harga, 'deskripsi' => trim(strip_tags((string) $c->deskripsi)),
            'rpp' => $c->rpp_drive_link, 'silabus' => $this->storageUrl($c->silabus_pdf),
            'kapasitas' => PesertaKursusService::kapasitas($c),
            'pengajuan' => EnrollmentRequest::pending()->where('course_id', $c->id)->count(),
        ]);
    }

    /** PUT /admin/kursus/{course}/dokumen {rpp?, silabus?} : links shown to the students */
    public function dokumen(Request $request, int $course): JsonResponse
    {
        $c = Course::findOrFail($course);
        $link = ['sometimes', 'nullable', 'url:http,https', 'max:255'];
        $d = $request->validate(['rpp' => $link, 'silabus' => $link], ['url' => 'Isi link lengkap yang diawali https://.', 'max' => 'Link maksimal 255 karakter.']);
        foreach (['rpp' => 'rpp_drive_link', 'silabus' => 'silabus_pdf'] as $k => $kolom) {
            if (array_key_exists($k, $d)) {
                $c->{$kolom} = $d[$k];
            }
        }
        $c->save();

        return response()->json(['ok' => true, 'message' => 'Dokumen kursus disimpan.']);
    }

    /** GET /admin/kursus/{course}/peserta?q= */
    public function index(Request $request, int $course): JsonResponse
    {
        $c = Course::findOrFail($course);
        $q = trim((string) $request->query('q', ''));
        $like = '%'.addcslashes($q, '%_\\').'%';
        $rows = Enrollment::where('course_id', $c->id)->whereHas('user')
            ->when($q !== '', fn ($w) => $w->whereHas('user', fn ($u) => $u->where(fn ($x) => $x->where('name', 'like', $like)->orWhere('nis', 'like', $like)
                ->orWhereHas('scratchCredentials', fn ($s) => $s->where('scratch_username', 'like', $like)))))
            ->with(['user:id,name,email,email_is_placeholder,nis,sekolah_id,jenjang_id,kelas_id', 'user.scratchCredentials', 'user.sekolah:id,nama_sekolah',
                'user.jenjang:id,nama_jenjang', 'user.kelas:id,nama', 'sekolah:id,nama_sekolah', 'jenjang:id,nama_jenjang', 'kelas:id,nama'])->get();
        $hadir = Attendance::where('course_id', $c->id)->whereNotNull('meeting_id')->whereIn('user_id', $rows->pluck('user_id'))
            ->groupBy('user_id')->selectRaw("user_id, SUM(status='Hadir') h, COUNT(*) n")->get()->keyBy('user_id');

        return response()->json([
            'kapasitas' => PesertaKursusService::kapasitas($c),
            'data' => $rows->sortBy(fn ($e) => mb_strtolower($e->user->name))->values()->map(fn ($e) => [
                'id' => $e->user_id, 'nama' => $e->user->name, 'email' => $e->user->email_is_placeholder ? null : $e->user->email, 'nis' => $e->user->nis,
                // The snapshot of the enrollment wins: a student may have moved up a class since
                'jenjang' => $e->jenjang?->nama_jenjang ?? $e->user->jenjang?->nama_jenjang,
                'sekolah' => $e->sekolah?->nama_sekolah ?? $e->user->sekolah?->nama_sekolah,
                'kelas' => $e->kelas?->nama ?? $e->user->kelas?->nama, 'kelasId' => $e->kelas_id ?? $e->user->kelas_id,
                'status' => $e->status, 'tanggalDaftar' => $this->tgl($e->tanggal_daftar, 'd M Y'),
                'absensi' => (int) ($hadir[$e->user_id]->n ?? 0),
                'kehadiran' => isset($hadir[$e->user_id]) ? round($hadir[$e->user_id]->h / $hadir[$e->user_id]->n * 100) : null,
                'scratch' => AkunScratchService::row($e->user->scratchCredentials),
            ]),
        ]);
    }

    /** GET /admin/kursus/{course}/kandidat?q&sekolah_id&jenjang_id&kelas_id&page : students not enrolled yet */
    public function kandidat(Request $request, int $course): JsonResponse
    {
        $c = Course::findOrFail($course);
        $f = $request->validate(['q' => 'nullable|string|max:100', 'sekolah_id' => 'nullable|integer', 'jenjang_id' => 'nullable|integer', 'kelas_id' => 'nullable|integer']);
        $q = self::kandidatQuery($c->id, $f['q'] ?? '');
        foreach (['sekolah_id', 'jenjang_id', 'kelas_id'] as $k) {
            if (! empty($f[$k])) {
                $q->where($k, $f[$k]);
            }
        }
        $p = $q->paginate(Tabel::PER_HALAMAN);

        return response()->json([
            'kapasitas' => PesertaKursusService::kapasitas($c),
            'data' => collect($p->items())->map(fn ($u) => self::kandidatRow($u)),
            'meta' => ['page' => $p->currentPage(), 'lastPage' => $p->lastPage(), 'total' => $p->total()],
        ]);
    }

    public static function kandidatQuery(int $courseId, string $term)
    {
        $like = '%'.addcslashes(trim($term), '%_\\').'%';

        return User::where('role_id', 3)->whereNotIn('id', fn ($s) => $s->select('user_id')->from('enrollments')->where('course_id', $courseId))
            ->when(trim($term) !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', $like)->orWhere('nis', 'like', $like)
                ->orWhere(fn ($e) => $e->where('email', 'like', $like)->where('email_is_placeholder', 0))))
            ->with(['sekolah:id,nama_sekolah', 'jenjang:id,nama_jenjang', 'kelas:id,nama'])->orderBy('name')->orderBy('id');
    }

    public static function kandidatRow(User $u): array
    {
        return ['id' => $u->id, 'nama' => $u->name, 'nis' => $u->nis, 'email' => $u->email_is_placeholder ? null : $u->email,
            'sekolah' => $u->sekolah?->nama_sekolah, 'kelas' => trim(($u->jenjang?->nama_jenjang ?? '').' '.($u->kelas?->nama ?? ''))];
    }

    /** POST /admin/kursus/{course}/peserta {user_ids[]} */
    public function store(Request $request, int $course): JsonResponse
    {
        $d = $request->validate(['user_ids' => ['required', 'array', 'min:1', 'max:200'], 'user_ids.*' => ['integer', Rule::exists('users', 'id')->where('role_id', 3)->whereNull('deleted_at')]],
            ['user_ids.required' => 'Pilih minimal satu siswa.', 'user_ids.max' => 'Maksimal 200 siswa sekali tambah.', 'user_ids.*.exists' => 'Ada siswa yang tidak ditemukan. Muat ulang daftar.']);
        $r = $this->layanan->tambah($course, $d['user_ids'], $request->user()->id);

        return response()->json(['ok' => true, 'message' => "{$r['ditambah']} peserta ditambahkan.".($r['dilewati'] ? " {$r['dilewati']} dilewati karena sudah terdaftar." : '')] + $r, 201);
    }

    /** POST /admin/kursus/{course}/peserta/baru {name, email?, password?, nis?, sekolah_id?, jenjang_id?, kelas_id?, paksa?} */
    public function storeBaru(Request $request, int $course, PenggunaResource $pengguna): JsonResponse
    {
        $c = Course::findOrFail($course);
        $rules = $pengguna->rules(null);
        $d = $request->validate(['password' => ['nullable', 'string', 'min:8', 'max:100']] + array_intersect_key($rules, array_flip(['name', 'email', 'nis', 'sekolah_id', 'jenjang_id', 'kelas_id'])),
            AdminResourceController::MESSAGES, $pengguna->labels() + ['nis' => 'NIS']);
        $sekolah = $d['sekolah_id'] ?? $c->sekolah_id;

        // The same name at the same school is almost always the same child
        $kembar = User::where('role_id', 3)->where('name', trim($d['name']))->where('sekolah_id', $sekolah)->first(['id', 'name']);
        if ($kembar && ! $request->boolean('paksa')) {
            return response()->json(['message' => "Sudah ada siswa bernama {$kembar->name} di sekolah ini. Pilih dari daftar siswa, atau lanjutkan jika memang orang lain.", 'code' => 'kembar', 'id' => $kembar->id], 409);
        }
        $password = $d['password'] ?? null ?: Str::password(10, symbols: false);
        $u = DB::transaction(function () use ($d, $c, $sekolah, $password, $pengguna, $request) {
            $u = new User;
            $pengguna->save($u, ['role_id' => 3, 'sekolah_id' => $sekolah, 'jenjang_id' => $d['jenjang_id'] ?? $c->jenjang_id, 'kelas_id' => $d['kelas_id'] ?? $c->kelas_id,
                'password' => $password, 'terverifikasi' => true] + $d, $request);
            $this->layanan->tambah($c->id, [$u->id], $request->user()->id);

            return $u;
        });

        return response()->json(['ok' => true, 'message' => "{$u->name} dibuat dan didaftarkan.", 'id' => $u->id,
            // Shown once so the admin can hand it over; only the hash is stored
            'login' => $u->email_is_placeholder ? null : ['email' => $u->email, 'password' => $password]], 201);
    }

    /** PUT /admin/kursus/{course}/peserta/{user} {status?, nis?, kelas_id?} */
    public function update(Request $request, int $course, int $user): JsonResponse
    {
        $d = $request->validate(['status' => ['sometimes', 'required', 'in:aktif,tidak_aktif'], 'kelas_id' => ['sometimes', 'nullable', 'integer', 'exists:kelas,id'],
            'nis' => ['sometimes', 'nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9.\/-]+$/']],
            ['status.in' => 'Status tidak valid.', 'nis.regex' => 'NIS hanya huruf, angka, titik, "/" dan "-".', 'exists' => 'Kelas tidak ditemukan.']);
        DB::transaction(function () use ($d, $course, $user) {
            $c = Course::lockForUpdate()->findOrFail($course);
            $e = Enrollment::with('user')->where('course_id', $c->id)->where('user_id', $user)->firstOrFail();
            if (($d['status'] ?? null) === 'aktif' && $e->status !== 'aktif') {
                PesertaKursusService::pastikanMuat($c, 1);
            }
            Enrollment::whereKey($e->id)->update(array_intersect_key($d, ['status' => 1, 'kelas_id' => 1]) + ['updated_at' => now()]);
            if (array_key_exists('nis', $d)) {
                $e->user->forceFill(['nis' => $d['nis']])->save();
            }
        });

        return response()->json(['ok' => true, 'message' => 'Data peserta disimpan.']);
    }

    /** DELETE /admin/kursus/{course}/peserta/{user} : attendance and scores stay */
    public function destroy(int $course, int $user): JsonResponse
    {
        $e = Enrollment::with('user:id,name')->where('course_id', $course)->where('user_id', $user)->firstOrFail();
        DB::transaction(function () use ($e) {
            // attendances.enrollment_id cascades on delete: without this the history would be gone
            DB::table('attendances')->where('enrollment_id', $e->id)->update(['enrollment_id' => null]);
            Enrollment::whereKey($e->id)->delete();
        });

        return response()->json(['ok' => true, 'message' => ($e->user?->name ?? 'Peserta').' dikeluarkan dari kursus. Riwayat absensi dan nilainya tetap tersimpan.']);
    }

    /** GET /admin/kursus/{course}/project */
    public function project(int $course): JsonResponse
    {
        return response()->json(Project::with('user:id,name')->where('course_id', $course)->latest('updated_at')->limit(200)->get()->map(fn ($p) => [
            'id' => $p->id, 'judul' => $p->title, 'peserta' => $p->user?->name, 'link' => $p->link_scratch, 'diubah' => $this->tgl($p->updated_at, 'd M Y H:i'),
        ]));
    }

    /** GET /admin/pengajuan-peserta?status&course_id&page */
    public function pengajuan(Request $request): JsonResponse
    {
        $f = $request->validate(['status' => 'nullable|in:PENDING,APPROVED,REJECTED', 'course_id' => 'nullable|integer']);
        $p = EnrollmentRequest::with(['user:id,name,nis', 'course:id,nama_kelas,jumlah_peserta', 'sekolah:id,nama_sekolah', 'pengaju:id,name'])
            ->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))->when($f['course_id'] ?? null, fn ($q, $c) => $q->where('course_id', $c))
            ->latest('id')->paginate(Tabel::PER_HALAMAN);
        $kapasitas = collect($p->items())->pluck('course')->filter()->unique('id')->mapWithKeys(fn ($c) => [$c->id => PesertaKursusService::kapasitas($c)]);

        return response()->json([
            'data' => collect($p->items())->map(fn ($r) => [
                'id' => $r->id, 'nama' => $r->user?->name, 'nis' => $r->user?->nis, 'kursus' => $r->course?->nama_kelas, 'courseId' => $r->course_id,
                'kapasitas' => $kapasitas[$r->course_id] ?? null, 'sekolah' => $r->sekolah?->nama_sekolah, 'pengaju' => $r->pengaju?->name,
                'status' => $r->status, 'catatan' => $r->catatan, 'alasan' => $r->alasan, 'tanggal' => $this->tgl($r->created_at, 'd M Y H:i'),
            ]),
            'meta' => ['page' => $p->currentPage(), 'lastPage' => $p->lastPage(), 'total' => $p->total()],
            'pending' => EnrollmentRequest::pending()->count(),
        ]);
    }

    /** POST /admin/pengajuan-peserta/proses {ids[], aksi: setujui|tolak, alasan?} */
    public function proses(Request $request): JsonResponse
    {
        $d = $request->validate(['ids' => 'required|array|min:1|max:200', 'ids.*' => 'integer', 'aksi' => 'required|in:setujui,tolak', 'alasan' => 'nullable|required_if:aksi,tolak|string|max:500'],
            ['ids.required' => 'Pilih minimal satu pengajuan.', 'alasan.required_if' => 'Tulis alasan penolakan.', 'alasan.max' => 'Alasan maksimal 500 karakter.']);
        $admin = $request->user()->id;
        $n = DB::transaction(function () use ($d, $admin) {
            $rows = EnrollmentRequest::pending()->whereIn('id', $d['ids'])->lockForUpdate()->get();
            abort_if($rows->isEmpty(), 409, 'Pengajuan ini sudah diproses.');
            if ($d['aksi'] === 'setujui') {
                $rows->groupBy('course_id')->each(fn ($g, $course) => $this->layanan->tambah($course, $g->pluck('user_id')->all(), $admin));
            }
            EnrollmentRequest::whereIn('id', $rows->pluck('id'))->update(['status' => $d['aksi'] === 'setujui' ? 'APPROVED' : 'REJECTED',
                'alasan' => $d['aksi'] === 'tolak' ? $d['alasan'] : null, 'reviewed_by' => $admin, 'reviewed_at' => now()]);

            return $rows->count();
        });

        return response()->json(['ok' => true, 'message' => $d['aksi'] === 'setujui' ? "{$n} pengajuan disetujui dan siswa didaftarkan." : "{$n} pengajuan ditolak."]);
    }
}
