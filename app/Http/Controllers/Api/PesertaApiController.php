<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Admin\SertifikatAdminController;
use App\Http\Controllers\Api\Concerns\FormatsLms;
use App\Http\Controllers\Api\Concerns\StoresAttendancePhoto;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Attendance;
use App\Models\Biodata;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Eraport;
use App\Models\Lesson;
use App\Models\Meeting;
use App\Models\Score;
use App\Services\SertifikatService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Peserta (role_id 3) endpoints for the React "siswa" pages.
 * Every list is scoped to the logged-in user (Auth::id()).
 */
class PesertaApiController extends Controller
{
    use FormatsLms, StoresAttendancePhoto;

    /** Courses the peserta is enrolled in. */
    private function enrolledCourses(int $userId)
    {
        $ids = Enrollment::where('user_id', $userId)->pluck('course_id');

        return Course::with(['kategori', 'mentor', 'program'])
            ->withCount(['meetings', 'lessons'])
            ->whereIn('id', $ids)
            ->orderByDesc('waktu_mulai')
            ->get();
    }

    /** GET /api/v1/peserta/dashboard  (DashboardHome) */
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $courses = $this->enrolledCourses($user->id);

        $att = Attendance::where('user_id', $user->id)
            ->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status');
        $attTotal = (int) $att->sum();

        // progress per course = attended meetings / meetings
        $attendedByCourse = Attendance::where('user_id', $user->id)->where('status', 'Hadir')
            ->selectRaw('course_id, COUNT(DISTINCT COALESCE(meeting_id, tanggal)) c')
            ->groupBy('course_id')->pluck('c', 'course_id');

        $courseList = $courses->map(function (Course $c) use ($attendedByCourse) {
            $progress = $c->meetings_count
                ? min(100, $this->percent($attendedByCourse[$c->id] ?? 0, $c->meetings_count))
                : null;
            $end = $c->waktu_akhir ? Carbon::parse($c->waktu_akhir) : null;
            $deadline = $end ? ($end->isPast() ? 'Selesai' : $end->locale('id')->diffForHumans(null, true)) : '-';

            return [
                'id' => $c->id,
                'title' => $c->nama_kelas,
                'category' => $c->kategori?->nama_kategori ?? 'Kursus',
                'categoryColor' => $this->categoryColor($c->kategori_id ?? $c->id),
                'thumbnail' => 'https://placehold.co/80x60/e0e7ff/3730a3?text='.urlencode(mb_substr($c->nama_kelas, 0, 8)),
                'materials' => $c->lessons_count,
                'deadline' => $deadline,
                'deadlineColor' => $end && ! $end->isPast() && $end->diffInDays() < 2 ? 'text-red-500' : 'text-slate-700',
                'progress' => $progress,
                'action' => $progress === null || $progress === 0 ? 'Start' : ($progress >= 100 ? 'Review' : 'Continue'),
            ];
        })->values();

        // Videos = lesson links of the enrolled courses
        $videos = Lesson::whereIn('course_id', $courses->pluck('id'))
            ->with('course:id,nama_kelas')
            ->orderBy('course_id')->orderBy('pertemuan_ke')
            ->get()
            ->flatMap(function (Lesson $l) {
                return collect([$l->video_url1, $l->video_url2, $l->video_url3])
                    ->filter()
                    ->map(fn ($url, $i) => ($m = $this->media($url)) ? array_merge($m, [
                        'id' => "lesson-{$l->id}-{$i}",
                        'title' => $l->judul,
                        'channel' => $l->course?->nama_kelas ?? 'Anagata Academy',
                        'duration' => $m['source'] === 'zoom' ? 'Live Session' : 'Video',
                        'watched' => 0,
                        'category' => $m['source'] === 'zoom' ? 'Zoom Live' : 'Tutorial',
                    ]) : null)
                    ->filter();
            })
            ->values()
            ->take(24);

        $avgScore = Score::where('peserta_id', $user->id)->avg('total_score');

        // Per-criterion averages of the mentor scores ("Rangkuman Pengembangan")
        $comp = Score::where('peserta_id', $user->id)
            ->selectRaw('AVG(creativity_score) c, AVG(program_score) p, AVG(design_score) d')->first();

        // Calendar: meetings + assignment deadlines of the enrolled courses (current month +- 1)
        $from = now()->subMonth()->startOfMonth();
        $to = now()->addMonth()->endOfMonth();
        $courseNames = $courses->pluck('nama_kelas', 'id');
        $meetingEvents = Meeting::whereIn('course_id', $courses->pluck('id'))
            ->whereBetween('tanggal_pelaksanaan', [$from, $to])->get()
            ->map(fn ($m) => [
                'date' => Carbon::parse($m->tanggal_pelaksanaan)->toDateString(),
                'type' => 'meeting',
                'title' => 'Pertemuan '.$m->pertemuan.': '.$m->judul,
                'desc' => ($courseNames[$m->course_id] ?? '').($m->jam_mulai ? ' · '.$this->jam($m->jam_mulai) : ''),
            ]);
        $deadlineEvents = Assignment::whereIn('meeting_id', Meeting::whereIn('course_id', $courses->pluck('id'))->select('id'))
            ->whereBetween('deadline', [$from, $to])->get()
            ->map(fn ($a) => [
                'date' => Carbon::parse($a->deadline)->toDateString(),
                'type' => 'deadline',
                'title' => 'Deadline: '.$a->judul,
                'desc' => Carbon::parse($a->deadline)->format('H:i'),
            ]);

        // Same data the Blade peserta dashboard shows (PesertaController@index)
        $scratch = \App\Models\StudentScratchCredentials::where('user_id', $user->id)->first();

