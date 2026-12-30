<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Admin\EraportBatchController;
use App\Http\Controllers\Admin\InfografisController;
use App\Http\Controllers\Admin\SemesterPromotionController;
use App\Http\Controllers\Admin\SemesterSnapshotController;
use App\Http\Controllers\Api\Concerns\BuildsScoreRecap;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Course;
use App\Models\EraportBatch;
use App\Models\EraportEntry;
use App\Models\EraportTemplate;
use App\Models\HelpdeskMessage;
use App\Models\HelpdeskTicket;
use App\Models\Meeting;
use App\Models\SchoolDocument;
use App\Models\Score;
use App\Models\Sekolah;
use App\Models\Semester;
use App\Models\User;
use App\Services\KelayakanService;
use App\Support\Tabel;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Admin SPA actions that are not plain table CRUD (AdminResourceController covers those).
 *
 * Modules with heavy legacy logic (kenaikan/pemindahan semester, infografis, e-raport batches)
 * call the existing Blade controllers and turn their redirect + session flash, or view data,
 * into JSON, so the rules stay in one place.
 */
class AdminActionController extends Controller
{
    use BuildsScoreRecap;

    // ================================================================ helpers

    private static function tgl($v, string $format = 'd M Y'): ?string
    {
        if (! $v) {
            return null;
        }
        try {
            return Carbon::parse($v)->locale('id')->translatedFormat($format);
        } catch (\Throwable) {
            return (string) $v;
        }
    }

    /**
     * Run a legacy controller action that answers with redirect()->with(...). Returns the flash
     * values (success, error and the extra keys) and removes them from the session.
     */
    private function bridge(Request $request, callable $call, array $keys = []): array
    {
        $response = $call();
        $session = $request->session();
        $out = ['success' => $session->pull('success'), 'error' => $session->pull('error')];
        foreach ($keys as $k) {
            $out[$k] = $session->pull($k);
        }

        return [$response, $out];
    }

    /** JSON for a bridged action: 422 when the legacy action flashed an error. */
    private function bridgeJson(array $flash, array $extra = []): JsonResponse
    {
        if ($flash['error']) {
            return response()->json(['message' => $flash['error']] + $extra, 422);
        }

        return response()->json(['ok' => true, 'message' => $flash['success'] ?? 'Selesai.'] + $extra);
    }

    /** A legacy download either streams a file or redirects back with an error. */
    private function passFile(Request $request, callable $call)
    {
        [$response, $flash] = $this->bridge($request, $call);
        if ($response instanceof RedirectResponse) {
            return response()->json(['message' => $flash['error'] ?? 'File tidak tersedia.'], 422);
        }

        return $response;
    }

    private function semesterOptions()
    {
        return Semester::orderByDesc('id')->get()->map(fn ($s) => [
            'value' => $s->id,
            'label' => trim($s->name.' '.$s->year).($s->is_active ? ' (aktif)' : ''),
            'aktif' => (bool) $s->is_active,
            'punyaTanggal' => (bool) ($s->start_date && $s->end_date),
        ]);
    }

    private function sekolahOptions()
    {
        return Sekolah::orderBy('nama_sekolah')->get(['id', 'nama_sekolah'])
            ->map(fn ($s) => ['value' => $s->id, 'label' => $s->nama_sekolah]);
    }

    // ================================================================ lookups

    /** GET /admin/lookup/users?role=3&q= : user picker for forms (max 20). */
    public function lookupUsers(Request $request): JsonResponse
    {
        $q = User::query()->select('id', 'name', 'email', 'email_is_placeholder', 'role_id', 'sekolah_id')->with('sekolah:id,nama_sekolah');
        if ($request->filled('role')) {
            $q->where('role_id', (int) $request->role);
        }
        $term = trim((string) $request->query('q', ''));
        if ($term !== '') {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"));
        }

        return response()->json($q->orderBy('name')->limit(20)->get()->map(fn ($u) => [
            'value' => $u->id,
            'label' => $u->name,
            'hint' => trim(($u->sekolah?->nama_sekolah ?? '').($u->email_is_placeholder ? '' : ' · '.$u->email), ' ·'),
        ]));
    }

    // ================================================================ dokumen sekolah

    /** GET /admin/dokumen-sekolah/{id}/download */
    public function downloadDokumen(int $id)
    {
        $doc = SchoolDocument::findOrFail($id);
        abort_unless($doc->file_path && Storage::disk('public')->exists($doc->file_path), 404, 'File tidak ditemukan atau sudah dihapus.');

        return Storage::disk('public')->download($doc->file_path, $doc->file_name);
    }

    // ================================================================ kegiatan: peserta

