<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Api\Concerns\FormatsLms;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Meeting;
use App\Models\Project;
use App\Models\Score;
use App\Services\SlideDeckService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Page "Materi & Tugas" of the student (role 3). JSON contract: docs/api-murid.md in the frontend repo. */
class LearningController extends Controller
{
    use FormatsLms, PresentsAssignments;

    /** GET /api/v1/courses  (courses the student follows, with their progress) */
    public function index(Request $request): JsonResponse
    {
        $uid = $request->user()->id;
        $done = DB::table('lesson_progress')->join('lessons', 'lessons.id', '=', 'lesson_progress.lesson_id')
            ->where('lesson_progress.user_id', $uid)->groupBy('lessons.course_id')
            ->selectRaw('lessons.course_id cid, COUNT(*) n')->pluck('n', 'cid');

        return response()->json(['data' => Course::with(['kategori', 'mentor'])->withCount(['meetings', 'lessons'])
            ->whereIn('id', Enrollment::where('user_id', $uid)->select('course_id'))
            ->orderByDesc('waktu_mulai')->orderByDesc('id')->get()
            ->map(fn (Course $c) => [
                'id' => $c->id,
                'title' => $c->nama_kelas,
                'mentor' => $c->mentor?->name,
                'category' => $c->kategori?->nama_kategori,
                'level' => $c->level,
                'meetings' => $c->meetings_count,
                'progress' => $this->progress((int) ($done[$c->id] ?? 0), $c->lessons_count),
            ])]);
    }

    /** GET /api/v1/courses/{id}/overview  (mentor, RPP / silabus, list of meetings) */
    public function overview(Request $request, int $id): JsonResponse
    {
        $c = $this->course($request, $id);
        $documents = collect(['RPP' => $c->rpp_drive_link, 'Silabus' => $this->storageUrl($c->silabus_pdf)])
            ->filter()->unique()->map(fn ($url, $label) => ['label' => $label] + $this->part($url, $label))->values();

        return response()->json([
            'id' => $c->id,
            'title' => $c->nama_kelas,
            'description' => trim(strip_tags((string) $c->deskripsi)),
            'mentor' => $c->mentor?->name,
            'category' => $c->kategori?->nama_kategori,
            'program' => $c->program?->nama_program,
            'level' => $c->level,
            'has_certificate' => Certificate::berlaku()->where('user_id', $request->user()->id)->where('course_id', $c->id)->exists(),
            'documents' => $documents,
            'meetings' => Meeting::with('session')->where('course_id', $c->id)->orderBy('pertemuan')->orderBy('id')->get()->map(fn (Meeting $m) => [
                'id' => $m->id,
                'number' => $m->pertemuan,
                'title' => $m->judul,
                'description' => trim(strip_tags((string) $m->description)),
                'date' => $this->tgl($m->tanggal_pelaksanaan, 'd M Y'),
                'goal' => $m->session?->tujuan,
            ]),
        ]);
    }

