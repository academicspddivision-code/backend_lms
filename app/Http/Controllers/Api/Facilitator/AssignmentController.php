<?php

namespace App\Http\Controllers\Api\Facilitator;

use App\Http\Controllers\Api\Concerns\FindsOwnCourse;
use App\Http\Controllers\Api\Concerns\FormatsLms;
use App\Http\Controllers\Api\Concerns\PresentsSubmission;
use App\Http\Controllers\Api\Concerns\StoresMaterials;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Enrollment;
use App\Models\Meeting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Tasks and quizzes. status = draft is only visible to the mentor (Assignment::terbit()). */
class AssignmentController extends Controller
{
    use FindsOwnCourse, FormatsLms, PresentsSubmission, StoresMaterials;

    /** GET /api/v1/classes/{id}/assignments */
    public function index(Request $request, int $id): JsonResponse
    {
        $this->ownCourse($request, $id);
        $total = Enrollment::where('course_id', $id)->count();

        return response()->json([
            'data' => Assignment::with('meeting')->withCount('submissions')
                ->whereIn('meeting_id', Meeting::where('course_id', $id)->select('id'))
                ->orderByDesc('id')->get()->map(fn ($a) => $this->present($a) + ['total' => $total]),
            'pertemuan' => Meeting::where('course_id', $id)->orderBy('pertemuan')->get()
                ->map(fn ($m) => ['id' => $m->id, 'nomor' => $m->pertemuan, 'judul' => $m->judul]),
        ]);
    }

    /**
     * POST /api/v1/classes/{id}/assignments  (multipart when a file is attached)
     * An assignment belongs to a meeting: send meeting_id, or pertemuan_baru[judul|tanggal] to add one.
     */
    public function store(Request $request, int $id): JsonResponse
    {
        $course = $this->ownCourse($request, $id);
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'tipe' => ['required', 'in:tugas,kuis'],
            'deskripsi' => ['required', 'string', 'max:20000'],
            'status' => ['required', 'in:draft,terbit'],
            'deadline' => ['required_if:status,terbit', 'nullable', 'date', 'after:now'],
            'meeting_id' => ['required_without:pertemuan_baru', 'nullable', 'integer'],
            'pertemuan_baru' => ['nullable', 'array'],
            'pertemuan_baru.judul' => ['required_with:pertemuan_baru', 'string', 'max:255'],
            'pertemuan_baru.tanggal' => ['required_with:pertemuan_baru', 'date'],
            'file' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip'],
        ], [
            'judul.required' => 'Judul wajib diisi.',
            'deskripsi.required' => 'Instruksi / soal wajib diisi.',
            'deadline.required_if' => 'Tenggat wajib diisi sebelum menerbitkan.',
            'deadline.after' => 'Tenggat harus di waktu yang akan datang.',
            'meeting_id.required_without' => 'Pilih pertemuan.',
            'pertemuan_baru.judul.required_with' => 'Judul pertemuan wajib diisi.',
            'pertemuan_baru.tanggal.required_with' => 'Tanggal pertemuan wajib diisi.',
        ] + $this->materialMessages());

        if (! empty($data['meeting_id']) && ! Meeting::where('course_id', $course->id)->whereKey($data['meeting_id'])->exists()) {
            return response()->json(['message' => 'Pertemuan tidak ditemukan.', 'errors' => ['meeting_id' => ['Pertemuan tidak ditemukan.']]], 422);
        }

        $path = $request->hasFile('file') ? $this->storeNamed($request->file('file'), 'assignments') : null;
        try {
            $a = DB::transaction(function () use ($course, $data, $path) {
                $meetingId = $data['meeting_id'] ?? null;
                if (! $meetingId) {
                    $meetingId = Meeting::create([
                        'course_id' => $course->id,
                        'judul' => $data['pertemuan_baru']['judul'],
                        'tanggal_pelaksanaan' => $data['pertemuan_baru']['tanggal'],
                        'pertemuan' => (int) Meeting::where('course_id', $course->id)->lockForUpdate()->max('pertemuan') + 1,
                    ])->id;
                }

                return Assignment::create([
                    'meeting_id' => $meetingId,
                    'judul' => $data['judul'],
                    'tipe' => $data['tipe'],
                    'deskripsi' => $data['deskripsi'],
                    'deadline' => $data['deadline'] ?? null,
                    'file_attachment' => $path,
                    'status' => $data['status'],
                    'published_at' => $data['status'] === 'terbit' ? now() : null,
                ]);
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            throw $e;
        }

        $label = $a->tipe === 'kuis' ? 'Kuis' : 'Tugas';

        return response()->json([
            'ok' => true,
            'message' => $a->status === 'terbit' ? "$label \"{$a->judul}\" diterbitkan." : "Draft \"{$a->judul}\" disimpan.",
            'data' => $this->present($a->load('meeting')),
        ], 201);
    }

    /** PATCH /api/v1/assignments/{id}/publish  {deadline?} */
    public function publish(Request $request, int $id): JsonResponse
    {
        $a = $this->ownAssignment($request, $id);
        $data = $request->validate(['deadline' => ['nullable', 'date']]);

        if ($a->status !== 'terbit') {
            $a->deadline = $data['deadline'] ?? $a->deadline;
            if (! $a->deadline || $a->deadline->isPast()) {
                $msg = $a->deadline ? 'Tenggat sudah lewat. Ubah tenggat sebelum menerbitkan.' : 'Isi tenggat sebelum menerbitkan.';

                return response()->json(['message' => $msg, 'errors' => ['deadline' => [$msg]]], 422);
            }
            $a->fill(['status' => 'terbit', 'published_at' => now()])->save();
        }

        return response()->json(['ok' => true, 'message' => "\"{$a->judul}\" diterbitkan.", 'data' => $this->present($a)]);
    }

    /** GET /api/v1/assignments/{id}/submissions  (every enrolled student, plus those who answered and left the class) */
    public function submissions(Request $request, int $id): JsonResponse
    {
        $a = $this->ownAssignment($request, $id);
        $subs = $a->submissions()->with('user:id,name')->get()->each(fn ($s) => $s->setRelation('assignment', $a))->keyBy('user_id');
        $peserta = Enrollment::with('user:id,name')->where('course_id', $a->meeting->course_id)->get()->pluck('user')->filter()->keyBy('id');
        $semua = $peserta->union($subs->pluck('user')->filter()->keyBy('id'));

        return response()->json([
            'tugas' => $this->present($a),
            'siswa' => $semua->sortBy(fn ($u) => mb_strtolower($u->name))->map(function ($u) use ($subs, $peserta) {
                $s = $subs[$u->id] ?? null;

                return [
                    'id' => $u->id, 'nama' => $u->name, 'keluar' => ! isset($peserta[$u->id]),
                    'submissionId' => $s?->id, 'nilai' => $s?->nilai, 'feedback' => $s?->feedback,
                    'jawaban' => $s ? $this->presentJawaban($s) : null,
                ];
            })->values(),
        ]);
    }

    private function present(Assignment $a): array
    {
        return [
            'id' => $a->id, 'judul' => $a->judul, 'deskripsi' => $a->deskripsi, 'tipe' => $a->tipe, 'status' => $a->status,
            'deadline' => $a->deadline?->format('Y-m-d\TH:i'),
            'meetingId' => $a->meeting_id, 'pertemuan' => $a->meeting?->pertemuan, 'pertemuanJudul' => $a->meeting?->judul,
            'file' => $this->storageUrl($a->file_attachment),
            'jumlah' => $a->submissions_count ?? $a->submissions()->count(),
        ];
    }
}
