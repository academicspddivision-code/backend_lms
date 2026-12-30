<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Admin\EraportBatchController;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Eraport;
use App\Models\EraportBatch;
use App\Models\EraportEntry;
use App\Models\EraportTemplate;
use App\Models\Semester;
use App\Models\User;
use App\Support\Tabel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Admin: fill the rapor sheet of one student (course + semester) and publish it on its own.
 * It uses the same batch/entry/rapor rows as "Batch rapor"; a missing batch is made on the first save.
 */
class RaporSiswaController extends Controller
{
    private const TEKS = ['kelas_label', 'sekolah_label', 'program_label', 'platform', 'category', 'mentor_note'];

    private const ABSEN = ['hadir_count', 'sakit_count', 'izin_count', 'alpha_count'];

    private function semester(Request $request): Semester
    {
        return $request->filled('semester_id') ? Semester::findOrFail((int) $request->semester_id)
            : (Semester::where('is_active', 1)->orderByDesc('id')->first() ?? Semester::orderByDesc('year')->orderByDesc('id')->firstOrFail());
    }

    /** Batches of the semester, each with the state of one student's rapor (terbit | draf). */
    private function status(int $semester, ?int $user = null, ?int $course = null): Collection
    {
        return DB::table('eraport_entries as e')->join('eraport_batches as b', 'b.id', '=', 'e.batch_id')
            ->leftJoin('eraports as r', fn ($j) => $j->on('r.batch_id', '=', 'e.batch_id')->on('r.user_id', '=', 'e.user_id')->where('r.status', Eraport::STATUS_PUBLISHED))
            ->where('b.semester_id', $semester)
            ->where(fn ($q) => $q->whereNotNull('r.id')->orWhereNotNull('e.manual_at'))
            ->when($user, fn ($q) => $q->where('e.user_id', $user))->when($course, fn ($q) => $q->where('b.course_id', $course))
            ->orderByRaw('r.id IS NOT NULL')->orderBy('b.id') // the last one wins: published first, then newest
            ->get(['e.id as entry_id', 'e.batch_id', 'e.user_id', 'b.course_id', 'r.id as rapor_id', 'r.report_number', 'r.published_at'])
            ->keyBy(fn ($x) => $x->user_id.'-'.$x->course_id);
    }

    /** GET /admin/eraport/siswa/meta: filter options and suggestions */
    public function meta(): JsonResponse
    {
        $opsi = fn ($rows, $l) => $rows->map(fn ($r) => ['value' => $r->id, 'label' => $r->{$l}])->values();
        $aktif = DB::table('enrollments')->where('status', 'aktif');
        $saran = fn ($k, array $awal) => collect($awal)->merge(EraportEntry::whereNotNull($k)->distinct()->limit(50)->pluck($k))
            ->filter()->unique(fn ($v) => mb_strtolower($v))->values();

        return response()->json([
            'semester' => Semester::orderByDesc('year')->orderByDesc('id')->get()->map(fn ($s) => ['value' => $s->id, 'label' => trim($s->name.' '.$s->year), 'aktif' => (bool) $s->is_active]),
            'sekolah' => $opsi(DB::table('sekolah')->whereIn('id', User::whereIn('id', (clone $aktif)->select('user_id'))->whereNotNull('sekolah_id')->select('sekolah_id'))->orderBy('nama_sekolah')->get(['id', 'nama_sekolah']), 'nama_sekolah'),
            // The master data has classes with the same name: one option per name
            'kelas' => DB::table('kelas')->whereIn('id', User::whereIn('id', (clone $aktif)->select('user_id'))->whereNotNull('kelas_id')->select('kelas_id'))->pluck('nama')
                ->map(fn ($n) => trim($n))->unique(fn ($n) => mb_strtolower($n))->sort(SORT_NATURAL | SORT_FLAG_CASE)->map(fn ($n) => ['value' => $n, 'label' => $n])->values(),
            'kursus' => $opsi(Course::whereIn('id', (clone $aktif)->select('course_id'))->orderBy('nama_kelas')->get(['id', 'nama_kelas']), 'nama_kelas'),
            'saran' => [
                'platform' => $saran('platform', ['Scratch']),
                'category' => $saran('category', ['Animasi & Game 2D']),
                'program_label' => $saran('program_label', ['Ekstrakurikuler CodingMu', 'Intrakurikuler CodingMu']),
            ],
        ]);
    }

