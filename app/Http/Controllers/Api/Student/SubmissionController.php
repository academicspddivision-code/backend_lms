<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Api\Concerns\FormatsLms;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Enrollment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SubmissionController extends Controller
{
    use FormatsLms, PresentsAssignments;

    private const EXT = ['sb3', 'zip', 'pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg'];

    /**
     * POST /api/v1/assignments/{id}/submissions
     * Task: multipart {file?, link?, notes?}, sending again replaces the earlier answer.
     * Multiple-choice quiz: {answers: {question id: option index}}, graded right away, once.
     */
    public function store(Request $request, int $id): JsonResponse
    {
        $a = Assignment::terbit()->with('meeting')->find($id);
        abort_unless($a?->meeting, 404, 'Tugas tidak ditemukan.');
        $uid = $request->user()->id;
        abort_unless(Enrollment::where('user_id', $uid)->where('course_id', $a->meeting->course_id)->exists(), 403, 'Anda tidak terdaftar di kursus ini.');

        $message = $a->soal ? $this->quiz($request, $a, $uid) : $this->task($request, $a, $uid);
        $a->load(['submissions' => fn ($q) => $q->where('user_id', $uid)]);

        return response()->json(['ok' => true, 'message' => $message, 'data' => $this->presentAssignment($a)], 201);
    }

    private function quiz(Request $request, Assignment $a, int $uid): string
    {
        $answers = $request->validate(['answers' => ['required', 'array'], 'answers.*' => ['integer', 'min:0']],
            ['answers.required' => 'Jawab semua soal.'])['answers'];
        $right = 0;
        $saved = [];
        foreach ($a->soal as $q) {
            $pick = $answers[$q['id']] ?? null;
            abort_unless($pick !== null && isset($q['opsi'][$pick]), 422, 'Jawab semua soal sebelum mengirim.');
            $saved[$q['id']] = (int) $pick;
            $right += (int) $pick === $q['jawaban'] ? 1 : 0;
        }
        $total = count($a->soal);

        DB::transaction(function () use ($a, $uid, $saved, $right, $total) {
            Assignment::whereKey($a->id)->lockForUpdate()->first(); // two clicks must not store two answers
            abort_if(AssignmentSubmission::where('assignment_id', $a->id)->where('user_id', $uid)->exists(), 409, 'Kuis ini sudah Anda kerjakan.');
            AssignmentSubmission::create([
                'assignment_id' => $a->id, 'user_id' => $uid, 'jawaban' => $saved,
                'nilai' => (int) round($right / $total * 100),
                'catatan' => "Kuis pilihan ganda: $right dari $total jawaban benar.",
            ]);
        });

        return "Kuis selesai: $right dari $total jawaban benar.";
    }

    private function task(Request $request, Assignment $a, int $uid): string
    {
        $data = $request->validate([
            // The type is checked by content (mimes) and by name (extensions): .sb3 is a ZIP inside
            'file' => ['nullable', 'file', 'max:10240', 'mimes:zip,pdf,doc,docx,ppt,pptx,xls,xlsx,png,jpg,jpeg', 'extensions:'.implode(',', self::EXT)],
            'link' => ['nullable', 'url:http,https', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ], [
            'file.max' => 'Ukuran file maksimal 10 MB.',
            'file.uploaded' => 'File gagal diunggah. Periksa ukurannya (maks. 10 MB).',
            'file.mimes' => 'File harus SB3, ZIP, PDF, Word, PowerPoint, Excel, PNG, atau JPG.',
            'file.extensions' => 'File harus SB3, ZIP, PDF, Word, PowerPoint, Excel, PNG, atau JPG.',
            'link.url' => 'Link harus lengkap, diawali http:// atau https://.',
        ]);
        $textOnly = $a->tipe === 'kuis' && ! empty($data['notes']);
        if (! $request->hasFile('file') && empty($data['link']) && ! $textOnly) {
            $msg = $a->tipe === 'kuis' ? 'Tulis jawaban, unggah file, atau isi link.' : 'Unggah file atau isi link project.';
            abort(response()->json(['message' => $msg, 'errors' => ['file' => [$msg]]], 422));
        }

        $new = null;
        if ($file = $request->file('file')) {
            $name = Str::limit(Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'tugas', 80, '');
            $new = $file->storeAs('submissions/'.Str::random(20), $name.'.'.strtolower($file->getClientOriginalExtension()), 'public');
        }
        try {
            $old = DB::transaction(function () use ($a, $uid, $data, $new) {
                Assignment::whereKey($a->id)->lockForUpdate()->first();
                $s = AssignmentSubmission::firstOrNew(['assignment_id' => $a->id, 'user_id' => $uid]);
                $old = $new ? $s->file_submission : null;
                $s->fill(['file_submission' => $new ?? $s->file_submission, 'link_scratch' => $data['link'] ?? $s->link_scratch, 'catatan' => $data['notes'] ?? $s->catatan])->save();

                return $old;
            });
        } catch (\Throwable $e) {
            $new && Storage::disk('public')->delete($new);
            throw $e;
        }
        $old && Storage::disk('public')->delete($old);

        return "\"{$a->judul}\" berhasil dikirim.";
    }
}