    /** GET /admin/kegiatan/{id}/peserta */
    public function kegiatanPeserta(int $id): JsonResponse
    {
        $a = Activity::whereNull('deleted_at')->findOrFail($id);
        $rows = $a->users()->with('sekolah:id,nama_sekolah')->orderBy('name')->get();

        return response()->json([
            'kegiatan' => ['id' => $a->id, 'nama' => $a->nama_kegiatan, 'kuota' => (int) $a->jumlah_peserta, 'jenjang_id' => $a->jenjang_id],
            'peserta' => $rows->map(fn ($u) => [
                'id' => $u->id,
                'nama' => $u->name,
                'sekolah' => $u->sekolah?->nama_sekolah,
                'status' => $u->pivot->status,
                'terdaftar' => self::tgl($u->pivot->tanggal_daftar),
            ])->values(),
        ]);
    }

    /** GET /admin/kegiatan/{id}/kandidat?q= : participants (role 3) of the same jenjang not yet added. */
    public function kegiatanKandidat(Request $request, int $id): JsonResponse
    {
        $a = Activity::whereNull('deleted_at')->findOrFail($id);
        $q = User::query()->where('role_id', 3)->whereNotIn('id', $a->users()->pluck('users.id'))->with('sekolah:id,nama_sekolah');
        if ($a->jenjang_id && ! $request->boolean('semua_jenjang')) {
            $q->where('jenjang_id', $a->jenjang_id);
        }
        $term = trim((string) $request->query('q', ''));
        if ($term !== '') {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"));
        }

        return response()->json($q->orderBy('name')->limit(50)->get()->map(fn ($u) => [
            'id' => $u->id, 'nama' => $u->name, 'sekolah' => $u->sekolah?->nama_sekolah,
        ]));
    }

    /** POST /admin/kegiatan/{id}/peserta {user_ids: []} (same pivot values as ActivityController@storeParticipants) */
    public function kegiatanTambahPeserta(Request $request, int $id): JsonResponse
    {
        $a = Activity::whereNull('deleted_at')->findOrFail($id);
        $data = $request->validate(
            ['user_ids' => ['required', 'array', 'min:1'], 'user_ids.*' => ['integer', Rule::exists('users', 'id')->where('role_id', 3)]],
            ['user_ids.required' => 'Pilih minimal satu peserta.', 'user_ids.*.exists' => 'Peserta yang dipilih tidak valid.']
        );

        $ids = collect($data['user_ids'])->map(fn ($v) => (int) $v)->unique();
        $current = $a->users()->pluck('users.id');
        $new = $ids->diff($current);
        if ((int) $a->jumlah_peserta > 0 && $current->count() + $new->count() > (int) $a->jumlah_peserta) {
            return response()->json(['message' => 'Kuota kegiatan tidak cukup: sisa '.max(0, $a->jumlah_peserta - $current->count()).' kursi.'], 422);
        }

        $now = now();
        $a->users()->syncWithoutDetaching($new->mapWithKeys(fn ($uid) => [$uid => [
            'tanggal_daftar' => $now, 'tanggal_mulai' => $now, 'status' => 'Aktif', 'created_at' => $now, 'updated_at' => $now,
        ]])->all());

        return response()->json(['ok' => true, 'message' => $new->count().' peserta ditambahkan.']);
    }

    /** DELETE /admin/kegiatan/{id}/peserta/{user} */
    public function kegiatanHapusPeserta(int $id, int $user): JsonResponse
    {
        $a = Activity::whereNull('deleted_at')->findOrFail($id);
        abort_unless($a->users()->where('users.id', $user)->exists(), 404, 'Peserta tidak terdaftar di kegiatan ini.');
        $a->users()->detach($user);

        return response()->json(['ok' => true, 'message' => 'Peserta dihapus dari kegiatan.']);
    }

    // ================================================================ helpdesk

    private function ticketJson(HelpdeskTicket $t): array
    {
        $t->load(['user:id,name,email,email_is_placeholder', 'messages' => fn ($m) => $m->orderBy('created_at')->orderBy('id'), 'messages.user:id,name']);

        return [
            'id' => $t->id,
            'subject' => $t->subject,
            'status' => $t->status,
            'pengirim' => $t->user?->name ?? $t->guest_name ?? 'Tamu',
            'kontak' => $t->user ? ($t->user->email_is_placeholder ? null : $t->user->email) : ($t->guest_email ?? $t->guest_phone),
            'dibuat' => self::tgl($t->created_at, 'd M Y H:i'),
            'ditutup' => self::tgl($t->closed_at, 'd M Y H:i'),
            'pesan' => $t->messages->map(fn ($m) => [
                'id' => $m->id,
                'admin' => $m->sender_type === 'admin',
                'nama' => $m->sender_type === 'admin' ? ($m->user?->name ?? 'Admin') : ($m->user?->name ?? $m->guest_name ?? 'Tamu'),
                'isi' => (string) $m->message,
                'waktu' => self::tgl($m->created_at, 'd M Y H:i'),
            ])->values(),
        ];
    }

    /** GET /admin/helpdesk/{id} */
    public function helpdeskShow(int $id): JsonResponse
    {
        return response()->json($this->ticketJson(HelpdeskTicket::findOrFail($id)));
    }