        return response()->json([
            'scratch' => $scratch ? [
                'username' => $scratch->scratch_username,
                'password' => $scratch->scratch_password,
            ] : null,
            'competency' => [
                'creativity' => (int) round((float) $comp->c),
                'program' => (int) round((float) $comp->p),
                'design' => (int) round((float) $comp->d),
            ],
            'events' => $meetingEvents->concat($deadlineEvents)->sortBy('date')->values(),
            'stats' => [
                'kursus' => $courses->count(),
                'sertifikat' => Certificate::berlaku()->where('user_id', $user->id)->count(),
                'kehadiran' => $this->percent($att['Hadir'] ?? 0, $attTotal),
                'rataNilai' => $avgScore ? round($avgScore, 1) : 0,
                'poin' => (int) Score::where('peserta_id', $user->id)->sum('total_score'),
            ],
            'courses' => $courseList,
            'videos' => $videos,
        ]);
    }

    /** GET /api/v1/peserta/kegiatan  (activities the student joined + active ones of their jenjang) */
    public function kegiatan(Request $request): JsonResponse
    {
        $user = $request->user();
        $joined = DB::table('activity_user')->where('user_id', $user->id)->get()->keyBy('activity_id');

        $rows = DB::table('activities')->whereNull('deleted_at')
            ->where(fn ($q) => $q->whereIn('id', $joined->keys())
                ->orWhere(fn ($q2) => $q2->where('status', 'Aktif')
                    ->when($user->jenjang_id, fn ($q3) => $q3->where(fn ($q4) => $q4->where('jenjang_id', $user->jenjang_id)->orWhereNull('jenjang_id')))))
            ->orderByDesc('waktu_mulai')->limit(60)->get();

        $fmt = fn ($d) => $d ? Carbon::parse($d)->locale('id')->translatedFormat('j M Y, H.i') : '-';

        return response()->json($rows->map(function ($a) use ($joined, $fmt) {
            $start = $a->waktu_mulai ? Carbon::parse($a->waktu_mulai) : null;
            $end = $a->waktu_akhir ? Carbon::parse($a->waktu_akhir) : null;
            $state = $end && $end->isPast() ? 'Selesai' : ($start && $start->isFuture() ? 'Akan Datang' : 'Berlangsung');

            return [
                'id' => $a->id,
                'title' => $a->nama_kegiatan,
                'description' => strip_tags((string) $a->deskripsi),
                'location' => $a->lokasi ?: '-',
                'start' => $fmt($a->waktu_mulai),
                'end' => $fmt($a->waktu_akhir),
                'state' => $state,
                'joined' => $joined->has($a->id),
                'registeredAt' => $joined->has($a->id) ? $this->tgl($joined[$a->id]->tanggal_daftar ?: $joined[$a->id]->created_at) : null,
                'quota' => $a->jumlah_peserta,
            ];
        })->values());
    }

    /** GET /api/v1/peserta/kursus  (Kursus catalog: enrolled + other active courses of the same jenjang) */
    public function kursus(Request $request): JsonResponse
    {
        $user = $request->user();
        $enrolledIds = Enrollment::where('user_id', $user->id)->pluck('course_id')->all();

        $courses = Course::with(['kategori', 'mentor', 'program', 'lessons' => fn ($q) => $q->orderBy('pertemuan_ke')])
            ->withCount('meetings')
            ->where(function ($q) use ($enrolledIds, $user) {
                $q->whereIn('id', $enrolledIds)
                  ->orWhere(fn ($q2) => $q2->where('status', 'Aktif')
                      ->when($user->jenjang_id, fn ($q3) => $q3->where('jenjang_id', $user->jenjang_id)));
            })
            ->orderByDesc('waktu_mulai')
            ->limit(60)
            ->get();

        return response()->json($courses->map(function (Course $c) use ($enrolledIds) {
            $start = $c->waktu_mulai ? Carbon::parse($c->waktu_mulai)->locale('id') : null;
            $end = $c->waktu_akhir ? Carbon::parse($c->waktu_akhir)->locale('id') : null;

            return [
                'id' => $c->id,
                'category' => $c->kategori?->nama_kategori ?? 'Kursus',
                'status' => in_array($c->id, $enrolledIds) ? 'Diikuti' : ($c->status === 'Aktif' ? 'Tersedia' : 'Ditutup'),
                'enrolled' => in_array($c->id, $enrolledIds),
                'title' => $c->nama_kelas,
                'description' => strip_tags((string) $c->deskripsi),
                'provider' => $c->mentor?->name ?? 'Anagata Academy',
                'date' => $start ? $start->translatedFormat('M d').($end ? ' - '.$end->translatedFormat('M d, Y') : '') : '-',
                'language' => 'Bahasa Indonesia',
                'image' => 'https://placehold.co/800x450/6C63FF/ffffff?text='.urlencode($c->kode_unik ?? 'Kursus'),
                'detail' => [
                    'startTime' => $start ? $start->translatedFormat('l, j M Y \p\u\k\u\l H.i').' WIB' : '-',
                    'countdown' => $start ? ($start->isFuture() ? 'Dimulai '.$start->diffForHumans() : 'Sedang/Sudah Berjalan') : '-',
                    'location' => 'Sesuai jadwal kelas',
                    'courseLevel' => $c->level ?? '-',
                    'format' => $c->program?->nama_program ?? 'Kelas Reguler',
                    'about' => strip_tags((string) $c->deskripsi),
                    'meetings' => $c->meetings_count.' Pertemuan',
                    'modules' => $c->lessons->map(fn ($l) => 'Pertemuan '.($l->pertemuan_ke ?? '-').': '.$l->judul)->values(),
                    'prerequisites' => [],
                ],
            ];
        })->values());
    }

    /** GET /api/v1/peserta/materi?course_id=  (MateriTugas) */
    public function materi(Request $request): JsonResponse
    {
        $user = $request->user();
        $courses = $this->enrolledCourses($user->id);
        $courseId = (int) ($request->query('course_id') ?: $courses->first()?->id);
        abort_unless(! $courseId || $courses->contains('id', $courseId), 403);

        $lessons = Lesson::where('course_id', $courseId)->orderBy('pertemuan_ke')->orderBy('id')->get();
        $meetings = Meeting::where('course_id', $courseId)->orderBy('pertemuan')->get()->keyBy('id');

        $items = [];
        foreach ($lessons as $l) {
            $no = (int) ($l->pertemuan_ke ?: ($meetings[$l->pertemuan_id]->pertemuan ?? 0));
            $pTitle = "Pertemuan {$no}: ".($meetings[$l->pertemuan_id]->judul ?? $l->judul);
            $links = collect([$l->video_url1, $l->video_url2, $l->video_url3])->filter()->values();
            $files = collect([$l->file_materi1, $l->file_materi2, $l->file_materi3, $l->file_materi4, $l->file_materi5])
                ->filter()->map(fn ($f) => $this->storageUrl($f))->values();
            $attach = collect([$l->attachment_url1, $l->attachment_url2, $l->attachment_url3])->filter()->values();

            if ($links->isEmpty()) {
                $items[] = [
                    'id' => "l{$l->id}", 'lessonId' => $l->id, 'pertemuan' => $no, 'pertemuanTitle' => $pTitle,
                    'title' => $l->judul, 'type' => 'Materi', 'duration' => 'Materi', 'source' => 'slide',
                    'description' => mb_strimwidth(strip_tags((string) $l->konten), 0, 160, '…'),
                    'konten' => $l->konten, 'files' => $files, 'attachments' => $attach,
                ];
            }
            foreach ($links as $i => $url) {
                $m = $this->media($url);
                $items[] = array_merge($m, [
                    'id' => "l{$l->id}-{$i}", 'lessonId' => $l->id, 'pertemuan' => $no, 'pertemuanTitle' => $pTitle,
                    'title' => $l->judul.($links->count() > 1 ? ' ('.($i + 1).')' : ''),
                    'type' => $m['source'] === 'zoom' ? 'Zoom Live' : 'Video',
                    'duration' => $m['source'] === 'zoom' ? 'Live' : 'Video',
                    'description' => mb_strimwidth(strip_tags((string) $l->konten), 0, 160, '…'),
                    'konten' => $l->konten, 'files' => $files, 'attachments' => $attach,
                ]);
            }
        }

        $assignments = Assignment::whereIn('meeting_id', $meetings->keys())
            ->with(['meeting:id,pertemuan,judul', 'submissions' => fn ($q) => $q->where('user_id', $user->id)])
            ->orderBy('deadline')->get()
            ->map(fn (Assignment $a) => [
                'id' => $a->id,
                'judul' => $a->judul,
                'deskripsi' => $a->deskripsi,
                'pertemuan' => $a->meeting?->pertemuan,
                'deadline' => $a->deadline,
                'file' => $this->storageUrl($a->file_attachment),
                'submission' => ($s = $a->submissions->first()) ? [
                    'id' => $s->id, 'file' => $this->storageUrl($s->file_submission), 'link_scratch' => $s->link_scratch,
                    'catatan' => $s->catatan, 'nilai' => $s->nilai, 'feedback' => $s->feedback,
                    'submitted_at' => optional($s->created_at)->toDateTimeString(),
                ] : null,
            ]);

        $course = $courses->firstWhere('id', $courseId);

        return response()->json([
            'courses' => $courses->map(fn ($c) => [
                'id' => $c->id, 'title' => $c->nama_kelas, 'mentor' => $c->mentor?->name,
                'category' => $c->kategori?->nama_kategori, 'meetings' => $c->meetings_count, 'lessons' => $c->lessons_count,
            ])->values(),
            'course' => $course ? [
                'id' => $course->id, 'title' => $course->nama_kelas, 'description' => strip_tags((string) $course->deskripsi),
                'mentor' => $course->mentor?->name, 'level' => $course->level,
                'category' => $course->kategori?->nama_kategori, 'program' => $course->program?->nama_program,
                'meetings' => $course->meetings_count,
                'rppUrl' => $course->rpp_drive_link,
                'silabusUrl' => $this->storageUrl($course->silabus_pdf),
                'hasCertificate' => Certificate::berlaku()->where('user_id', $user->id)->where('course_id', $course->id)->exists(),
                'pertemuan' => $meetings->values()->map(fn ($m) => [
                    'id' => $m->id, 'no' => $m->pertemuan, 'judul' => $m->judul, 'deskripsi' => strip_tags((string) $m->description),
                    'tanggal' => $m->tanggal_pelaksanaan ? Carbon::parse($m->tanggal_pelaksanaan)->format('d M Y') : null,
                ]),
            ] : null,
            'lessons' => $items,
            'assignments' => $assignments,
        ]);
    }

    /** POST /api/v1/peserta/tugas/{assignment}  (upload a file and/or Scratch link) */
    public function submitTugas(Request $request, Assignment $assignment): JsonResponse
    {
        $user = $request->user();
        $courseId = $assignment->meeting?->course_id;
        abort_unless($courseId && Enrollment::where('user_id', $user->id)->where('course_id', $courseId)->exists(), 403);

        $data = $request->validate([
            'file_submission' => 'nullable|file|max:10240',
            'link_scratch' => 'nullable|url|max:500',
            'catatan' => 'nullable|string|max:2000',
        ]);
        if (! $request->hasFile('file_submission') && empty($data['link_scratch'])) {
            return response()->json(['message' => 'Unggah file atau isi link project.'], 422);
        }

        $sub = AssignmentSubmission::firstOrNew(['assignment_id' => $assignment->id, 'user_id' => $user->id]);
        if ($request->hasFile('file_submission')) {
            if ($sub->file_submission) {
                Storage::disk('public')->delete($sub->file_submission);
            }
            $sub->file_submission = $request->file('file_submission')->store('submissions', 'public');
        }
        $sub->link_scratch = $data['link_scratch'] ?? $sub->link_scratch;
        $sub->catatan = $data['catatan'] ?? $sub->catatan;
        $sub->save();

        return response()->json(['ok' => true, 'id' => $sub->id]);
    }

    /**
     * POST /api/v1/peserta/projects  {course_id, title, html_code, css_code?, js_code?}
     * Web project from the in-browser editor (table projects, same as ProjectController@storeCourse).
     */
    public function simpanProject(Request $request): JsonResponse
    {
        $data = $request->validate([
            'course_id' => 'required|integer|exists:courses,id',
            'title' => 'required|string|max:255',
            'html_code' => 'required|string|max:500000',
            'css_code' => 'nullable|string|max:200000',
            'js_code' => 'nullable|string|max:200000',
        ]);
        $user = $request->user();
        abort_unless(Enrollment::where('user_id', $user->id)->where('course_id', $data['course_id'])->exists(), 403);

        $project = \App\Models\Project::updateOrCreate(
            ['user_id' => $user->id, 'course_id' => $data['course_id'], 'title' => $data['title']],
            ['html_code' => $data['html_code'], 'css_code' => $data['css_code'] ?? '', 'js_code' => $data['js_code'] ?? '']
        );

        return response()->json(['ok' => true, 'id' => $project->id, 'message' => 'Project tersimpan.']);
    }

    /** GET /api/v1/peserta/eraport  (ERaport) */
    public function eraport(Request $request): JsonResponse
    {
        $user = $request->user();

        $raports = Eraport::with('batch.course')
            ->where('user_id', $user->id)
            ->where('status', 'PUBLISHED')
            ->latest('published_at')->get();

        $certCourses = Certificate::berlaku()->where('user_id', $user->id)->pluck('course_id')->filter()->all();

        $history = $raports->map(function (Eraport $r) use ($certCourses) {
            $course = $r->batch?->course;
            $meetings = $course ? $course->meetings()->count() : 0;

            return [
                'id' => $r->id,
                'course' => $course?->nama_kelas ?? '-',
                'semester' => $r->batch?->semester_label ?? '-',
                'noRaport' => $r->report_number ?? '-',
                'certification' => $course && in_array($course->id, $certCourses) ? 'Sertifikat Kompeten' : '-',
                'duration' => $meetings ? ($meetings * 1.5).' Jam' : '-',
                // Relative URLs (Blade routes, owner-checked): an absolute APP_URL would switch host and drop the session.
                'pdfAvailable' => $r->pdf_path && Storage::disk('public')->exists($r->pdf_path),
                'downloadUrl' => route('peserta.eraport.download', $r->id, false),
                'viewUrl' => route('peserta.eraport.show', $r->id, false),
            ];
        })->values();

        // Competency averages (from mentor scores)
        $s = Score::where('peserta_id', $user->id)
            ->selectRaw('AVG(creativity_score) kreativitas, AVG(program_score) program, AVG(design_score) desain, AVG(total_score) total, COUNT(*) n')
            ->first();

        $enrolled = Enrollment::where('user_id', $user->id)->count();
        $certs = Certificate::berlaku()->where('user_id', $user->id)->count();
        $att = Attendance::where('user_id', $user->id)->selectRaw("SUM(status='Hadir') h, COUNT(*) t")->first();
        $assign = AssignmentSubmission::where('user_id', $user->id)->count();
        $totalAssign = Assignment::whereIn('meeting_id', DB::table('meetings')
            ->whereIn('course_id', Enrollment::where('user_id', $user->id)->pluck('course_id'))->pluck('id'))->count();

        $ach = fn ($title, $desc, $done, $total) => [
            'title' => $title, 'desc' => $desc,
            'progress' => "{$done}/{$total}",
            'percentage' => $this->percent($done, max($total, 1)).'%',
        ];

        return response()->json([
            'student' => [
                'name' => $user->name,
                'sekolah' => $user->sekolah?->nama_sekolah,
                'kelas' => $user->kelas?->nama,
                'jenjang' => $user->jenjang?->nama_jenjang,
            ],
            'competency' => [
                'kreativitas' => round((float) $s->kreativitas, 1),
                'program' => round((float) $s->program, 1),
                'desain' => round((float) $s->desain, 1),
                'total' => round((float) $s->total, 1),
                'jumlahPenilaian' => (int) $s->n,
                'kehadiran' => $this->percent((int) $att->h, (int) $att->t),
            ],
            'raportHistory' => $history,
            'perKursus' => $this->rekapPerKursus($user->id),
            'achievements' => [
                $ach('Learning Master', 'Kursus dengan sertifikat', $certs, max($enrolled, 1)),
                $ach('Skill Builder', 'Pertemuan yang sudah dinilai', (int) $s->n, max((int) $s->n, 1)),
                $ach('Disiplin', 'Kehadiran di kelas', (int) $att->h, max((int) $att->t, 1)),
                $ach('Communicator', 'Tugas yang dikumpulkan', $assign, max($totalAssign, 1)),
            ],
        ]);
    }

    /**
     * Learning recap per enrolled course (E-Raport page): mentor scores, attendance,
     * assignments, certificate and published raport. Empty array when not enrolled.
     */
    private function rekapPerKursus(int $userId): array
    {
        $courses = Course::with(['kategori:id,nama_kategori', 'mentor:id,name'])->withCount('meetings')
            ->whereIn('id', Enrollment::where('user_id', $userId)->pluck('course_id'))
            ->orderByDesc('waktu_mulai')->get();
        if ($courses->isEmpty()) {
            return [];
        }
        $ids = $courses->pluck('id');

        $scores = DB::table('scores')->join('meetings', 'meetings.id', '=', 'scores.meeting_id')
            ->where('scores.peserta_id', $userId)->whereNull('scores.deleted_at')->whereIn('meetings.course_id', $ids)
            ->groupBy('meetings.course_id')
            ->selectRaw('meetings.course_id cid, COUNT(*) n, AVG(creativity_score) c, AVG(program_score) p, AVG(design_score) d, AVG(total_score) t')
            ->get()->keyBy('cid');

        $att = DB::table('attendances')->where('user_id', $userId)->whereNull('deleted_at')->whereIn('course_id', $ids)
            ->groupBy('course_id')
            ->selectRaw("course_id cid, SUM(status='Hadir') h, SUM(status='Izin') i, SUM(status='Sakit') s, COUNT(*) total")
            ->get()->keyBy('cid');

        $tugasTotal = DB::table('assignments')->join('meetings', 'meetings.id', '=', 'assignments.meeting_id')
            ->whereIn('meetings.course_id', $ids)->groupBy('meetings.course_id')
            ->selectRaw('meetings.course_id cid, COUNT(*) n')->pluck('n', 'cid');
        $tugasDone = DB::table('assignment_submissions')
            ->join('assignments', 'assignments.id', '=', 'assignment_submissions.assignment_id')
            ->join('meetings', 'meetings.id', '=', 'assignments.meeting_id')
            ->where('assignment_submissions.user_id', $userId)->whereIn('meetings.course_id', $ids)
            ->groupBy('meetings.course_id')
            ->selectRaw('meetings.course_id cid, COUNT(DISTINCT assignments.id) n, AVG(assignment_submissions.nilai) avg_nilai')
            ->get()->keyBy('cid');

        $certs = Certificate::where('user_id', $userId)->where('status', 'Diterbitkan')->pluck('course_id')->filter()->flip();
        $raports = Eraport::with('batch:id,course_id')->where('user_id', $userId)->where('status', 'PUBLISHED')->get()
            ->filter(fn ($r) => $r->batch)->keyBy(fn ($r) => $r->batch->course_id);

        $predikat = fn (?float $v) => $v === null ? null : ($v >= 85 ? 'A' : ($v >= 75 ? 'B' : ($v >= 60 ? 'C' : 'D')));
        $r1 = fn ($v) => $v === null ? null : round((float) $v, 1);

        return $courses->map(function (Course $c) use ($scores, $att, $tugasTotal, $tugasDone, $certs, $raports, $predikat, $r1) {
            $s = $scores[$c->id] ?? null;
            $a = $att[$c->id] ?? null;
            $avg = $s ? (float) $s->t : null;

            return [
                'courseId' => $c->id,
                'kursus' => $c->nama_kelas,
                'kategori' => $c->kategori?->nama_kategori ?? 'Kursus',
                'mentor' => $c->mentor?->name ?? '-',
                'pertemuan' => (int) $c->meetings_count,
                'dinilai' => (int) ($s->n ?? 0),
                'nilai' => [
                    'kreativitas' => $r1($s->c ?? null),
                    'program' => $r1($s->p ?? null),
                    'desain' => $r1($s->d ?? null),
                    'rataRata' => $r1($avg),
                    'predikat' => $predikat($avg),
                ],
                'kehadiran' => [
                    'hadir' => (int) ($a->h ?? 0), 'izin' => (int) ($a->i ?? 0), 'sakit' => (int) ($a->s ?? 0),
                    'total' => (int) ($a->total ?? 0),
                    'persen' => $a && $a->total ? $this->percent((int) $a->h, (int) $a->total) : null,
                ],
                'tugas' => [
                    'dikumpulkan' => (int) ($tugasDone[$c->id]->n ?? 0),
                    'total' => (int) ($tugasTotal[$c->id] ?? 0),
                    'rataNilai' => $r1($tugasDone[$c->id]->avg_nilai ?? null),
                ],
                'sertifikat' => isset($certs[$c->id]),
                'raport' => isset($raports[$c->id]) ? [
                    'id' => $raports[$c->id]->id,
                    'noRaport' => $raports[$c->id]->report_number,
                    'downloadUrl' => route('peserta.eraport.download', $raports[$c->id]->id, false),
                ] : null,
            ];
        })->values()->all();
    }

    /** GET /api/v1/peserta/absensi  (RiwayatAbsensi calendar: keyed by YYYY-MM-DD) */
    public function riwayatAbsensi(Request $request): JsonResponse
    {
        $rows = Attendance::with(['course:id,nama_kelas', 'activity:id,nama_kegiatan', 'meeting:id,judul,pertemuan'])
            ->where('user_id', $request->user()->id)
            ->orderBy('tanggal')->get();

        $ui = [
            'hadir' => ['Hadir', 'bg-green-500'],
            'izin' => ['Izin', 'bg-yellow-400'],
            'sakit' => ['Sakit', 'bg-blue-400'],
            'alfa' => ['Tanpa Keterangan', 'bg-red-500'],
        ];

        $map = [];
        foreach ($rows as $a) {
            $key = Carbon::parse($a->tanggal)->toDateString();
            $k = $this->attendanceKey($a->status);
            $what = $a->course?->nama_kelas ?? $a->activity?->nama_kegiatan ?? 'Kegiatan';
            if ($a->meeting) {
                $what .= ' — Pertemuan '.$a->meeting->pertemuan;
            }
            $desc = $what.($a->waktu_absen ? ' ('.Carbon::parse($a->waktu_absen)->format('H:i').')' : '');

            if (isset($map[$key])) {          // several sessions on one day
                $map[$key]['desc'] .= "\n".$desc;
                continue;
            }
            $map[$key] = [
                'status' => $k === 'alfa' ? 'alpha' : $k,
                'label' => $ui[$k][0],
                'desc' => $desc,
                'dotColor' => $ui[$k][1],
            ];
        }

        $counts = $rows->groupBy(fn ($a) => $this->attendanceKey($a->status))->map->count();

        // Recap per course / activity
        $perKursus = $rows->groupBy(fn ($a) => $a->course_id ? 'c'.$a->course_id : ($a->activity_id ? 'a'.$a->activity_id : 'x'))
            ->map(function ($list) {
                $first = $list->first();
                $c = $list->groupBy(fn ($a) => $this->attendanceKey($a->status))->map->count();
                $total = $list->count();

                return [
                    'nama' => $first->course?->nama_kelas ?? $first->activity?->nama_kegiatan ?? 'Lainnya',
                    'tipe' => $first->course_id ? 'Kursus' : ($first->activity_id ? 'Kegiatan' : 'Lainnya'),
                    'hadir' => $c['hadir'] ?? 0, 'izin' => $c['izin'] ?? 0, 'sakit' => $c['sakit'] ?? 0, 'alfa' => $c['alfa'] ?? 0,
                    'total' => $total,
                    'persen' => $this->percent($c['hadir'] ?? 0, $total),
                    'terakhir' => $this->tgl($list->max('tanggal'), 'j M Y'),
                ];
            })->sortByDesc('total')->values();

        return response()->json([
            'perKursus' => $perKursus,
            'attendance' => (object) $map,
            'summary' => [
                'hadir' => $counts['hadir'] ?? 0, 'izin' => $counts['izin'] ?? 0,
                'sakit' => $counts['sakit'] ?? 0, 'alfa' => $counts['alfa'] ?? 0, 'total' => $rows->count(),
            ],
            'latest' => $rows->last() ? Carbon::parse($rows->last()->tanggal)->toDateString() : null,
        ]);
    }

    /**
     * GET /api/v1/peserta/absen-hari-ini  -> what can be attended today.
     * A course with meetings today gives one option per meeting (meeting_id set), so the row
     * shows up in the rekap per pertemuan. A course without one keeps the old per-day option.
     */
    public function absenHariIni(Request $request): JsonResponse
    {
        $user = $request->user();
        $today = Carbon::today();

        $courses = $this->enrolledCourses($user->id)->where('status', 'Aktif');
        $meetings = Meeting::whereIn('course_id', $courses->pluck('id'))->whereDate('tanggal_pelaksanaan', $today)
            ->orderBy('jam_mulai')->orderBy('pertemuan')->get()->groupBy('course_id');
        // Today's rows, plus rows of today's meetings the mentor may have saved with another date
        $done = Attendance::with('recordedByMentor:id,name')->where('user_id', $user->id)
            ->where(fn ($q) => $q->whereDate('tanggal', $today)->orWhereIn('meeting_id', $meetings->flatten()->pluck('id')))->get();

        $state = fn (?Attendance $a) => [
            'sudahAbsen' => (bool) $a,
            'status' => $a?->status,
            'absenAt' => $a?->waktu_absen ? Carbon::parse($a->waktu_absen)->format('H:i') : null,
            'dicatatOleh' => $a?->recordedByMentor?->name,
        ];

        $options = $courses->flatMap(function ($c) use ($meetings, $done, $state) {
            $base = ['type' => 'course', 'id' => $c->id, 'nama' => $c->nama_kelas];
            $harian = $done->first(fn ($a) => $a->course_id == $c->id && ! $a->activity_id && ! $a->meeting_id);
            if (! isset($meetings[$c->id])) {
                return [$base + ['meetingId' => null, 'pertemuan' => null, 'waktu' => null]
                    + $state($harian ?? $done->first(fn ($a) => $a->course_id == $c->id && ! $a->activity_id))];
            }

            return $meetings[$c->id]->map(fn ($m) => $base + [
                'meetingId' => $m->id,
                'pertemuan' => "Pertemuan {$m->pertemuan}: {$m->judul}",
                'waktu' => $m->jam_mulai ? $this->jam($m->jam_mulai).' - '.$this->jam($m->jam_selesai) : null,
            ] + $state($done->firstWhere('meeting_id', $m->id) ?? $harian));
        })->values();

        $activities = $user->activities()->where('activities.status', 'Aktif')->get()->map(fn ($act) => [
            'type' => 'activity', 'id' => $act->id, 'nama' => $act->nama_kegiatan, 'meetingId' => null, 'pertemuan' => null, 'waktu' => null,
        ] + $state($done->first(fn ($a) => $a->activity_id == $act->id && ! $a->course_id)));

        return response()->json([
            'tanggal' => $today->locale('id')->translatedFormat('l, j F Y'),
            'jam' => now()->format('H:i'),
            'options' => $options->concat($activities)->values(),
        ]);
    }

    /**
     * POST /api/v1/peserta/absen  {course_id, meeting_id?} or {activity_id}, status, catatan?, photo_capture?
     * One attendance per meeting (or per course/activity per day when there is no meeting today).
     */
    public function absen(Request $request): JsonResponse
    {
        $data = $request->validate([
            'course_id' => 'nullable|required_without:activity_id|integer|exists:courses,id',
            'meeting_id' => 'nullable|integer',
            'activity_id' => 'nullable|required_without:course_id|integer|exists:activities,id',
            'status' => 'required|in:Hadir,Tidak Hadir,Izin,Sakit',
            'catatan' => 'nullable|string|max:1000',
            'photo_capture' => 'nullable|string|max:7000000',
            'longitude' => 'nullable|numeric',
            'latitude' => 'nullable|numeric',
        ], ['catatan.max' => 'Catatan maksimal 1000 karakter.', 'photo_capture.max' => 'Ukuran foto terlalu besar (maksimal 5 MB).']);
        $user = $request->user();
        $courseId = $data['course_id'] ?? null;
        $activityId = $courseId ? null : $data['activity_id'];
        $meeting = null;

        if ($courseId) {
            $enrollment = Enrollment::where('user_id', $user->id)->where('course_id', $courseId)->first();
            abort_unless($enrollment, 403);
            $hariIni = Meeting::where('course_id', $courseId)->whereDate('tanggal_pelaksanaan', today())->orderBy('jam_mulai')->orderBy('pertemuan')->get();
            if (! empty($data['meeting_id'])) {
                $meeting = $hariIni->firstWhere('id', $data['meeting_id']);
                if (! $meeting) {
                    return response()->json(['message' => 'Pertemuan ini tidak dijadwalkan hari ini. Muat ulang halaman.'], 422);
                }
            } elseif ($hariIni->isNotEmpty()) {
                $sudah = Attendance::where('user_id', $user->id)->whereIn('meeting_id', $hariIni->pluck('id'))->pluck('meeting_id');
                $meeting = $hariIni->whereNotIn('id', $sudah)->first() ?? $hariIni->first();
            }
        } else {
            // Only activities the student has joined (the same list absen-hari-ini offers)
            abort_unless($user->activities()->whereKey($activityId)->exists(), 403, 'Anda tidak terdaftar di kegiatan ini.');
        }

        // Already recorded: for this meeting (by the student or the mentor), or today without a meeting
        $sudahAbsen = Attendance::where('user_id', $user->id)->where(function ($q) use ($meeting, $courseId, $activityId) {
            $q->where(function ($d) use ($meeting, $courseId, $activityId) {
                $d->whereDate('tanggal', today())->where('course_id', $courseId)->where('activity_id', $activityId);
                if ($meeting) {
                    $d->whereNull('meeting_id');
                }
            });
            if ($meeting) {
                $q->orWhere('meeting_id', $meeting->id);
            }
        })->exists();
        if ($sudahAbsen) {
            return response()->json(['message' => 'Absensi untuk kelas/kegiatan ini sudah tercatat hari ini.'], 422);
        }

        $photo = null;
        if (! empty($data['photo_capture'])) {
            $photo = $this->storeAttendancePhoto($user->id, $data['photo_capture']);
            if ($photo === false) {
                return response()->json(['message' => 'Foto tidak valid atau lebih dari 5 MB.'], 422);
            }
        }

        // UNIQUE(meeting_id, user_id) also counts soft-deleted rows, so reuse such a row
        $a = $meeting
            ? Attendance::withTrashed()->firstOrNew(['meeting_id' => $meeting->id, 'user_id' => $user->id])
            : new Attendance(['user_id' => $user->id]);
        $a->deleted_at = null;
        $a->fill([
            'course_id' => $courseId,
            'activity_id' => $activityId,
            'enrollment_id' => $courseId ? $enrollment->id : null,
            'tanggal' => today()->toDateString(),
            'waktu_absen' => now(),
            'longitude' => $data['longitude'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'status' => $data['status'],
            'catatan' => $data['catatan'] ?? null,
            'file_attache' => $photo,
            'recorded_by_user_id' => null,
        ])->save();

        return response()->json(['ok' => true, 'id' => $a->id, 'message' => 'Absensi berhasil disimpan.']);
    }

    /** GET /api/v1/peserta/sertifikat */
    public function sertifikat(Request $request): JsonResponse
    {
        $user = $request->user();
        $certs = Certificate::with(['course:id,nama_kelas'])
            ->where('user_id', $user->id)->latest('tanggal_terbit')->latest('id')->get();
        // A revoked certificate is only shown while no newer one replaces it
        $berlaku = $certs->whereNull('revoked_at')->map(fn ($c) => $c->course_id.'-'.$c->activities_id)->flip();
        $certs = $certs->reject(fn ($c) => $c->revoked_at && isset($berlaku[$c->course_id.'-'.$c->activities_id]));
        $acts = \App\Models\Activity::whereIn('id', $certs->pluck('activities_id')->filter())->pluck('nama_kegiatan', 'id');

        $list = $certs->values()->map(function (Certificate $c, $i) use ($acts) {
            $issued = $c->status === 'Diterbitkan';
            $sistem = $c->sumber === 'sistem';
            $path = $issued ? ($sistem ? 'pdf' : $this->certificatePath($c)) : null;
            $type = $path ? ($sistem ? 'pdf' : $this->fileType($path)) : null;
            $fileUrl = $path ? "/api/v1/peserta/sertifikat/{$c->id}/file" : null;

            return [
                'id' => $c->id,
                'nama' => $c->judul ?: $c->course?->nama_kelas ?? ($acts[$c->activities_id] ?? 'Sertifikat'),
                'tipe' => $c->course_id ? 'Kursus' : 'Kegiatan',
                'kode' => $c->kode_sertifikat ?? '-',
                'tanggal' => $this->tgl($c->tanggal_terbit) ?? '-',
                // certificates.status: 'Diterbitkan' | 'Belum Diterbitkan'
                'status' => $issued ? 'DITERBITKAN' : ($c->revoked_at ? 'DICABUT' : 'BELUM DITERBITKAN'),
                'verifyUrl' => $issued ? SertifikatService::verifyUrl($c->verify_token) : null,
                'isFeatured' => $i === 0 && $issued,
                'fileType' => $type,                                     // pdf | image | other | null
                'fileAvailable' => (bool) $path,
                'fileNote' => $issued
                    ? ($path ? null : 'File sertifikat belum tersedia di server. Hubungi admin.')
                    : ($c->revoked_at ? 'Sertifikat ini dicabut'.($c->revoke_reason ? ': '.$c->revoke_reason : '.') : 'Sertifikat sedang diproses dan belum diterbitkan.'),
                'image' => in_array($type, ['pdf', 'image'], true) ? $fileUrl : null,   // inline preview
                'file' => $fileUrl ? $fileUrl.'?download=1' : null,                     // download
            ];
        });

        // Enrolled courses without certificate yet
        $pending = Enrollment::with('course:id,nama_kelas')->where('user_id', $user->id)
            ->whereNotIn('course_id', $certs->pluck('course_id')->filter())
            ->get()->filter(fn ($e) => $e->course)
            ->map(fn ($e) => [
                'id' => 'e'.$e->id, 'nama' => $e->course->nama_kelas, 'tipe' => 'Kursus', 'kode' => '-',
                'tanggal' => '-', 'status' => 'BELUM SELESAI', 'isFeatured' => false, 'image' => null, 'file' => null,
                'fileType' => null, 'fileAvailable' => false, 'fileNote' => 'Selesaikan kursus untuk mendapatkan sertifikat.',
                'courseId' => $e->course_id,
            ]);

        return response()->json($list->concat($pending)->values());
    }

    /**
     * GET /api/v1/peserta/sertifikat/{certificate}/file[?download=1]
     * Streams the student's own, issued certificate (inline preview or download).
     */
    public function sertifikatFile(Request $request, Certificate $certificate)
    {
        abort_unless((int) $certificate->user_id === (int) $request->user()->id, 403, 'Bukan sertifikat Anda.');
        abort_unless($certificate->status === 'Diterbitkan', 404, 'Sertifikat belum diterbitkan.');

        if ($certificate->sumber === 'sistem') {
            return SertifikatAdminController::pdf(app(SertifikatService::class)->pdf($certificate), SertifikatService::namaFile($certificate), $request->boolean('download'));
        }

        $path = $this->certificatePath($certificate);
        abort_unless($path, 404, 'File sertifikat belum tersedia di server.');

        $ext = pathinfo($path, PATHINFO_EXTENSION);
        $name = \Illuminate\Support\Str::slug('sertifikat-'.($certificate->kode_sertifikat ?: $certificate->id)).($ext ? ".{$ext}" : '');
        $disk = Storage::disk('public');

        return $request->boolean('download')
            ? $disk->download($path, $name)
            : $disk->response($path, $name, [], 'inline');
    }

    /**
     * certificates.file_sertifikat holds a file name; the old Blade views look for it in
     * storage/app/public/ and storage/app/public/sertifikat/. Returns the existing path or null.
     */
    private function certificatePath(Certificate $c): ?string
    {
        $f = ltrim((string) $c->file_sertifikat, '/');
        if ($f === '' || preg_match('#^https?://#i', $f) || str_contains($f, '..')) {
            return null;
        }
        foreach ([$f, 'sertifikat/'.$f, 'certificates/'.$f] as $candidate) {
            if (Storage::disk('public')->exists($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function fileType(string $path): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return $ext === 'pdf' ? 'pdf' : (in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true) ? 'image' : 'other');
    }

    /** GET /api/v1/peserta/biodata */
    public function biodata(Request $request): JsonResponse
    {
        $u = $request->user()->loadMissing(['sekolah', 'jenjang', 'kelas', 'biodata']);

        return response()->json([
            'namaLengkap' => $u->biodata?->nama_lengkap ?: $u->name,
            'email' => $u->email,
            'noWhatsapp' => $u->no_telepon ?: $u->biodata?->no_hp,
            'status' => $u->isVerified() ? 'Aktif' : 'Belum Terverifikasi',
            'sekolah' => $u->sekolah?->nama_sekolah ?? $u->instansi,
            'alamat' => $u->alamat_tempat_tinggal ?: $u->biodata?->alamat,
            'jenisKelamin' => $u->jenis_kelamin,
            'tempatLahir' => $u->tempat_lahir ?: $u->biodata?->tempat_lahir,
            'tanggalLahir' => $u->tanggal_lahir ?: $u->biodata?->tanggal_lahir,
            'jenjang' => $u->jenjang?->nama_jenjang,
            'kelas' => $u->kelas?->nama,
            'mediaSosial' => $u->media_sosial,
            'tanggalBergabung' => $this->tgl($u->tanggal_bergabung ?: $u->created_at),
            'foto' => $this->storageUrl($u->foto_diri),
        ]);
    }

    /** PUT /api/v1/peserta/biodata  (only personal fields; school/jenjang/kelas are managed by admin) */
    public function updateBiodata(Request $request): JsonResponse
    {
        $data = $request->validate([
            'namaLengkap' => 'required|string|max:255',
            'noWhatsapp' => 'nullable|string|max:30',
            'alamat' => 'nullable|string|max:500',
            'jenisKelamin' => 'nullable|string|max:20',
            'tempatLahir' => 'nullable|string|max:100',
            'tanggalLahir' => 'nullable|date',
            'mediaSosial' => 'nullable|string|max:255',
        ]);

        $u = $request->user();
        $u->update([
            'name' => $data['namaLengkap'],
            'no_telepon' => $data['noWhatsapp'] ?? $u->no_telepon,
            'alamat_tempat_tinggal' => $data['alamat'] ?? $u->alamat_tempat_tinggal,
            'jenis_kelamin' => $data['jenisKelamin'] ?? $u->jenis_kelamin,
            'tempat_lahir' => $data['tempatLahir'] ?? $u->tempat_lahir,
            'tanggal_lahir' => $data['tanggalLahir'] ?? $u->tanggal_lahir,
            'media_sosial' => $data['mediaSosial'] ?? $u->media_sosial,
            'updated_by' => $u->id,
        ]);

        return $this->biodata($request);
    }

    /**
     * POST /api/v1/biodata/foto  (multipart, field "foto")
     * Own profile photo, same column and folder the admin user form uses
     * (users.foto_diri, public disk, uploads/foto_diri).
     */
    public function uploadFoto(Request $request): JsonResponse
    {
        $request->validate([
            'foto' => 'required|image|mimes:jpeg,jpg,png,webp|max:2048|dimensions:min_width=64,min_height=64,max_width=6000,max_height=6000',
        ], [
            'foto.required' => 'Pilih file foto terlebih dahulu.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
            'foto.dimensions' => 'Ukuran gambar minimal 64×64 piksel.',
        ]);

        $u = $request->user();
        $old = $u->foto_diri;
        $path = $request->file('foto')->store('uploads/foto_diri', 'public');

        $u->update(['foto_diri' => $path, 'updated_by' => $u->id]);
        $this->deleteOwnPhoto($old);

        return $this->biodata($request);
    }

    /** DELETE /api/v1/biodata/foto */
    public function hapusFoto(Request $request): JsonResponse
    {
        $u = $request->user();
        $old = $u->foto_diri;
        $u->update(['foto_diri' => null, 'updated_by' => $u->id]);
        $this->deleteOwnPhoto($old);

        return $this->biodata($request);
    }

    /** Remove a replaced photo, but only files inside the profile-photo folder. */
    private function deleteOwnPhoto(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/foto_diri/') && ! str_contains($path, '..')
            && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