    /** GET /admin/eraport/siswa?semester_id=&sekolah_id=&kelas=&course_id=&status=&q=&page= */
    public function index(Request $request): JsonResponse
    {
        $smt = $this->semester($request);
        $status = $this->status($smt->id);
        $q = DB::table('enrollments as e')->join('users as u', 'u.id', '=', 'e.user_id')->join('courses as c', 'c.id', '=', 'e.course_id')
            ->leftJoin('sekolah as s', 's.id', '=', 'u.sekolah_id')->leftJoin('kelas as k', 'k.id', '=', 'u.kelas_id')
            ->where('e.status', 'aktif')->where('u.role_id', 3)->whereNull('u.deleted_at')->whereNull('c.deleted_at')
            ->where(fn ($w) => $w->whereNull('c.semester_id')->orWhere('c.semester_id', $smt->id));
        $request->filled('sekolah_id') && $q->where('u.sekolah_id', (int) $request->sekolah_id);
        $request->filled('kelas') && $q->where('k.nama', $request->kelas);
        $request->filled('course_id') && $q->where('e.course_id', (int) $request->course_id);
        if (($term = trim((string) $request->query('q', ''))) !== '') {
            $q->where(fn ($w) => $w->where('u.name', 'like', "%{$term}%")->orWhere('u.nis', 'like', "%{$term}%"));
        }

        $terbit = "EXISTS (SELECT 1 FROM eraports r JOIN eraport_batches b ON b.id = r.batch_id WHERE r.user_id = e.user_id AND b.course_id = e.course_id AND b.semester_id = ? AND r.status = 'PUBLISHED')";
        $draf = 'EXISTS (SELECT 1 FROM eraport_entries x JOIN eraport_batches b ON b.id = x.batch_id WHERE x.user_id = e.user_id AND b.course_id = e.course_id AND b.semester_id = ? AND x.manual_at IS NOT NULL)';
        $hitung = (clone $q)->selectRaw("COUNT(*) total, SUM({$terbit}) terbit, SUM(NOT {$terbit} AND {$draf}) draf", [$smt->id, $smt->id, $smt->id])->first();
        match ($request->query('status')) {
            'terbit' => $q->whereRaw($terbit, [$smt->id]),
            'draf' => $q->whereRaw("NOT {$terbit} AND {$draf}", [$smt->id, $smt->id]),
            'belum' => $q->whereRaw("NOT {$terbit} AND NOT {$draf}", [$smt->id, $smt->id]),
            default => null,
        };
        $p = $q->orderBy('u.name')->orderBy('e.id')
            ->select('u.id as uid', 'u.name', 'u.nis', 's.nama_sekolah', 'k.nama as kelas', 'c.id as cid', 'c.nama_kelas')->paginate(Tabel::PER_HALAMAN);

        return response()->json([
            'semester' => ['id' => $smt->id, 'label' => trim($smt->name.' '.$smt->year)],
            'ringkasan' => ['total' => (int) $hitung->total, 'terbit' => (int) $hitung->terbit, 'draf' => (int) $hitung->draf, 'belum' => (int) $hitung->total - (int) $hitung->terbit - (int) $hitung->draf],
            'data' => collect($p->items())->map(function ($r) use ($status) {
                $s = $status[$r->uid.'-'.$r->cid] ?? null;

                return [
                    'userId' => $r->uid, 'nama' => $r->name, 'nis' => $r->nis, 'sekolah' => $r->nama_sekolah, 'kelas' => $r->kelas,
                    'courseId' => $r->cid, 'kursus' => $r->nama_kelas,
                    'status' => ! $s ? 'belum' : ($s->rapor_id ? 'terbit' : 'draf'),
                    'nomor' => $s->report_number ?? null, 'batchId' => $s->batch_id ?? null, 'entryId' => $s->entry_id ?? null,
                ];
            })->values(),
            'meta' => ['page' => $p->currentPage(), 'lastPage' => $p->lastPage(), 'total' => $p->total()],
        ]);
    }

    /** The batch and entry this student's rapor lives in; both may not exist yet. */
    private function cari(int $user, int $course, int $semester): array
    {
        $s = $this->status($semester, $user, $course)->first();
        if ($s) {
            return [EraportBatch::findOrFail($s->batch_id), EraportEntry::findOrFail($s->entry_id)];
        }
        $b = EraportBatch::where('course_id', $course)->where('semester_id', $semester)->latest('id')->first();

        return [$b, $b ? EraportEntry::where('batch_id', $b->id)->where('user_id', $user)->first() : null];
    }