    /** POST /admin/helpdesk/{id}/balas {message} (same as HelpdeskMessageController@store for admin) */
    public function helpdeskBalas(Request $request, int $id): JsonResponse
    {
        $t = HelpdeskTicket::findOrFail($id);
        $data = $request->validate(['message' => ['required', 'string', 'max:5000']], ['message.required' => 'Pesan balasan wajib diisi.', 'message.max' => 'Pesan maksimal 5000 karakter.']);

        HelpdeskMessage::create(['ticket_id' => $t->id, 'user_id' => $request->user()->id, 'sender_type' => 'admin', 'message' => $data['message']]);
        $t->touch();

        return response()->json(['ok' => true, 'message' => 'Balasan terkirim.', 'ticket' => $this->ticketJson($t->fresh())]);
    }

    /** POST /admin/helpdesk/{id}/tutup */
    public function helpdeskTutup(int $id): JsonResponse
    {
        $t = HelpdeskTicket::findOrFail($id);
        $t->forceFill(['status' => 'closed', 'closed_at' => now()])->save();

        return response()->json(['ok' => true, 'message' => 'Tiket ditutup.', 'ticket' => $this->ticketJson($t->fresh())]);
    }

    /** POST /admin/helpdesk/{id}/buka */
    public function helpdeskBuka(int $id): JsonResponse
    {
        $t = HelpdeskTicket::findOrFail($id);
        $t->forceFill(['status' => 'open', 'closed_at' => null])->save();

        return response()->json(['ok' => true, 'message' => 'Tiket dibuka kembali.', 'ticket' => $this->ticketJson($t->fresh())]);
    }

    // ================================================================ mentor notes (read-only)

    /** GET /admin/mentor-notes?q=&page= : courses that have at least one note (AdminMentorNoteController@index) */
    public function mentorNotes(Request $request): JsonResponse
    {
        $q = Course::query()->with(['mentor:id,name', 'sekolah:id,nama_sekolah'])
            ->whereHas('meetings', fn ($m) => $m->whereHas('note'))
            ->withCount(['meetings', 'meetings as catatan_count' => fn ($m) => $m->whereHas('note')]);
        $term = trim((string) $request->query('q', ''));
        if ($term !== '') {
            $q->where(fn ($w) => $w->where('nama_kelas', 'like', "%{$term}%")->orWhereHas('mentor', fn ($u) => $u->where('name', 'like', "%{$term}%")));
        }
        $p = $q->latest()->paginate(Tabel::PER_HALAMAN)->withQueryString();

        return response()->json([
            'data' => collect($p->items())->map(fn ($c) => [
                'id' => $c->id,
                'nama' => $c->nama_kelas,
                'mentor' => $c->mentor?->name,
                'sekolah' => $c->sekolah?->nama_sekolah,
                'pertemuan' => $c->meetings_count,
                'catatan' => $c->catatan_count,
                'status' => $c->status,
            ])->values(),
            'meta' => ['page' => $p->currentPage(), 'lastPage' => $p->lastPage(), 'total' => $p->total()],
        ]);
    }

    /** GET /admin/mentor-notes/{course} : meetings with their note */
    public function mentorNotesKursus(int $course): JsonResponse
    {
        $c = Course::with(['mentor:id,name', 'kategori:id,nama_kategori', 'jenjang:id,nama_jenjang', 'sekolah:id,nama_sekolah'])->findOrFail($course);
        $meetings = Meeting::with('note')->where('course_id', $c->id)->orderBy('pertemuan')->get();
        $fields = ['materi' => 'Materi', 'project' => 'Project', 'sikap_siswa' => 'Sikap siswa', 'hambatan' => 'Hambatan',
            'solusi' => 'Solusi', 'masukan' => 'Masukan', 'lain_lain' => 'Lain-lain'];

        return response()->json([
            'kursus' => ['id' => $c->id, 'nama' => $c->nama_kelas, 'mentor' => $c->mentor?->name, 'kategori' => $c->kategori?->nama_kategori,
                'jenjang' => $c->jenjang?->nama_jenjang, 'sekolah' => $c->sekolah?->nama_sekolah],
            'pertemuan' => $meetings->map(fn ($m) => [
                'id' => $m->id,
                'pertemuan' => $m->pertemuan,
                'judul' => $m->judul,
                'tanggal' => self::tgl($m->tanggal_pelaksanaan),
                'catatan' => $m->note ? collect($fields)->map(fn ($label, $k) => ['label' => $label, 'isi' => $m->note->{$k}])
                    ->filter(fn ($x) => filled($x['isi']))->values() : null,
                'diperbarui' => $m->note ? self::tgl($m->note->updated_at, 'd M Y H:i') : null,
            ])->values(),
        ]);
    }

    // ================================================================ laporan nilai

