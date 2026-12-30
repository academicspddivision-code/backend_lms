<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Schema;
use App\Models\EraportBatch;
use App\Models\EraportEntry;
use App\Models\EraportTemplate;
use App\Models\Eraport;
use App\Models\Course;
use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use ZipArchive;

class EraportBatchController extends Controller
{
    /** Rapor sheet: everything, logos included, is drawn by this view. */
    public const VIEW_PDF = 'eraport.pdf.page003_table';

    /* ============================================================
       LIST / CRUD BATCH
    ============================================================ */

    public function index(Request $request)
    {
        $q = EraportBatch::query()
            ->with(['course', 'template'])
            ->orderByDesc('id');

        if ($request->filled('course_id')) {
            $q->where('course_id', $request->course_id);
        }
        if ($request->filled('status')) {
            $q->where('status', $request->status);
        }

        $batches = $q->paginate(20);

        return view('admin.eraport.batches.index', compact('batches'));
    }

    public function create()
    {
        $courses   = Course::query()->orderBy('nama_kelas', 'asc')->get();
        $templates = EraportTemplate::query()->orderByDesc('id')->get();

        $semesters = Semester::query()
            ->orderByDesc('year')
            ->orderByDesc('id')
            ->get();

        return view('admin.eraport.batches.create', compact('courses', 'templates', 'semesters'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'course_id'   => 'required|integer',
            'template_id' => 'required|integer',
            'semester_id' => 'required|integer',
            'notes'       => 'nullable|string|max:1000',
        ]);

        $semester = Semester::query()->findOrFail($data['semester_id']);
        $semesterLabel = trim($semester->name . ' ' . $semester->year);

        $batch = EraportBatch::create([
            'course_id'      => $data['course_id'],
            'template_id'    => $data['template_id'],
            'semester_id'    => $semester->id,
            'semester_label' => $semesterLabel,
            'notes_admin'    => $data['notes'] ?? null,
            'status'         => 'DRAFT',          // ✅ kapital
            'created_by'     => Auth::id(),
        ]);

        return redirect()->route('admin.eraport.batches.show', $batch->id)
            ->with('success', 'Batch dibuat.');
    }

    public function show(EraportBatch $batch)
    {
        $batch->load(['course', 'template']);

        $entries = EraportEntry::query()
            ->where('batch_id', $batch->id)
            ->orderBy('user_id')
            ->paginate(\App\Support\Tabel::PER_HALAMAN);

        $summary = $this->buildValidationSummary($batch);

        $eraportMap = Eraport::query()
            ->where('batch_id', $batch->id)
            ->select('id', 'user_id', 'pdf_path', 'status')
            ->get()
            ->keyBy('user_id');

        return view('admin.eraport.batches.show', compact('batch', 'entries', 'summary', 'eraportMap'));
    }

    /* ============================================================
       VALIDATE / SYNC
    ============================================================ */

    public function validateBatch(EraportBatch $batch)
    {
        $this->ensureNotPublished($batch);

        DB::transaction(function () use ($batch) {
            $batch->update([
                'status' => 'VALIDATING', // ✅ kapital
            ]);

            $this->syncEntriesFromSource($batch->id, $batch->course_id);

            $missing = $this->buildMissingMap($batch);

            $batch->update([
                'status' => empty($missing) ? 'READY' : 'DRAFT', // ✅ kapital
                'validated_at' => now(),
            ]);
        });

        $missing = $this->buildMissingMap($batch);

        return back()
            ->with('success', 'Validasi & sinkronisasi selesai.')
            ->with('validate_result', [
                'batch_status'  => $batch->fresh()->status,
                'missing_count' => count($missing),
                'missing'       => $missing,
            ]);
    }

    /** Makes sure every active participant has an entry; entries typed in by hand keep their values. */
    public function siapkanEntri(EraportBatch $batch): void
    {
        $this->syncEntriesFromSource($batch->id, $batch->course_id);
    }