    private function siswa(int $user, int $course): array
    {
        $u = User::with(['sekolah:id,nama_sekolah', 'kelas:id,nama'])->findOrFail($user);
        $c = Course::with('program')->findOrFail($course);
        abort_unless(DB::table('enrollments')->where('user_id', $user)->where('course_id', $course)->exists(), 404, 'Siswa tidak terdaftar di kursus ini.');

        return [$u, $c];
    }

    private function json(User $u, Course $c, Semester $smt): array
    {
        [$b, $e] = $this->cari($u->id, $c->id, $smt->id);
        $r = $e ? Eraport::where('batch_id', $b->id)->where('user_id', $u->id)->where('status', Eraport::STATUS_PUBLISHED)->latest('id')->first() : null;
        $auto = app(EraportBatchController::class)->rekapOtomatis($c->id, [$u->id])[$u->id];
        $auto = array_map(fn ($v) => is_numeric($v) ? (float) $v : $v, $auto);
        // A class is usually filled in one go: start from what was typed for the previous student of the course
        $lalu = EraportEntry::whereIn('batch_id', EraportBatch::where('course_id', $c->id)->select('id'))->whereNotNull('manual_at')->latest('manual_at')->first();
        $sekolah = $u->sekolah?->nama_sekolah ?? DB::table('sekolah')->where('id', $c->sekolah_id)->value('nama_sekolah');
        $awal = [
            'kelas_label' => $u->kelas?->nama, 'sekolah_label' => $sekolah,
            'program_label' => $lalu?->program_label ?? EraportEntry::programKursus($c),
            'platform' => $lalu?->platform, 'category' => $lalu?->category, 'mentor_note' => null,
        ];
        $isi = [];
        foreach (self::TEKS as $k) {
            $isi[$k] = $e?->{$k} ?? $awal[$k];
        }
        // An entry nobody has typed in follows the current recap, not the copy made at the last validation
        $sumber = $e && ($e->manual_at || $r) ? $e : null;
        foreach (['avg_project_score', 'logic_predicate', 'creativity_predicate', ...self::ABSEN] as $k) {
            $v = $sumber ? $sumber->{$k} : $auto[$k];
            $isi[$k] = is_numeric($v) ? (float) $v : $v;
        }

        return [
            'siswa' => ['id' => $u->id, 'nama' => $u->name, 'nis' => $u->nis],
            'kursus' => ['id' => $c->id, 'nama' => $c->nama_kelas],
            'semester' => ['id' => $smt->id, 'label' => trim($smt->name.' '.$smt->year)],
            'status' => $r ? 'terbit' : ($e?->manual_at ? 'draf' : 'belum'),
            // A rapor of a published batch can be corrected here, but only the batch can withdraw it
            'batchTerbit' => $b?->status === EraportBatch::STATUS_PUBLISHED,
            'batchId' => $b?->id, 'entryId' => $e?->id,
            'nomor' => $r?->report_number, 'terbitPada' => $r?->published_at?->locale('id')->translatedFormat('d F Y H:i'),
            'isi' => $isi,
            'otomatis' => collect($auto)->only(['avg_project_score', 'logic_predicate', 'creativity_predicate', ...self::ABSEN]),
        ];
    }

    /** GET /admin/eraport/siswa/{user}/{course}?semester_id= : nothing is written */
    public function show(Request $request, int $user, int $course): JsonResponse
    {
        [$u, $c] = $this->siswa($user, $course);

        return response()->json($this->json($u, $c, $this->semester($request)));
    }