    /** GET /admin/laporan-nilai?q=&sekolah_id=&page= (ReportController@nilaiIndex + counts) */
    public function laporanNilai(Request $request): JsonResponse
    {
        $scoreCount = Score::query()->selectRaw('COUNT(*)')->join('meetings', 'meetings.id', '=', 'scores.meeting_id')
            ->whereColumn('meetings.course_id', 'courses.id')->whereNull('scores.deleted_at');
        $q = Course::query()->with(['sekolah:id,nama_sekolah', 'kategori:id,nama_kategori', 'mentor:id,name'])
            ->withCount(['enrollments', 'meetings'])->addSelect(['courses.*', 'nilai_count' => $scoreCount]);

        $term = trim((string) $request->query('q', ''));
        if ($term !== '') {
            $q->where(fn ($w) => $w->where('nama_kelas', 'like', "%{$term}%")->orWhereHas('sekolah', fn ($s) => $s->where('nama_sekolah', 'like', "%{$term}%")));
        }
        if ($request->filled('sekolah_id')) {
            $q->where('sekolah_id', (int) $request->sekolah_id);
        }
        if ($request->filled('status')) {
            $q->where('status', $request->status);
        }
        $p = $q->orderByDesc('created_at')->paginate(Tabel::PER_HALAMAN)->withQueryString();

        $out = [
            'data' => collect($p->items())->map(fn ($c) => [
                'id' => $c->id,
                'nama' => $c->nama_kelas,
                'sekolah' => $c->sekolah?->nama_sekolah,
                'kategori' => $c->kategori?->nama_kategori,
                'mentor' => $c->mentor?->name,
                'status' => $c->status,
                'siswa' => $c->enrollments_count,
                'pertemuan' => $c->meetings_count,
                'nilai' => (int) $c->nilai_count,
            ])->values(),
            'meta' => ['page' => $p->currentPage(), 'lastPage' => $p->lastPage(), 'total' => $p->total()],
        ];
        if ($request->boolean('meta')) {
            $out['options'] = ['sekolah' => $this->sekolahOptions()];
        }

        return response()->json($out);
    }

    /** GET /admin/laporan-nilai/{course} */
    public function laporanNilaiShow(int $course): JsonResponse
    {
        $c = Course::findOrFail($course);

        return response()->json($this->recapPayload($c,
            route('api.v1.admin.laporan-nilai.excel', $c->id, false),
            route('api.v1.admin.laporan-nilai.pdf', $c->id, false)));
    }

    public function laporanNilaiExcel(int $course)
    {
        return $this->recapExcel(Course::findOrFail($course));
    }

    public function laporanNilaiPdf(int $course)
    {
        return $this->recapPdf(Course::findOrFail($course));
    }

    /** PUT /admin/laporan-nilai/{course}/nilai {peserta_id, meeting_id, creativity_score, design_score, program_score} (as ReportController@update) */
    public function laporanNilaiSimpan(Request $request, int $course): JsonResponse
    {
        $c = Course::findOrFail($course);
        $score = ['nullable', 'numeric', 'min:0', 'max:100'];
        $data = $request->validate([
            'peserta_id' => ['required', 'integer'],
            'meeting_id' => ['required', 'integer', Rule::exists('meetings', 'id')->where('course_id', $c->id)],
            'creativity_score' => $score, 'design_score' => $score, 'program_score' => $score,
        ], [
            'meeting_id.exists' => 'Pertemuan bukan milik kursus ini.',
            'numeric' => 'Nilai harus berupa angka.', 'min' => 'Nilai minimal 0.', 'max' => 'Nilai maksimal 100.',
        ]);
        abort_unless($c->enrollments()->where('user_id', $data['peserta_id'])->exists(), 422, 'Peserta tidak terdaftar di kursus ini.');

        $vals = collect(['creativity_score', 'program_score', 'design_score'])->mapWithKeys(fn ($k) => [$k => $data[$k] ?? null]);
        $filled = $vals->filter(fn ($v) => $v !== null && $v !== '');
        Score::updateOrCreate(
            ['meeting_id' => $data['meeting_id'], 'peserta_id' => $data['peserta_id']],
            $vals->all() + ['total_score' => $filled->count() ? $filled->avg() : null, 'mentor_id' => $request->user()->id]
        );

        return response()->json(['ok' => true, 'message' => 'Nilai tersimpan.']);
    }