    private function syncEntriesFromSource(int $batchId, int $courseId): void
    {
        // Entries typed in by hand or already published on their own keep their values
        $manual = DB::table('eraport_entries')->where('batch_id', $batchId)->where(fn ($q) => $q->whereNotNull('manual_at')->orWhereNotNull('locked_at'))->pluck('user_id')->map(fn($v) => (int)$v);

        $participants = DB::table('enrollments')
            ->where('course_id', $courseId)
            ->whereRaw("LOWER(status)='aktif'")
            ->select('user_id', 'mentor_id')
            ->get()
            ->keyBy('user_id');

        $userIds = $participants->keys()->map(fn($v) => (int)$v)->diff($manual)->values();
        if ($userIds->isEmpty()) return;

        $now = now();
        $rows = collect($this->rekapOtomatis($courseId, $userIds->all()))
            ->map(fn ($r, $uid) => ['batch_id' => $batchId, 'user_id' => $uid] + $r + ['created_at' => $now, 'updated_at' => $now])
            ->values()->all();

        DB::table('eraport_entries')->upsert(
            $rows,
            ['batch_id', 'user_id'],
            [
                'mentor_id',
                'avg_project_score','logic_score','logic_predicate',
                'creativity_score','creativity_predicate',
                'hadir_count','sakit_count','izin_count','alpha_count',
                'updated_at'
            ]
        );
    }