    /** PUT /admin/eraport/siswa/{user}/{course} {semester_id, terbit, ...fields} */
    public function simpan(Request $request, int $user, int $course): JsonResponse
    {
        [$u, $c] = $this->siswa($user, $course);
        $terbit = $request->boolean('terbit');
        $wajib = $terbit ? 'required' : 'nullable';
        $data = $request->validate([
            'semester_id' => 'required|integer|exists:semesters,id',
            'kelas_label' => "{$wajib}|string|max:30", 'sekolah_label' => "{$wajib}|string|max:100", 'program_label' => "{$wajib}|string|max:100",
            'platform' => "{$wajib}|string|max:60", 'category' => "{$wajib}|string|max:80", 'mentor_note' => 'nullable|string|max:400',
            'avg_project_score' => "{$wajib}|numeric|min:0|max:100", 'logic_predicate' => "{$wajib}|string|max:30", 'creativity_predicate' => "{$wajib}|string|max:30",
        ] + array_fill_keys(self::ABSEN, 'required|integer|min:0|max:1000'), [
            'required' => 'Wajib diisi.', 'numeric' => 'Isi dengan angka.', 'integer' => 'Isi dengan angka bulat.',
            'min' => 'Minimal :min.', 'max.numeric' => 'Maksimal :max.', 'max.string' => 'Maksimal :max karakter.', 'exists' => 'Data tidak ditemukan.',
        ]);
        $smt = Semester::findOrFail($data['semester_id']);
        unset($data['semester_id']);
        $ctrl = app(EraportBatchController::class);

        DB::transaction(function () use ($u, $c, $smt, $data, $terbit, $ctrl) {
            Course::whereKey($c->id)->lockForUpdate()->first(); // two admins at once must not make two batches
            [$b, $e] = $this->cari($u->id, $c->id, $smt->id);
            $sudah = $e && Eraport::where('batch_id', $b->id)->where('user_id', $u->id)->where('status', Eraport::STATUS_PUBLISHED)->exists();
            abort_if(! $terbit && $sudah, 422, 'Rapor ini sudah terbit. Simpan & terbitkan untuk memperbarui, atau tarik dulu.');
            abort_if(! $terbit && $b?->status === EraportBatch::STATUS_PUBLISHED, 422, 'Batch rapor kursus ini sudah terbit, jadi rapor harus langsung diterbitkan.');
            $b ??= EraportBatch::create([
                'course_id' => $c->id, 'semester_id' => $smt->id, 'semester_label' => trim($smt->name.' '.$smt->year),
                'template_id' => $this->template()->id, 'status' => EraportBatch::STATUS_DRAFT, 'created_by' => auth()->id(),
            ]);
            $auto = $ctrl->rekapOtomatis($c->id, [$u->id])[$u->id];
            $e ??= new EraportEntry(['batch_id' => $b->id, 'user_id' => $u->id, 'mentor_id' => $auto['mentor_id']]);
            // The score behind a predicate stays only while the two agree
            foreach (['logic', 'creativity'] as $k) {
                $skor = $e->exists && $e->manual_at ? $e->{"{$k}_score"} : $auto["{$k}_score"];
                $data["{$k}_score"] = $skor !== null && EraportEntry::predikat($skor) === ($data["{$k}_predicate"] ?? null) ? $skor : null;
            }
            $e->fill($data + ['manual_at' => now(), 'manual_by' => auth()->id()])->save();
            if ($terbit) {
                $ctrl->terbitkanEntri($b, $e);
            }
        });

        return response()->json([
            'ok' => true,
            'message' => $terbit ? "Rapor {$u->name} terbit dan sudah tampil di akun siswa." : "Draf rapor {$u->name} disimpan.",
            'rapor' => $this->json($u, $c, $smt),
        ]);
    }

    /** POST /admin/eraport/siswa/{user}/{course}/tarik {semester_id}: hide it from the student again; the values stay as draft */
    public function tarik(Request $request, int $user, int $course): JsonResponse
    {
        [$u, $c] = $this->siswa($user, $course);
        $smt = $this->semester($request);
        [$b, $e] = $this->cari($user, $course, $smt->id);
        abort_unless($e, 404, 'Rapor belum ada.');
        abort_if($b->status === EraportBatch::STATUS_PUBLISHED, 422, 'Rapor ini terbit bersama satu batch. Buka kembali batch-nya di tab Batch rapor.');
        DB::transaction(function () use ($b, $e) {
            Eraport::where('batch_id', $b->id)->where('user_id', $e->user_id)->update(['status' => Eraport::STATUS_DRAFT, 'published_at' => null]);
            // Typed-in or not: from here on it is a draft of the admin
            $e->forceFill(['locked_at' => null, 'locked_by' => null, 'manual_at' => $e->manual_at ?? now(), 'manual_by' => $e->manual_by ?? auth()->id()])->save();
        });

        return response()->json(['ok' => true, 'message' => "Rapor {$u->name} ditarik dan kembali menjadi draf.", 'rapor' => $this->json($u, $c, $smt)]);
    }

    private function template(): EraportTemplate
    {
        return EraportTemplate::where('is_active', 1)->where('view_path', EraportBatchController::VIEW_PDF)->first()
            ?? EraportTemplate::where('is_active', 1)->latest('id')->first()
            ?? EraportTemplate::create(['name' => 'Rapor Siswa', 'layout_type' => 'html', 'view_path' => EraportBatchController::VIEW_PDF, 'is_active' => true]);
    }
}