    /** PUT /admin/laporan-nilai/{course}/nilai-massal {nilai: [{peserta_id, meeting_id, creativity_score, design_score, program_score}]} */
    public function laporanNilaiMassal(Request $request, int $course): JsonResponse
    {
        $c = Course::findOrFail($course);
        $score = ['present', 'nullable', 'numeric', 'min:0', 'max:100'];
        $rows = $request->validate([
            'nilai' => ['required', 'array', 'min:1', 'max:3000'],
            'nilai.*.peserta_id' => ['required', 'integer'], 'nilai.*.meeting_id' => ['required', 'integer'],
            'nilai.*.creativity_score' => $score, 'nilai.*.design_score' => $score, 'nilai.*.program_score' => $score,
        ], ['nilai.required' => 'Belum ada nilai yang diubah.', 'numeric' => 'Nilai harus berupa angka.', 'min' => 'Nilai minimal 0.', 'max' => 'Nilai maksimal 100.'])['nilai'];
        $peserta = $c->enrollments()->pluck('user_id')->flip();
        $pertemuan = $c->meetings()->pluck('id')->flip();
        foreach ($rows as $r) {
            abort_unless(isset($peserta[$r['peserta_id']], $pertemuan[$r['meeting_id']]), 422, 'Ada peserta atau pertemuan yang sudah tidak ada di kursus ini. Muat ulang halaman.');
        }
        DB::transaction(function () use ($rows, $request) {
            foreach ($rows as $r) {
                $v = array_intersect_key($r, array_flip(['creativity_score', 'design_score', 'program_score']));
                $isi = array_filter($v, fn ($x) => $x !== null);
                // The unique key also covers a score that was soft-deleted earlier: bring that one back
                $s = Score::withTrashed()->firstOrNew(['meeting_id' => $r['meeting_id'], 'peserta_id' => $r['peserta_id']]);
                if (! $s->exists && ! $isi) {
                    continue;
                }
                $s->fill($v + ['total_score' => $isi ? array_sum($isi) / count($isi) : null, 'mentor_id' => $s->mentor_id ?: $request->user()->id]);
                $s->deleted_at = null;
                $s->save();
            }
        });

        return response()->json(['ok' => true, 'message' => count($rows).' nilai tersimpan.']);
    }

    // ================================================================ kenaikan kelas/semester (bridge)

    /** GET /admin/kenaikan/meta */
    public function kenaikanMeta(Request $request): JsonResponse
    {
        $d = app(SemesterPromotionController::class)->index($request)->getData();

        return response()->json([
            'semester' => $this->semesterOptions(),
            'sekolah' => $this->sekolahOptions(),
            'semesterAktif' => $d['activeSemesterId'],
            'jumlahAktif' => $d['activeCount'],
            'snapshot' => collect($d['snapshotCounts'])->map(fn ($n) => (int) $n),
        ]);
    }

    private function withSekolah(Request $request): void
    {
        $request->merge(['sekolah_id' => $request->input('sekolah_id') ?: null]);
    }

    /** POST /admin/kenaikan/preview {from_semester_id, to_semester_id, sekolah_id} */
    public function kenaikanPreview(Request $request): JsonResponse
    {
        $this->withSekolah($request);
        [, $f] = $this->bridge($request, fn () => app(SemesterPromotionController::class)->preview($request), ['preview']);
        $p = $f['preview'];
        if (! $p) {
            return $this->bridgeJson($f);
        }

        return response()->json(['ok' => true, 'preview' => [
            'total' => $p['total'], 'akanBerubah' => $p['willChange'], 'tanpaPemetaan' => $p['noMapping'],
            'jumlahAsal' => $p['fromCount'], 'jumlahTujuan' => $p['toCount'], 'cakupan' => $p['coveragePct'],
            'baris' => collect($p['rows'])->map(fn ($r) => [
                'user_id' => $r->user_id, 'nama' => $r->user_name, 'sekolah' => $r->sekolah_nama, 'jenjang' => $r->jenjang_nama,
                'kelasLama' => $r->kelas_lama, 'kelasBaru' => $r->kelas_baru, 'berubah' => (int) $r->kelas_baru_id !== (int) $r->kelas_lama_id,
            ])->values(),
            'terpotong' => $p['total'] > count($p['rows']),
        ]]);
    }

    /** POST /admin/kenaikan/run {from/to/sekolah_id, user_ids[], update_users_kelas, mark_graduates} */
    public function kenaikanRun(Request $request): JsonResponse
    {
        $this->withSekolah($request);
        $request->merge([
            'update_users_kelas' => $request->boolean('update_users_kelas') ? '1' : '0',
            'mark_graduates' => $request->boolean('mark_graduates') ? '1' : '0',
        ]);
        [, $f] = $this->bridge($request, fn () => app(SemesterPromotionController::class)->run($request));

        return $this->bridgeJson($f);
    }

    /** POST /admin/kenaikan/aktivasi {semester_id, from_semester_id?, sekolah_id?} */
    public function kenaikanAktivasi(Request $request): JsonResponse
    {
        $this->withSekolah($request);
        $request->merge(['from_semester_id' => $request->input('from_semester_id') ?: null]);
        [, $f] = $this->bridge($request, fn () => app(SemesterPromotionController::class)->activate($request));

        return $this->bridgeJson($f);
    }

    // ================================================================ pemindahan semester (snapshot, bridge)

    /** GET /admin/pemindahan/meta */
    public function pemindahanMeta(): JsonResponse
    {
        return response()->json([
            'semester' => $this->semesterOptions(),
            'sekolah' => $this->sekolahOptions(),
            'semesterAktif' => Semester::where('is_active', 1)->value('id'),
        ]);
    }