    /** Values taken from scores and attendance, keyed by user id. Reads only. */
    public function rekapOtomatis(int $courseId, array $userIds): array
    {
        $mentor = DB::table('enrollments')->where('course_id', $courseId)->whereIn('user_id', $userIds)->pluck('mentor_id', 'user_id');

        $scoreAgg = DB::table('scores as s')
            ->join('meetings as m', 'm.id', '=', 's.meeting_id')
            ->where('m.course_id', $courseId)
            ->whereNull('s.deleted_at')
            ->whereIn('s.peserta_id', $userIds)
            ->groupBy('s.peserta_id')
            ->selectRaw('
                s.peserta_id as user_id,
                ROUND(AVG(s.total_score),0) as avg_project_score,
                ROUND(AVG(s.program_score),0) as logic_score,
                ROUND(AVG(s.creativity_score),0) as creativity_score
            ')
            ->get()
            ->keyBy('user_id');

        $attAgg = DB::table('attendances as a')
            ->where('a.course_id', $courseId)
            ->whereNotNull('a.meeting_id')
            ->whereNull('a.deleted_at')
            ->whereIn('a.user_id', $userIds)
            ->groupBy('a.user_id')
            ->selectRaw("
                a.user_id,
                SUM(CASE WHEN LOWER(a.status)='hadir' THEN 1 ELSE 0 END) as hadir_count,
                SUM(CASE WHEN LOWER(a.status)='sakit' THEN 1 ELSE 0 END) as sakit_count,
                SUM(CASE WHEN LOWER(a.status)='izin'  THEN 1 ELSE 0 END) as izin_count,
                SUM(CASE WHEN LOWER(a.status) IN ('tidak hadir','alpha','alfa') THEN 1 ELSE 0 END) as alpha_raw
            ")
            ->get()
            ->keyBy('user_id');

        $hasil = [];
        foreach ($userIds as $uid) {
            $s = $scoreAgg->get($uid);
            $a = $attAgg->get($uid);
            $hasil[(int) $uid] = [
                'mentor_id' => $mentor[$uid] ?? null,
                'avg_project_score' => $s?->avg_project_score,
                'logic_score' => $s?->logic_score,
                'logic_predicate' => $this->predicate($s?->logic_score),
                'creativity_score' => $s?->creativity_score,
                'creativity_predicate' => $this->predicate($s?->creativity_score),
                'hadir_count' => (int) ($a->hadir_count ?? 0),
                'sakit_count' => (int) ($a->sakit_count ?? 0),
                'izin_count' => (int) ($a->izin_count ?? 0),
                'alpha_count' => (int) ($a->alpha_raw ?? 0), // unrecorded meetings are reported as missing, not as alfa
            ];
        }

        return $hasil;
    }

    private function buildMissingMap(EraportBatch $batch): array
    {
        $courseId = $batch->course_id;

        $totalMeetings = (int) DB::table('meetings')
            ->where('course_id', $courseId)
            ->count();

        $userIds = DB::table('enrollments')
            ->where('course_id', $courseId)
            ->whereRaw("LOWER(status)='aktif'")
            ->pluck('user_id')
            ->map(fn($v) => (int)$v)
            ->toArray();

        if (empty($userIds)) return [];

        $hasScoreIds = DB::table('scores as s')
            ->join('meetings as m', 'm.id', '=', 's.meeting_id')
            ->where('m.course_id', $courseId)
            ->whereNull('s.deleted_at')
            ->groupBy('s.peserta_id')
            ->pluck('s.peserta_id')
            ->map(fn($v) => (int)$v)
            ->toArray();

        $manual = $this->manualEntries($batch);
        $hasScoreSet = array_flip(array_merge($hasScoreIds, $manual->where('lengkap', true)->keys()->all()));

        $attCount = DB::table('attendances')
            ->where('course_id', $courseId)
            ->whereNotNull('meeting_id')
            ->whereNull('deleted_at')
            ->groupBy('user_id')
            ->selectRaw('user_id, COUNT(DISTINCT meeting_id) as c')
            ->get()
            ->keyBy('user_id');

        $missing = [];

        foreach ($userIds as $uid) {
            $issues = [];

            if (!isset($hasScoreSet[$uid])) {
                $issues[] = 'Nilai belum ada (scores)';
            }

            $recorded = (int)($attCount->get($uid)->c ?? 0);
            if ($totalMeetings > 0 && $recorded < $totalMeetings && !$manual->has($uid)) {
                $issues[] = "Absensi belum lengkap ({$recorded}/{$totalMeetings})";
            }

            if (!empty($issues)) {
                $missing[(string)$uid] = $issues;
            }
        }

        return $missing;
    }

    /** Hand-typed entries keyed by user id; lengkap = every component is filled (a predicate without a score counts). */
    private function manualEntries(EraportBatch $batch): \Illuminate\Support\Collection
    {
        return DB::table('eraport_entries')->where('batch_id', $batch->id)->whereNotNull('manual_at')->get()
            ->mapWithKeys(fn($e) => [(int)$e->user_id => [
                'lengkap' => $e->avg_project_score !== null && ($e->logic_score ?? $e->logic_predicate) !== null && ($e->creativity_score ?? $e->creativity_predicate) !== null,
            ]]);
    }

    /** Drop the hand-typed values of one entry and fill it from scores/attendance again. */
    public function resetEntry(EraportBatch $batch, EraportEntry $entry): void
    {
        DB::transaction(function () use ($batch, $entry) {
            DB::table('eraport_entries')->where('id', $entry->id)->update(['manual_at' => null, 'manual_by' => null, 'updated_at' => now()]);
            $this->syncEntriesFromSource($batch->id, $batch->course_id);
        });
    }

    private function buildValidationSummary(EraportBatch $batch): array
    {
        $courseId = $batch->course_id;

        $totalMeetings = (int) DB::table('meetings')
            ->where('course_id', $courseId)
            ->count();

        $participants = DB::table('enrollments')
            ->where('course_id', $courseId)
            ->whereRaw("LOWER(status)='aktif'")
            ->pluck('user_id')
            ->map(fn($v) => (int)$v)
            ->toArray();

        $hasScore = DB::table('scores as s')
            ->join('meetings as m', 'm.id', '=', 's.meeting_id')
            ->where('m.course_id', $courseId)
            ->whereNull('s.deleted_at')
            ->groupBy('s.peserta_id')
            ->pluck('s.peserta_id')
            ->map(fn($v) => (int)$v)
            ->toArray();

        $manual = $this->manualEntries($batch);
        $missingScores = array_values(array_diff($participants, $hasScore, $manual->where('lengkap', true)->keys()->all()));

        $attCount = DB::table('attendances')
            ->where('course_id', $courseId)
            ->whereNotNull('meeting_id')
            ->whereNull('deleted_at')
            ->groupBy('user_id')
            ->selectRaw('user_id, COUNT(DISTINCT meeting_id) as c')
            ->get()
            ->keyBy('user_id');

        $missingAttendance = [];
        foreach ($participants as $uid) {
            $c = (int)($attCount->get($uid)->c ?? 0);
            if ($c < $totalMeetings && !$manual->has($uid)) {
                $missingAttendance[] = [
                    'user_id' => $uid,
                    'recorded' => $c,
                    'total_meetings' => $totalMeetings,
                ];
            }
        }

        return [
            'total_participants' => count($participants),
            'total_meetings' => $totalMeetings,

            'missing_scores_count' => count($missingScores),
            'missing_scores_user_ids' => $missingScores,

            'missing_attendance_count' => count($missingAttendance),
            'missing_attendance_detail' => $missingAttendance,
        ];
    }

    /* ============================================================
       PUBLISH / REOPEN
    ============================================================ */

    public function publish(EraportBatch $batch)
    {
        $this->ensureNotPublished($batch);

        DB::transaction(function () use ($batch) {
            $this->syncEntriesFromSource($batch->id, $batch->course_id);

            $summary = $this->buildValidationSummary($batch);
            if ($summary['missing_scores_count'] > 0) {
                abort(422, "Masih ada {$summary['missing_scores_count']} peserta tanpa nilai. Lengkapi nilainya dulu sebelum menerbitkan.");
            }
            // Incomplete attendance only warns: the admin may confirm (abaikan_absensi)
            if ($summary['missing_attendance_count'] > 0 && !request()->boolean('abaikan_absensi')) {
                abort(422, "Absensi {$summary['missing_attendance_count']} peserta belum lengkap. Lengkapi absensi, atau konfirmasi untuk tetap menerbitkan.");
            }

            EraportEntry::query()
                ->where('batch_id', $batch->id)
                ->update([
                    'locked_at' => now(),
                    'locked_by' => Auth::id(),
                    'updated_at' => now(),
                ]);

            $entries = EraportEntry::query()
                ->where('batch_id', $batch->id)
                ->get();

            foreach ($entries as $entry) {
                $this->terbitkanEntri($batch, $entry);
            }

            $batch->update([
                'status' => 'PUBLISHED',  // ✅ kapital
                'published_at' => now(),
                'published_by' => Auth::id(),
            ]);
        });

        return redirect()->route('admin.eraport.batches.show', $batch->id)
            ->with('success', 'Batch berhasil diterbitkan (publish).');
    }

    /** Publish the rapor of one student: lock the entry, freeze its values and make the PDF. Call inside a transaction. */
    public function terbitkanEntri(EraportBatch $batch, EraportEntry $entry): Eraport
    {
        $entry->forceFill(['locked_at' => now(), 'locked_by' => Auth::id()])->save();

        // A rapor that was withdrawn or is corrected keeps its row: same number and verify link
        $eraport = Eraport::query()->where('batch_id', $batch->id)->where('user_id', $entry->user_id)->latest('id')->first()
            ?? new Eraport([
                'batch_id'      => $batch->id,
                'user_id'       => $entry->user_id,
                'report_number' => $this->makeReportNumber($batch, $entry),
                'verify_token'  => Str::random(32),
            ]);
        $eraport->fill([
            'sekolah_id'    => $this->sekolahIdOf($batch, $entry),
            'snapshot_json' => json_encode([], JSON_UNESCAPED_UNICODE),
            'pdf_path'      => null,
            'status'        => 'PUBLISHED',
            'published_at'  => now(),
            'published_by'  => Auth::id(),
        ])->save();

        $payload = $this->buildSnapshotPayload($batch, $entry, $eraport);
        $eraport->update([
            'snapshot_json' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'pdf_path' => $this->generatePdfFromPage003($batch, $eraport, $payload),
        ]);

        return $eraport;
    }

    /** Frozen values of a published rapor; very old rows without them are rebuilt from the entry. */
    public function isiTerbit(Eraport $eraport): array
    {
        $payload = $eraport->snapshot_json;
        $payload = is_array($payload) ? $payload : (json_decode((string) $payload, true) ?: []);
        if ($this->payloadNeedsUpgrade($payload)) {
            $entry = EraportEntry::where('batch_id', $eraport->batch_id)->where('user_id', $eraport->user_id)->first();
            $payload = $entry ? $this->buildSnapshotPayload($eraport->batch, $entry, $eraport) : $this->injectEraportMetaToPayload($payload, $eraport->batch, new EraportEntry(['user_id' => $eraport->user_id]), $eraport);
        }

        return $payload;
    }

    /** PDF of a published rapor. A file lost from the storage (new container) is made again from the frozen values. */
    public function pdfTerbit(Eraport $eraport): ?string
    {
        if ($eraport->pdf_path && Storage::disk('public')->exists($eraport->pdf_path)) {
            return Storage::disk('public')->get($eraport->pdf_path);
        }
        $payload = $this->isiTerbit($eraport);
        if ($path = $this->generatePdfFromPage003($eraport->batch, $eraport, $payload)) {
            $eraport->update(['pdf_path' => $path]);

            return Storage::disk('public')->get($path);
        }

        return null;
    }

    public function qrDataUri(string $url): string
    {
        $svg = preg_replace('/<\?xml.*?\?>/m', '', (string) QrCode::format('svg')->size(240)->margin(0)->errorCorrection('M')->generate($url));

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    public function reopen(EraportBatch $batch)
    {
        if ($batch->status !== 'PUBLISHED') {
            return back()->with('error', 'Batch belum publish.');
        }

        DB::transaction(function () use ($batch) {
            EraportEntry::query()
                ->where('batch_id', $batch->id)
                ->update([
                    'locked_at' => null,
                    'locked_by' => null,
                    'updated_at' => now(),
                ]);

            // Withdrawn, not deleted: number and verify link are used again on the next publish
            Eraport::query()->where('batch_id', $batch->id)->update(['status' => 'DRAFT', 'published_at' => null, 'updated_at' => now()]);

            $batch->update([
                'status' => 'DRAFT', // ✅ kapital
                'reopened_at' => now(),
                'reopened_by' => Auth::id(),
                'published_at' => null,
            ]);
        });

        return redirect()->route('admin.eraport.batches.show', $batch->id)
            ->with('success', 'Batch dibuka kembali (reopen). Silakan revisi nilai/absensi.');
    }

    /* ============================================================
       DOWNLOAD SINGLE ENTRY PDF (ON-DEMAND)
    ============================================================ */

    public function downloadEntryPdf(EraportBatch $batch, EraportEntry $entry)
    {
        if ((int)$entry->batch_id !== (int)$batch->id) abort(404);
        if ($batch->status !== 'PUBLISHED' && !Eraport::query()->where('batch_id', $batch->id)->where('user_id', $entry->user_id)->where('status', 'PUBLISHED')->exists()) {
            return back()->with('error', 'Rapor belum terbit. Gunakan pratinjau, atau terbitkan batch dulu.');
        }

        $eraport = Eraport::query()
            ->where('batch_id', $batch->id)
            ->where('user_id', $entry->user_id)
            ->latest('id')
            ->first();

        if (!$eraport) {
            $eraport = Eraport::create([
                'batch_id'      => $batch->id,
                'user_id'       => $entry->user_id,
                'sekolah_id'    => $this->sekolahIdOf($batch, $entry),
                'report_number' => $this->makeReportNumber($batch, $entry),
                'verify_token'  => Str::random(32),
                'snapshot_json' => json_encode([], JSON_UNESCAPED_UNICODE),
                'status'        => 'PUBLISHED', // ✅ kapital
                'published_at'  => now(),
                'published_by'  => Auth::id(),
            ]);
        }

        if ($eraport->pdf_path && Storage::disk('public')->exists($eraport->pdf_path)) {
            return Storage::disk('public')->download(
                $eraport->pdf_path,
                Str::slug($eraport->report_number ?: 'eraport-'.$eraport->id).'.pdf'
            );
        }

        $payload = json_decode($eraport->snapshot_json ?? '', true);
        if (!is_array($payload)) $payload = [];

        if ($this->payloadNeedsUpgrade($payload)) {
            $payload = $this->buildSnapshotPayload($batch, $entry, $eraport);
        } else {
            $payload = $this->injectEraportMetaToPayload($payload, $batch, $entry, $eraport);
        }

        $eraport->update(['snapshot_json' => json_encode($payload, JSON_UNESCAPED_UNICODE)]);

        // ✅ On-demand juga pakai generator yang sama
        $pdfPath = $this->generatePdfFromPage003($batch, $eraport, $payload);

        if (!$pdfPath || !Storage::disk('public')->exists($pdfPath)) {
            Log::error('PDF gagal dibuat (on-demand)', [
                'batch_id' => $batch->id,
                'user_id'  => $entry->user_id,
                'eraport_id' => $eraport->id,
            ]);
            return back()->with('error', 'PDF gagal dibuat. Cek view page003_table + file background + font Montserrat.');
        }

        $eraport->update(['pdf_path' => $pdfPath]);

        return Storage::disk('public')->download(
            $pdfPath,
            Str::slug($eraport->report_number ?: 'eraport-'.$eraport->id).'.pdf'
        );
    }

    /* ============================================================
       EXPORT ZIP
    ============================================================ */

    public function exportZip(EraportBatch $batch)
    {
        if ($batch->status !== 'PUBLISHED') {
            return back()->with('error', 'Batch harus publish dulu untuk export.');
        }

        $eraports = Eraport::query()
            ->where('batch_id', $batch->id)
            ->whereNotNull('pdf_path')
            ->get();

        if ($eraports->isEmpty()) {
            return back()->with('error', 'Belum ada PDF untuk diexport.');
        }

        $zipName = 'eraport_batch_' . $batch->id . '.zip';
        $tmpPath = storage_path('app/tmp/' . $zipName);

        if (!is_dir(dirname($tmpPath))) {
            mkdir(dirname($tmpPath), 0775, true);
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return back()->with('error', 'Gagal membuat ZIP.');
        }

        foreach ($eraports as $r) {
            $diskPath = Storage::disk('public')->path($r->pdf_path);
            if (is_file($diskPath)) {
                $fileName = Str::slug($r->report_number ?: ('eraport-' . $r->id)) . '.pdf';
                $zip->addFile($diskPath, $fileName);
            }
        }

        $zip->close();

        return response()->download($tmpPath)->deleteFileAfterSend(true);
    }

    /* ============================================================
       PDF GENERATOR
    ============================================================ */

    /** PDF bytes of an entry as it is now, without storing anything (admin preview). */
    public function previewPdf(EraportBatch $batch, EraportEntry $entry): ?string
    {
        $eraport = Eraport::query()->where('batch_id', $batch->id)->where('user_id', $entry->user_id)->where('status', 'PUBLISHED')->latest('id')->first();
        $draft = !$eraport;
        $eraport ??= new Eraport(['report_number' => $this->makeReportNumber($batch, $entry), 'verify_token' => 'draft']);
        $payload = $this->buildSnapshotPayload($batch, $entry, $eraport);
        data_set($payload, 'draft', $draft);

        return $this->renderPdf($batch, $eraport, $payload);
    }

    private function sekolahIdOf(EraportBatch $batch, EraportEntry $entry): ?int
    {
        return DB::table('users')->where('id', $entry->user_id)->value('sekolah_id')
            ?? DB::table('enrollments')->where('course_id', $batch->course_id)->where('user_id', $entry->user_id)->value('sekolah_id');
    }

    private function generatePdfFromPage003(EraportBatch $batch, Eraport $eraport, array $payload): ?string
    {
        $out = $this->renderPdf($batch, $eraport, $payload);
        if ($out === null) return null;

        $savePath = "eraport/pdfs/batch_{$batch->id}/eraport_{$eraport->id}.pdf";

        return Storage::disk('public')->put($savePath, $out) ? $savePath : null;
    }

    private function renderPdf(EraportBatch $batch, Eraport $eraport, array $payload): ?string
    {
        try {
            // ✅ pastikan verify_url ada
            $verifyUrl = data_get($payload, 'eraport.verify_url');
            if (!$verifyUrl) {
                try {
                    $verifyUrl = route('public.eraport.verify', ['token' => $eraport->verify_token]);
                } catch (\Throwable $e) {
                    $verifyUrl = url('/eraport/verify/'.$eraport->verify_token);
                }
                data_set($payload, 'eraport.verify_url', $verifyUrl);
            }

            $verifyUrl = data_get($payload, 'eraport.verify_url');

            // ✅ QR SVG -> Data URI (NO imagick)
            $qrDataUri = null;

            if (!empty($verifyUrl) && !data_get($payload, 'draft')) {
                try {
                    $qrDataUri = $this->qrDataUri($verifyUrl);
                } catch (\Throwable $e) {
                    Log::error('QR gen failed', ['msg' => $e->getMessage(), 'verify_url' => $verifyUrl]);
                }
            }

            // ✅ view wajib diset
            $view = self::VIEW_PDF;

            if (!view()->exists($view)) {
                Log::error('View page003_table tidak ditemukan', [
                    'view' => $view,
                    'hint' => 'Pastikan: resources/views/eraport/pdf/page003_table.blade.php',
                ]);
                return null;
            }

            $pdf = Pdf::loadView($view, [
                    'payload' => $payload,
                    'qrDataUri' => $qrDataUri,
                ])
                ->setPaper('a4', 'portrait')
                ->setOption('dpi', 96)
                ->setOption('isRemoteEnabled', true)
                ->setOption('isHtml5ParserEnabled', true);

            return $pdf->output();

        } catch (\Throwable $e) {
            Log::error('PDF gen page003 failed: '.$e->getMessage(), [
                'batch_id' => $batch->id ?? null,
                'eraport_id' => $eraport->id ?? null,
            ]);
            return null;
        }
    }

    /* ============================================================
       PAYLOAD
    ============================================================ */

    private function payloadNeedsUpgrade(array $payload): bool
    {
        return
            data_get($payload, 'student.name') === null ||
            data_get($payload, 'attendance.summary.hadir') === null ||
            data_get($payload, 'scores.avg_project') === null ||
            data_get($payload, 'eraport.verify_url') === null;
    }

    private function injectEraportMetaToPayload(array $payload, EraportBatch $batch, EraportEntry $entry, Eraport $eraport): array
    {
        data_set($payload, 'eraport.number', $eraport->report_number ?: $this->makeReportNumber($batch, $entry));

        $verifyUrl = data_get($payload, 'eraport.verify_url');
        if (!$verifyUrl) {
            try {
                $verifyUrl = route('public.eraport.verify', ['token' => $eraport->verify_token]);
            } catch (\Throwable $e) {
                $verifyUrl = url('/eraport/verify/'.$eraport->verify_token);
            }
            data_set($payload, 'eraport.verify_url', $verifyUrl);
        }

        return $payload;
    }

    private function buildSnapshotPayload(EraportBatch $batch, EraportEntry $entry, Eraport $eraport): array
    {
        $course = $batch->course;

        $studentName = DB::table('users')->where('id', $entry->user_id)->value('name');

        // ✅ TAMBAHAN: ambil kelas dari users.kelas_id -> kelas.nama
        $kelasFromMaster = null;
        if (Schema::hasColumn('users', 'kelas_id')) {
            $kelasId = DB::table('users')->where('id', $entry->user_id)->value('kelas_id');

            if (!empty($kelasId)) {
                // ganti 'kelas' & 'nama' jika nama tabel/kolom berbeda
                $kelasFromMaster = DB::table('kelas')->where('id', $kelasId)->value('nama');
            }
        }

        $enr = DB::table('enrollments')
            ->where('course_id', $batch->course_id)
            ->where('user_id', $entry->user_id)
            ->first();

        $schoolId = ($enr->sekolah_id ?? null) ?: $this->sekolahIdOf($batch, $entry);
        $schoolName = $schoolId ? DB::table('sekolah')->where('id', $schoolId)->value('nama_sekolah') : null;

        $kelasLabel = $enr->kelas_label ?? $enr->kelas ?? null;

        // ✅ PRIORITAS: kalau kelas master ada, pakai itu
        if (!empty($kelasFromMaster)) {
            $kelasLabel = $kelasFromMaster;
        }

        // fallback lama kamu tetap dipakai kalau masih kosong
        if (!$kelasLabel) {
            if (Schema::hasColumn('users', 'kelas_label')) {
                $kelasLabel = DB::table('users')->where('id', $entry->user_id)->value('kelas_label');
            } elseif (Schema::hasColumn('users', 'kelas')) {
                $kelasLabel = DB::table('users')->where('id', $entry->user_id)->value('kelas');
            }
        }

        return [
            'student' => [
                'name' => $studentName ?: ('User #'.$entry->user_id),
                'kelas_label' => $entry->kelas_label ?: ($kelasLabel ?: '-'),
            ],
            'semester' => [
                'label' => $batch->semester_label ?: '-',
            ],
            'school' => [
                'name' => $entry->sekolah_label ?: ($schoolName ?: '-'),
            ],
            'course' => [
                'title' => $entry->program_label ?: (EraportEntry::programKursus($course) ?? '-'),
                'platform' => $entry->platform ?? ($course->platform ?? '-'),
                'category' => $entry->category ?? ($course->category ?? '-'),
            ],
            'attendance' => [
                'summary' => [
                    'hadir' => (int)($entry->hadir_count ?? 0),
                    'sakit' => (int)($entry->sakit_count ?? 0),
                    'izin'  => (int)($entry->izin_count  ?? 0),
                    'alpha' => (int)($entry->alpha_count ?? 0),
                ],
            ],
            'scores' => [
                'avg_project' => $entry->avg_project_score === null ? '-' : (float)$entry->avg_project_score,
                'logic_ct'    => $entry->logic_predicate ?? ($entry->logic_score ?? '-'),
                'creativity'  => $entry->creativity_predicate ?? ($entry->creativity_score ?? '-'),
            ],
            'mentor_note' => [
                'note' => $entry->mentor_note ?? '-',
            ],
            'eraport' => [
                'number' => $eraport->report_number ?: $this->makeReportNumber($batch, $entry),
                'verify_url' => route('public.eraport.verify', ['token' => $eraport->verify_token]),
            ],
        ];
    }


    /* ============================================================
       HELPERS
    ============================================================ */

    private function predicate(?float $score): ?string
    {
        return EraportEntry::predikat($score);
    }

    private function makeReportNumber(EraportBatch $batch, EraportEntry $entry): string
    {
        return 'ER-' . $batch->course_id . '-' . $batch->id . '-' . $entry->user_id;
    }

    private function ensureNotPublished(EraportBatch $batch): void
    {
        if ($batch->status === 'PUBLISHED') {
            abort(422, 'Batch sudah publish. Reopen dulu jika ingin revisi.');
        }
    }
}