    /** GET /api/v1/courses/{id}/curriculum  (meetings with materials, slides, tasks, quizzes and own progress) */
    public function curriculum(Request $request, int $id): JsonResponse
    {
        $c = $this->course($request, $id);
        $uid = $request->user()->id;

        $meetings = Meeting::with('session')->where('course_id', $c->id)->orderBy('pertemuan')->orderBy('id')->get();
        $lessons = Lesson::with('deck')->where('course_id', $c->id)->orderBy('id')->get();
        $done = LessonProgress::where('user_id', $uid)->whereIn('lesson_id', $lessons->pluck('id'))->pluck('completed_at', 'lesson_id');
        $assignments = Assignment::terbit()->whereIn('meeting_id', $meetings->pluck('id'))
            ->with(['meeting:id,pertemuan,judul', 'submissions' => fn ($q) => $q->where('user_id', $uid)])
            ->orderBy('deadline')->orderBy('id')->get()->map(fn ($a) => $this->presentAssignment($a));

        $scores = Score::where('peserta_id', $uid)->whereIn('meeting_id', $meetings->pluck('id'))->get()->keyBy('meeting_id');

        // Older lessons only repeat the meeting number; without a match they are course-wide material
        $byNumber = $meetings->keyBy('pertemuan');
        $materials = $lessons->groupBy(fn ($l) => $l->pertemuan_id ?? $byNumber[$l->pertemuan_ke]->id ?? 0)
            ->map(fn ($list) => $list->map(fn ($l) => $this->material($l, $done[$l->id] ?? null))->values());

        $rows = $meetings->map(fn (Meeting $m) => [
            'id' => $m->id,
            'number' => $m->pertemuan,
            'title' => $m->judul,
            'date' => $this->tgl($m->tanggal_pelaksanaan, 'd M Y'),
            'materials' => $materials[$m->id] ?? [],
            'assignments' => $assignments->where('meeting_id', $m->id)->values(),
            // Score and comment of the mentor for this meeting
            'score' => ($s = $scores[$m->id] ?? null) ? [
                'total' => $s->total_score, 'creativity' => $s->creativity_score, 'program' => $s->program_score, 'design' => $s->design_score,
                'feedback' => $s->feedback,
            ] : null,
            // Files the admin attached to the meeting itself
            'attachments' => collect($m->session?->lampiran ?? [])
                ->filter(fn ($a) => preg_match('#^(https?://|/storage/)#i', $a['url'] ?? ''))
                ->map(fn ($a) => ['name' => $a['label'] ?? 'Lampiran', 'url' => $a['url']])->values(),
        ]);
        if (isset($materials[0])) {
            $rows->push(['id' => 0, 'number' => null, 'title' => 'Materi Umum', 'date' => null, 'materials' => $materials[0], 'assignments' => [], 'attachments' => []]);
        }

        $project = Project::where('user_id', $uid)->where('course_id', $c->id)->latest('updated_at')->first();

        return response()->json([
            'course_id' => $c->id,
            'progress' => $this->progress($done->count(), $lessons->count()),
            'meetings' => $rows->values(),
            'project' => $project ? [
                'id' => $project->id, 'title' => $project->title, 'link_scratch' => $project->link_scratch, 'updated_at' => $project->updated_at?->toIso8601String(),
                'html_code' => $project->html_code
                    .($project->css_code ? "\n<style>\n{$project->css_code}\n</style>" : '')
                    .($project->js_code ? "\n<script>\n{$project->js_code}\n</script>" : ''),
            ] : null,
        ]);
    }

    /** PATCH /api/v1/materials/{id}/progress  {completed: bool}   (alias: /modules/{id}/progress) */
    public function updateProgress(Request $request, int $id): JsonResponse
    {
        $completed = $request->validate(['completed' => ['required', 'boolean']])['completed'];
        $lesson = Lesson::find($id);
        abort_unless($lesson, 404, 'Materi tidak ditemukan.');
        $this->course($request, (int) $lesson->course_id);

        $key = ['user_id' => $request->user()->id, 'lesson_id' => $lesson->id];
        $row = null;
        if ($completed) {
            $row = LessonProgress::createOrFirst($key, ['completed_at' => now()]);
        } else {
            LessonProgress::where($key)->delete();
        }
        $all = Lesson::where('course_id', $lesson->course_id);
        $done = LessonProgress::where('user_id', $key['user_id'])->whereIn('lesson_id', (clone $all)->select('id'))->count();

        return response()->json([
            'ok' => true,
            'material_id' => $lesson->id,
            'completed' => (bool) $completed,
            'completed_at' => $row?->completed_at?->toIso8601String(),
            'progress' => $this->progress($done, $all->count()),
        ]);
    }

    // ---------------------------------------------------------------- shapes

    private function course(Request $request, int $id): Course
    {
        $course = Course::with(['kategori', 'mentor', 'program'])->find($id);
        abort_unless($course, 404, 'Kursus tidak ditemukan.');
        abort_unless(Enrollment::where('user_id', $request->user()->id)->where('course_id', $id)->exists(), 403, 'Anda tidak terdaftar di kursus ini.');

        return $course;
    }

    private function progress(int $done, int $total): array
    {
        return ['completed' => $done, 'total' => $total, 'percent' => $this->percent($done, $total)];
    }