    /** POST /admin/pemindahan/cek {semester_id, sekolah_id?} : participants without a snapshot */
    public function pemindahanCek(Request $request): JsonResponse
    {
        $this->withSekolah($request);
        [, $f] = $this->bridge($request, fn () => app(SemesterSnapshotController::class)->check($request), ['snapshot_check']);
        $c = $f['snapshot_check'];
        if (! $c) {
            return $this->bridgeJson($f);
        }

        return response()->json(['ok' => true, 'hasil' => [
            'total' => $c['total_missing'],
            'baris' => collect($c['rows'])->map(fn ($r) => [
                'user_id' => $r->user_id, 'nama' => $r->user_name, 'sekolah' => $r->sekolah_nama,
                'jenjang' => $r->jenjang_nama, 'kelas' => $r->kelas_nama, 'dibuat' => self::tgl($r->created_at),
            ])->values(),
            'terpotong' => $c['total_missing'] > count($c['rows']),
        ]]);
    }

    /** POST /admin/pemindahan/terapkan {semester_id, sekolah_id?, mode: selected|all, user_ids[]} */
    public function pemindahanTerapkan(Request $request): JsonResponse
    {
        $this->withSekolah($request);
        [, $f] = $this->bridge($request, fn () => app(SemesterSnapshotController::class)->apply($request));

        return $this->bridgeJson($f);
    }

    // ================================================================ infografis (bridge)

    /** GET /admin/infografis?semester_id=&sekolah_id=&course_id=&page= */
    public function infografis(Request $request): JsonResponse
    {
        $d = app(InfografisController::class)->index($request)->getData();
        $p = $d['participants'];
        $sem = $d['selectedSemester'];

        return response()->json([
            'options' => [
                'semester' => $this->semesterOptions(),
                'sekolah' => collect($d['schools'])->map(fn ($s) => ['value' => $s->id, 'label' => $s->nama_sekolah])->values(),
                'kursus' => collect($d['courses'])->map(fn ($c) => ['value' => $c->id, 'label' => $c->nama_kelas])->values(),
            ],
            'filter' => ['semester_id' => $d['semesterId'] ?: null, 'sekolah_id' => $d['sekolahId'] ?: null, 'course_id' => $d['courseId'] ?: null],
            'semester' => $sem ? ['label' => trim($sem->name.' '.$sem->year), 'mulai' => self::tgl($sem->start_date), 'selesai' => self::tgl($sem->end_date),
                'punyaTanggal' => (bool) ($sem->start_date && $sem->end_date)] : null,
            'namaSekolah' => $d['selectedSchoolName'],
            'namaKursus' => $d['selectedCourseName'],
            'wajibPilihSekolah' => (bool) $d['mustPickSchoolForAllCourse'],
            'kartu' => $d['cards'],
            'kehadiran' => $d['kehadiran'],
            'tren' => array_values($d['trendCombined'] ?? []),
            'ringkasanKursus' => collect($d['courseSummaryRows'] ?? [])->map(fn ($r) => (array) $r)->values(),
            'peserta' => [
                'data' => collect($p->items())->map(fn ($r) => (array) $r)->values(),
                'meta' => ['page' => $p->currentPage(), 'lastPage' => $p->lastPage(), 'total' => $p->total()],
            ],
            'kursusMeta' => $d['courseMeta'] ? [
                'mentor' => implode(', ', $d['courseMeta']['mentor_names']),
                'mulai' => self::tgl($d['courseMeta']['waktu_mulai']),
                'selesai' => self::tgl($d['courseMeta']['waktu_akhir']),
            ] : null,
            'resume' => [
                'teks' => $d['summaryText'],
                'disetujui' => (bool) $d['summaryApprovedAt'],
                'disetujuiPada' => self::tgl($d['summaryApprovedAt'], 'd M Y H:i'),
                'disetujuiOleh' => $d['summaryApprovedBy'] ? User::whereKey($d['summaryApprovedBy'])->value('name') : null,
            ],
        ]);
    }

    /** GET /admin/infografis/export (PDF, same as the Blade export) */
    public function infografisExport(Request $request)
    {
        return $this->passFile($request, fn () => app(InfografisController::class)->export($request));
    }

    /** POST /admin/infografis/resume/{aksi} aksi: simpan|setujui|batal */
    public function infografisResume(Request $request, string $aksi): JsonResponse
    {
        $method = ['simpan' => 'saveResume', 'setujui' => 'approveResume', 'batal' => 'unapproveResume'][$aksi] ?? null;
        abort_unless($method, 404);
        [, $f] = $this->bridge($request, fn () => app(InfografisController::class)->{$method}($request));

        return $this->bridgeJson($f);
    }

    // ================================================================ e-raport batches (bridge)

