<?php

namespace App\Http\Controllers\Api\Facilitator;

use App\Http\Controllers\Api\Concerns\FindsOwnCourse;
use App\Http\Controllers\Api\Concerns\FormatsLms;
use App\Http\Controllers\Api\Concerns\StoresMaterials;
use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Meeting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MaterialController extends Controller
{
    use FindsOwnCourse, FormatsLms, StoresMaterials;

    /** GET /api/v1/classes/{id}/materials */
    public function index(Request $request, int $id): JsonResponse
    {
        $this->ownCourse($request, $id);

        return response()->json([
            'data' => Lesson::with('deck')->where('course_id', $id)->orderByDesc('id')->get()->map(fn ($l) => $this->present($l)),
            'pertemuan' => Meeting::where('course_id', $id)->orderBy('pertemuan')->get()
                ->map(fn ($m) => ['id' => $m->id, 'nomor' => $m->pertemuan, 'judul' => $m->judul]),
        ]);
    }

    /** POST /api/v1/classes/{id}/materials  (multipart/form-data) */
    public function store(Request $request, int $id): JsonResponse
    {
        $course = $this->ownCourse($request, $id);
        $data = $request->validate($this->materialRules() + ['meeting_id' => ['nullable', 'integer']], $this->materialMessages());
        $meeting = empty($data['meeting_id']) ? null : Meeting::where('course_id', $course->id)->find($data['meeting_id']);
        if (! empty($data['meeting_id']) && ! $meeting) {
            return response()->json(['message' => 'Pertemuan tidak ditemukan.', 'errors' => ['meeting_id' => ['Pertemuan tidak ditemukan.']]], 422);
        }

        $stored = [];
        try {
            $lesson = $this->createMaterial($course->id, $data, $meeting, $stored);
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($stored);
            throw $e;
        }

        return response()->json(['ok' => true, 'message' => "Materi \"{$lesson->judul}\" berhasil disimpan.", 'data' => $this->present($lesson)], 201);
    }

    /**
     * POST /api/v1/facilitator/classes/{courseId}/meetings/{meetingId}/materials  (Admin or Fasilitator)
     * Same body as store(). A PPT/PPTX answers with slides.status = processing; the conversion runs afterwards.
     */
    public function storeForMeeting(Request $request, int $courseId, int $meetingId): JsonResponse
    {
        $request->merge(['meeting_id' => $meetingId]);

        return $this->store($request, $courseId);
    }

    private function present(Lesson $l): array
    {
        $files = collect(range(1, 5))->map(fn ($i) => $l->{"file_materi$i"})->filter()
            ->map(fn ($f) => ['nama' => urldecode(basename(parse_url($f, PHP_URL_PATH) ?: $f)), 'url' => $this->storageUrl($f)])->values();
        $links = collect([$l->video_url1, $l->video_url2, $l->video_url3, $l->attachment_url1, $l->attachment_url2, $l->attachment_url3])->filter()->values();
        $teks = trim(html_entity_decode(strip_tags(preg_replace('#<br\s*/?>|</(p|li|h\d)>#i', "\n", (string) $l->konten)), ENT_QUOTES));

        return [
            'id' => $l->id,
            'judul' => $l->judul,
            'tipe' => $files->isNotEmpty() ? 'file' : ($links->isNotEmpty() ? 'link' : 'teks'),
            'catatan' => mb_strimwidth($teks, 0, 240, '…'),
            'files' => $files,
            'links' => $links,
            'meetingId' => $l->pertemuan_id,
            'pertemuan' => $l->pertemuan_ke,
            'slides' => $l->deck ? ['status' => $l->deck->status, 'jumlah' => count($l->deck->slides ?? [])] : null,
            'dibuat' => $l->created_at?->format('d M Y'),
        ];
    }
}