    /** One lesson = one material with 0..n parts (slide deck, PDF, video, link, ...) and an optional text. */
    private function material(Lesson $l, $completedAt): array
    {
        $parts = collect([1, 2, 3, 4, 5])->map(fn ($i) => $l->{"file_materi$i"})->filter()->map(fn ($f) => $this->part($f, 'Materi', $l))
            ->concat(collect([$l->video_url1, $l->video_url2, $l->video_url3])->filter()->map(fn ($u) => $this->part($u, 'Video')))
            ->filter()->values();
        $links = collect([$l->attachment_url1, $l->attachment_url2, $l->attachment_url3])
            ->filter(fn ($u) => $u && preg_match('#^(https?://|/)#i', $u))->map(fn ($u) => ['name' => $this->linkName($u), 'url' => $u])->values();
        $html = trim((string) $l->konten);
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['<br', '</p>', '</li>'], [' <br', ' </p>', ' </li>'], $html)), ENT_QUOTES)));

        return [
            'id' => $l->id,
            'title' => $l->judul ?: 'Materi',
            'type' => $parts->first()['kind'] ?? ($text === '' && $links->isNotEmpty() ? 'link' : 'text'),
            'description' => mb_strimwidth($text, 0, 160, '…'),
            'html' => $text === '' ? null : $html,
            'parts' => $parts,
            'attachments' => $links,
            'completed' => (bool) $completedAt,
            'completed_at' => $completedAt?->toIso8601String(),
        ];
    }

    /**
     * What the viewer needs for one file or link:
     * {kind, name, file_url, embed_url?}; kind = slide | pdf | video | image | file | drive | youtube | zoom | link
     * kind slide adds {status, slides: [{index, image_url, title, text[], notes}], pdf_url}.
     */
    private function part(string $value, string $name, ?Lesson $lesson = null): ?array
    {
        if (preg_match('#^https?://#i', $value)) {
            $url = trim($value);
            if (preg_match('#^https?://docs\.google\.com/(presentation|document|spreadsheets)/d/([\w-]+)#', $url, $m)) {
                return ['kind' => 'drive', 'name' => $name, 'file_url' => $url, 'embed_url' => "https://docs.google.com/{$m[1]}/d/{$m[2]}/preview"];
            }
            $media = $this->media($url);

            return ['kind' => $media['source'], 'name' => $name, 'file_url' => $url, 'embed_url' => match ($media['source']) {
                'drive' => "https://drive.google.com/file/d/{$media['driveId']}/preview",
                'youtube' => "https://www.youtube-nocookie.com/embed/{$media['youtubeId']}",
                default => null,
            }];
        }
        if (! str_starts_with($value, '/') && preg_match('#^[a-z][a-z0-9+.-]*:#i', $value)) {
            return null; // javascript: and similar
        }

        $url = $this->storageUrl(preg_replace('#^/storage/#', '', $value));
        $base = ['name' => basename($value), 'file_url' => $url, 'embed_url' => null];
        if ($lesson && SlideDeckService::isDeck($value)) {
            $deck = $lesson->deck?->path === $value ? $lesson->deck : null;
            $slides = $deck?->slides ?? [];
            // A conversion that died (server restarted) must not stay "processing" forever
            $status = $deck?->status === 'processing' && $deck->updated_at->lt(now()->subMinutes(10))
                ? ($slides ? 'text' : 'failed') : ($deck?->status ?? 'failed');

            return ['kind' => 'slide'] + $base + [
                'status' => $status,
                'slides' => array_map(fn ($s) => [
                    'index' => $s['index'], 'image_url' => $this->storageUrl($s['image'] ?? null),
                    'title' => $s['title'], 'text' => $s['text'] ?? [], 'notes' => $s['notes'] ?? null,
                ], $slides),
                'pdf_url' => $this->storageUrl($deck?->pdf_path),
            ];
        }

        return ['kind' => match (strtolower(pathinfo($value, PATHINFO_EXTENSION))) {
            'pdf' => 'pdf',
            'mp4', 'webm' => 'video',
            'png', 'jpg', 'jpeg', 'webp', 'gif' => 'image',
            default => 'file',
        }] + $base;
    }

    private function linkName(string $url): string
    {
        return match (true) {
            str_contains($url, 'docs.google.com/forms') => 'Formulir Google',
            str_contains($url, 'drive.google.com') => 'Google Drive',
            default => preg_replace('/^www\./', '', parse_url($url, PHP_URL_HOST) ?: basename($url)),
        };
    }
}