    private function batchRow(EraportBatch $b): array
    {
        return [
            'id' => $b->id,
            'kursus' => $b->course?->nama_kelas,
            'course_id' => $b->course_id,
            'template' => $b->template?->name,
            'semester' => $b->semester_label,
            'status' => $b->status,
            'catatan' => $b->notes_admin ?? null,
            'terbit' => self::tgl($b->published_at, 'd M Y H:i'),
            'dibuat' => self::tgl($b->created_at, 'd M Y H:i'),
        ];
    }

    /** GET /admin/eraport/batch?q=&status=&course_id=&kelas_id=&semester_id=&page= */
    public function eraportBatches(Request $request): JsonResponse
    {
        $q = EraportBatch::query()->with(['course:id,nama_kelas', 'template:id,name'])->orderByDesc('id');
        if ($request->filled('course_id')) {
            $q->where('course_id', (int) $request->course_id);
        }
        if ($request->filled('semester_id')) {
            $q->where('semester_id', (int) $request->semester_id);
        }
        if ($request->filled('kelas_id')) {
            $q->whereHas('course', fn ($c) => $c->where('kelas_id', (int) $request->kelas_id));
        }
        if ($request->filled('status')) {
            $q->where('status', $request->status);
        }
        $term = trim((string) $request->query('q', ''));
        if ($term !== '') {
            $q->where(fn ($w) => $w->where('semester_label', 'like', "%{$term}%")->orWhereHas('course', fn ($c) => $c->where('nama_kelas', 'like', "%{$term}%")));
        }
        $p = $q->paginate(Tabel::PER_HALAMAN)->withQueryString();

        return response()->json([
            'data' => collect($p->items())->map(fn ($b) => $this->batchRow($b))->values(),
            'meta' => ['page' => $p->currentPage(), 'lastPage' => $p->lastPage(), 'total' => $p->total()],
            'summary' => EraportBatch::selectRaw('status, COUNT(*) n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    /** GET /admin/eraport/meta : options for the "new batch" form */
    public function eraportMeta(): JsonResponse
    {
        return response()->json([
            'kursus' => Course::orderBy('nama_kelas')->get(['id', 'nama_kelas'])->map(fn ($c) => ['value' => $c->id, 'label' => $c->nama_kelas]),
            'kelas' => DB::table('kelas')->whereIn('id', Course::whereNotNull('kelas_id')->distinct()->pluck('kelas_id'))->orderBy('nama')->get(['id', 'nama'])->map(fn ($k) => ['value' => $k->id, 'label' => $k->nama]),
            'template' => EraportTemplate::orderByDesc('id')->get(['id', 'name', 'is_active'])->map(fn ($t) => ['value' => $t->id, 'label' => $t->name.($t->is_active ? '' : ' (nonaktif)')]),
            'semester' => Semester::orderByDesc('year')->orderByDesc('id')->get()->map(fn ($s) => ['value' => $s->id, 'label' => trim($s->name.' '.$s->year).($s->is_active ? ' (aktif)' : '')]),
        ]);
    }

    /** POST /admin/eraport/batch {course_id, template_id, semester_id, notes} */
    public function eraportBuat(Request $request): JsonResponse
    {
        $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'template_id' => ['required', 'integer', 'exists:eraport_templates,id'],
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'required' => ':attribute wajib dipilih.', 'exists' => ':attribute tidak ditemukan.', 'max' => 'Catatan maksimal 1000 karakter.',
        ], ['course_id' => 'Kursus', 'template_id' => 'Template', 'semester_id' => 'Semester', 'notes' => 'Catatan']);

        $before = EraportBatch::max('id') ?? 0;
        [, $f] = $this->bridge($request, fn () => app(EraportBatchController::class)->store($request));
        $batch = EraportBatch::where('id', '>', $before)->where('created_by', $request->user()->id)->orderByDesc('id')->first();

        return $this->bridgeJson($f, ['id' => $batch?->id]);
    }

    /** GET /admin/eraport/batch/{id}?page= : batch, validation summary and entries */
    public function eraportShow(Request $request, int $id): JsonResponse
    {
        $batch = EraportBatch::findOrFail($id);
        $d = app(EraportBatchController::class)->show($batch)->getData();
        $entries = $d['entries'];
        $orang = User::withTrashed()->with(['sekolah:id,nama_sekolah,npsn', 'jenjang:id,nama_jenjang', 'kelas:id,nama'])
            ->whereIn('id', collect($entries->items())->pluck('user_id')->merge(collect($entries->items())->pluck('mentor_id'))->filter()->unique())
            ->get(['id', 'name', 'nis', 'sekolah_id', 'jenjang_id', 'kelas_id'])->keyBy('id');
        $names = $orang->pluck('name', 'id');
        $map = $d['eraportMap'];
        $s = $d['summary'];
        $kelayakan = function (EraportEntry $e) use ($s) {
            $n = $e->hadir_count + $e->sakit_count + $e->izin_count + $e->alpha_count;

            return KelayakanService::nilai((int) $e->hadir_count, $n, $e->manual_at ? $n : (int) ($s['total_meetings'] ?? 0), $e->avg_project_score === null ? null : (float) $e->avg_project_score);
        };

        return response()->json([
            'batch' => $this->batchRow($d['batch']),
            'ringkasan' => [
                'peserta' => $s['total_participants'] ?? 0,
                'pertemuan' => $s['total_meetings'] ?? 0,
                'nilaiKosong' => $s['missing_scores_count'] ?? 0,
                'absensiKosong' => $s['missing_attendance_count'] ?? 0,
                'nilaiKosongNama' => collect($s['missing_scores_user_ids'] ?? [])->take(50)->map(fn ($uid) => User::whereKey($uid)->value('name') ?? '#'.$uid)->values(),
            ],
            'entri' => collect($entries->items())->map(fn (EraportEntry $e) => [
                'id' => $e->id,
                'nama' => $names[$e->user_id] ?? '#'.$e->user_id,
                'mentor' => $names[$e->mentor_id] ?? null,
                'nis' => $orang->get($e->user_id)?->nis,
                'sekolah' => $orang->get($e->user_id)?->sekolah?->nama_sekolah,
                'npsn' => $orang->get($e->user_id)?->sekolah?->npsn,
                'kelas' => trim(($orang->get($e->user_id)?->jenjang?->nama_jenjang ?? '').' '.($orang->get($e->user_id)?->kelas?->nama ?? '')) ?: null,
                'lampiran' => $e->lampiran_nama,
                'nilaiProject' => $e->avg_project_score !== null ? (float) $e->avg_project_score : null,
                'logika' => trim(($e->logic_score === null ? '' : (float) $e->logic_score).' '.($e->logic_predicate ?? '')) ?: null,
                'kreativitas' => trim(($e->creativity_score === null ? '' : (float) $e->creativity_score).' '.($e->creativity_predicate ?? '')) ?: null,
                'hadir' => (int) $e->hadir_count, 'sakit' => (int) $e->sakit_count, 'izin' => (int) $e->izin_count, 'alpha' => (int) $e->alpha_count,
                'catatan' => $e->mentor_note,
                'manual' => (bool) $e->manual_at,
                'kelayakan' => $kelayakan($e),
                'terkunci' => (bool) $e->locked_at,
                'pdf' => (bool) ($map[$e->user_id]->pdf_path ?? null),
                'pdfUrl' => $batch->status === 'PUBLISHED' || ($map[$e->user_id]->status ?? null) === 'PUBLISHED' ? route('api.v1.admin.eraport.entry-pdf', [$id, $e->id], false) : null,
            ])->values(),
            'meta' => ['page' => $entries->currentPage(), 'lastPage' => $entries->lastPage(), 'total' => $entries->total()],
            'zipUrl' => $batch->status === 'PUBLISHED' ? route('api.v1.admin.eraport.zip', $id, false) : null,
        ]);
    }

    /** POST /admin/eraport/batch/{id}/{aksi} aksi: validasi|publish|reopen */
    public function eraportAksi(Request $request, int $id, string $aksi): JsonResponse
    {
        $batch = EraportBatch::findOrFail($id);
        $ctrl = app(EraportBatchController::class);
        $extra = [];

        if ($aksi === 'validasi') {
            if ($batch->status === 'PUBLISHED') {
                return response()->json(['message' => 'Batch sudah terbit. Buka kembali (reopen) dulu jika ingin revisi.'], 422);
            }
            [, $f] = $this->bridge($request, fn () => $ctrl->validateBatch($batch), ['validate_result']);
            $v = $f['validate_result'];
            if ($v) {
                $extra['hasil'] = ['status' => $v['batch_status'], 'kurang' => $v['missing_count']];
            }
        } elseif ($aksi === 'publish') {
            if ($batch->status === 'PUBLISHED') {
                return response()->json(['message' => 'Batch sudah terbit.'], 422);
            }
            [, $f] = $this->bridge($request, fn () => $ctrl->publish($batch));
        } elseif ($aksi === 'reopen') {
            [, $f] = $this->bridge($request, fn () => $ctrl->reopen($batch));
        } else {
            abort(404);
        }

        return $this->bridgeJson($f, $extra + ['status' => $batch->fresh()->status]);
    }

    /** GET /admin/eraport/batch/{id}/zip */
    public function eraportZip(Request $request, int $id)
    {
        $batch = EraportBatch::findOrFail($id);

        return $this->passFile($request, fn () => app(EraportBatchController::class)->exportZip($batch));
    }

    /** GET /admin/eraport/batch/{id}/entry/{entry}/pdf */
    public function eraportEntryPdf(Request $request, int $id, int $entry)
    {
        $batch = EraportBatch::findOrFail($id);
        $e = EraportEntry::where('batch_id', $batch->id)->findOrFail($entry);

        return $this->passFile($request, fn () => app(EraportBatchController::class)->downloadEntryPdf($batch, $e));
    }
}
