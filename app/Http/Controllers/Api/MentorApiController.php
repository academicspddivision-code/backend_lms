<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\BuildsScoreRecap;
use App\Http\Controllers\Api\Concerns\FormatsLms;
use App\Http\Controllers\Api\Concerns\PresentsSubmission;
use App\Http\Controllers\Api\Concerns\StoresAttendancePhoto;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\EraportBatch;
use App\Models\EraportEntry;
use App\Models\Lesson;
use App\Models\Meeting;
use App\Models\MentorNote;
use App\Models\Project;
use App\Models\Score;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Mentor / Fasilitator (role_id 2) endpoints for the React "guru" pages.
 * A mentor sees the courses where he/she is mentor_id, mentor_id_2 or mentor_id_3
 * (User::mentorCourses()).
 */
class MentorApiController extends Controller
{
    use BuildsScoreRecap, FormatsLms, PresentsSubmission, StoresAttendancePhoto;

    private const GRADIENTS = [
        'from-blue-500 to-blue-600', 'from-purple-500 to-purple-600', 'from-orange-400 to-orange-500',
        'from-emerald-500 to-emerald-600', 'from-slate-600 to-slate-700', 'from-pink-500 to-pink-600',
    ];

    /**
     * Attendance rows of peserta only (role 3). Mentor self-attendance rows live in the
     * same table (user_id = mentor) and must not count in student statistics.
     */
    private function studentAtt()
    {
        return Attendance::whereIn('user_id', User::where('role_id', 3)->select('id'));
    }

    /**
     * The attendance row of one user for one meeting, including a soft-deleted one
     * (restored), or a new unsaved row. attendances has UNIQUE(meeting_id, user_id),
     * which also counts soft-deleted rows, so a plain create() could fail.
     */
    private function attendanceRow(int $meetingId, int $userId): Attendance
    {
        $row = Attendance::withTrashed()->firstOrNew(['meeting_id' => $meetingId, 'user_id' => $userId]);
        $row->deleted_at = null;

        return $row;
    }

    /** UI status key <-> DB attendances.status */
    private const STATUS_TO_DB = ['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpha' => 'Tidak Hadir', 'alfa' => 'Tidak Hadir'];

    private function courses(Request $request): Collection
    {
        return $request->user()->mentorCourses()
            ->with(['kategori', 'jenjang', 'kelas', 'program', 'mentor:id,name', 'mentor2:id,name', 'mentor3:id,name'])
            ->withCount(['meetings', 'lessons', 'enrollments'])
            ->orderByDesc('waktu_mulai')
            ->get();
    }

    private function ownCourse(Request $request, int $courseId): Course
    {
        $course = $request->user()->mentorCourses()->whereKey($courseId)->first();
        abort_unless($course, 403, 'Bukan kursus Anda.');

        return $course;
    }

    private function tipe(Course $c): string
    {
        if ($c->program?->nama_program) {
            return $c->program->nama_program;
        }
        foreach (['Intrakurikuler', 'Ekstrakurikuler'] as $t) {
            if (stripos($c->nama_kelas, $t) !== false) {
                return $t;
            }
        }

        return 'Reguler';
    }

    /** One list item that carries every field the mentor pages use. */
    private function kelasItem(Course $c, array $stats): array
    {
        $guru = collect([$c->mentor?->name, $c->mentor2?->name, $c->mentor3?->name])->filter()->values();
        $start = $c->waktu_mulai ? Carbon::parse($c->waktu_mulai) : null;
        $end = $c->waktu_akhir ? Carbon::parse($c->waktu_akhir) : null;
        $s = $stats[$c->id] ?? ['done' => 0, 'hadir' => 0, 'total' => 0];

        return [
            'id' => $c->id,
            'courseId' => $c->id,
            'judul' => $c->nama_kelas,
            'nama' => $c->nama_kelas,
            'kode' => $c->kode_unik,
            'deskripsi' => strip_tags((string) $c->deskripsi),
            'tipe' => $this->tipe($c),
            'kategori' => $c->kategori?->nama_kategori ?? '-',
            'jenjang' => $c->jenjang?->nama_jenjang ?? '-',
            'kelas' => $c->kelas?->nama ?? '-',
            'level' => $c->level ?? '-',
            'status' => $c->status ?? '-',
            'statusUpper' => strtoupper($c->status ?? '-'),
            'semester' => $this->semesterName($c->semester_id),
            'guru' => $guru,
            'mentor' => $guru->map(fn ($n) => mb_strtoupper($n)),
            'mentorUtama' => $c->mentor?->name ?? 'Belum ditentukan',
            'mentorCadangan1' => $c->mentor2?->name ?? 'Belum ditentukan',
            'mentorCadangan2' => $c->mentor3?->name ?? 'Belum ditentukan',
            'periodeMulai' => $start ? $start->format('d M Y') : '-',
            'periodeSelesai' => $end ? $end->format('d M Y') : '-',
            'tanggalMulai' => $start ? $start->format('d M Y') : '-',
            'tanggalSelesai' => $end ? $end->format('d M Y') : '-',
            'periode' => ($start ? $start->toDateString() : '-').' s/d '.($end ? $end->toDateString() : '-'),
            'totalPertemuan' => $c->meetings_count,
            'totalMateri' => $c->lessons_count,
            'totalSiswa' => $c->enrollments_count,
            'siswa' => $c->enrollments_count,
            'sudahDiabsen' => $s['done'],
            'pertemuanSelesai' => $s['done'],
            'rataKehadiran' => $this->percent($s['hadir'], $s['total']),
            'progres' => $this->percent($s['done'], max($c->meetings_count, 1)),
            'warna' => self::GRADIENTS[$c->id % count(self::GRADIENTS)],
            'silabusUrl' => $this->storageUrl($c->silabus_pdf),
            'rppUrl' => $c->rpp_drive_link,
            'tipeKelas' => $c->tipe_kelas ?? 'Offline',
        ];
    }

    private ?Collection $semesters = null;

    /** Course has no semester() relation, so names are looked up once per request. */
    private function semesterName(?int $id): string
    {
        $this->semesters ??= \App\Models\Semester::pluck('name', 'id');

        return $id ? ($this->semesters[$id] ?? '-') : '-';
    }

    /** meetings already attended + attendance rate, per course */
    private function courseStats(Collection $courseIds): array
    {
        $rows = $this->studentAtt()->whereIn('course_id', $courseIds)->whereNotNull('meeting_id')
            ->selectRaw("course_id, COUNT(DISTINCT meeting_id) done, SUM(status='Hadir') hadir, COUNT(*) total")
            ->groupBy('course_id')->get();

        return $rows->mapWithKeys(fn ($r) => [$r->course_id => ['done' => (int) $r->done, 'hadir' => (int) $r->hadir, 'total' => (int) $r->total]])->all();
    }

    /** GET /api/v1/mentor/kelas */
    public function kelas(Request $request): JsonResponse
    {
        $courses = $this->courses($request);
        $stats = $this->courseStats($courses->pluck('id'));
        // Meetings the mentor has checked in to (own attendance rows), per course
        $own = Attendance::where('user_id', $request->user()->id)->whereIn('course_id', $courses->pluck('id'))
            ->whereNotNull('meeting_id')
            ->selectRaw("course_id, COUNT(DISTINCT meeting_id) n, SUM(status='Hadir') h")->groupBy('course_id')->get()->keyBy('course_id');

        return response()->json($courses->map(fn ($c) => $this->kelasItem($c, $stats) + [
            'mentorSudahAbsen' => (int) ($own[$c->id]->n ?? 0),
            'mentorKehadiran' => $this->percent((int) ($own[$c->id]->h ?? 0), (int) ($own[$c->id]->n ?? 0)),
        ])->values());
    }

    /** GET /api/v1/mentor/kelas/{course}: meetings, students, attendance matrix, scores, assignments */
    public function kelasDetail(Request $request, int $course): JsonResponse
    {
        $c = $this->ownCourse($request, $course);
        $c->loadMissing(['kategori', 'jenjang', 'kelas', 'program', 'mentor:id,name', 'mentor2:id,name', 'mentor3:id,name'])
            ->loadCount(['meetings', 'lessons', 'enrollments']);

        $meetings = Meeting::with(['lesson', 'note'])->where('course_id', $c->id)->orderBy('pertemuan')->get();
        $enrollments = Enrollment::with('user:id,name,email,email_is_placeholder')
            ->where('course_id', $c->id)->get()->filter(fn ($e) => $e->user)
            ->sortBy(fn ($e) => mb_strtolower($e->user->name))->values();

        $att = $this->studentAtt()->where('course_id', $c->id)->whereIn('meeting_id', $meetings->pluck('id'))->get();
        $scores = Score::whereIn('meeting_id', $meetings->pluck('id'))->get();

        $absensi = $catatan = [];
        foreach ($att as $a) {
            $k = $this->attendanceKey($a->status);
            $absensi[$a->meeting_id][$a->user_id] = $k === 'alfa' ? 'alpha' : $k;
            if ($a->catatan) {
                $catatan[$a->meeting_id][$a->user_id] = $a->catatan;
            }
        }
        $nilai = [];
        foreach ($scores as $s) {
            $nilai[$s->meeting_id][$s->peserta_id] = [
                'creativity' => (float) $s->creativity_score, 'program' => (float) $s->program_score,
                'design' => (float) $s->design_score, 'total' => (float) $s->total_score, 'feedback' => $s->feedback,
            ];
        }

        $attByMeeting = $att->groupBy('meeting_id');
        $pertemuan = $meetings->map(function (Meeting $m) use ($attByMeeting, $enrollments) {
            $rows = $attByMeeting[$m->id] ?? collect();
            $tgl = $m->tanggal_pelaksanaan ? Carbon::parse($m->tanggal_pelaksanaan) : null;
            $first = $rows->sortBy('waktu_absen')->first();

            return [
                'id' => $m->id,
                'nomor' => $m->pertemuan,
                'judul' => $m->judul,
                'topik' => $m->judul,
                'deskripsi' => $m->description,
                'tanggal' => $tgl ? $tgl->format('d M Y') : '-',
                'tanggalIso' => $tgl?->toDateString(),
                'waktu' => $this->jam($m->jam_mulai).' - '.$this->jam($m->jam_selesai),
                'status' => $rows->isNotEmpty() ? 'sudah' : 'belum',
                'lokasi' => '-',
                'absenAt' => $first?->waktu_absen ? Carbon::parse($first->waktu_absen)->format('d M Y, H:i') : null,
                'absenVia' => $rows->isNotEmpty() ? 'Manual' : null,
                'totalSiswa' => $enrollments->count(),
                'hadir' => $rows->where('status', 'Hadir')->count(),
                'materi' => $m->lesson ? [
                    'id' => $m->lesson->id, 'judul' => $m->lesson->judul, 'konten' => $m->lesson->konten,
                    'videos' => collect([$m->lesson->video_url1, $m->lesson->video_url2, $m->lesson->video_url3])->filter()->map(fn ($u) => $this->media($u))->values(),
                    'files' => collect([$m->lesson->file_materi1, $m->lesson->file_materi2, $m->lesson->file_materi3, $m->lesson->file_materi4, $m->lesson->file_materi5])->filter()->map(fn ($f) => $this->storageUrl($f))->values(),
                ] : null,
                'catatan' => $m->note ? $m->note->only(['materi', 'project', 'sikap_siswa', 'hambatan', 'solusi', 'masukan', 'lain_lain']) : null,
            ];
        })->values();

        $siswa = $enrollments->map(fn ($e) => [
            'id' => $e->user->id,
            'enrollmentId' => $e->id,
            'nama' => $e->user->name,
            'avatar' => $this->initials($e->user->name),
            'email' => $e->user->email_is_placeholder ? '-' : $e->user->email,
            'nis' => (string) $e->user->id,
        ])->values();

        $assignments = Assignment::withCount('submissions')->whereIn('meeting_id', $meetings->pluck('id'))->get()
            ->map(fn ($a) => [
                'id' => $a->id, 'judul' => $a->judul, 'deskripsi' => $a->deskripsi,
                'deadline' => $a->deadline ? Carbon::parse($a->deadline)->format('Y-m-d\TH:i') : null,
                'tipe' => $a->tipe, 'status' => $a->status,
                'file' => $this->storageUrl($a->file_attachment), 'fileName' => $a->file_attachment ? basename($a->file_attachment) : null,
                'meetingId' => $a->meeting_id, 'jumlah' => $a->submissions_count, 'total' => $enrollments->count(),
            ])->values();

        return response()->json([
            'kelas' => $this->kelasItem($c, $this->courseStats(collect([$c->id]))),
            'pertemuan' => $pertemuan,
            'siswa' => $siswa,
            'absensi' => (object) $absensi,
            'catatanAbsensi' => (object) $catatan,
            'nilai' => (object) $nilai,
            'assignments' => $assignments,
        ]);
    }

    /**
     * POST /api/v1/mentor/kelas/{course}/absensi
     * body: {meeting_id, tanggal?, status: {userId: hadir|izin|sakit|alpha}}
     * Same write as AttendanceController@storeMentor (one row per meeting + enrollment).
     */
    public function simpanAbsensi(Request $request, int $course): JsonResponse
    {
        $c = $this->ownCourse($request, $course);
        $data = $request->validate([
            'meeting_id' => 'required|integer',
            'tanggal' => 'nullable|date',
            'status' => 'required|array|min:1',
            'status.*' => 'required|in:hadir,izin,sakit,alpha,alfa',
            'catatan' => 'nullable|array',
            'catatan.*' => 'nullable|string|max:1000',
        ], ['catatan.*.max' => 'Catatan maksimal 1000 karakter.']);
        $meeting = Meeting::where('course_id', $c->id)->findOrFail($data['meeting_id']);
        $enrollments = Enrollment::where('course_id', $c->id)->whereIn('user_id', array_keys($data['status']))->get()->keyBy('user_id');
        $tanggal = $data['tanggal'] ?? $meeting->tanggal_pelaksanaan ?? today()->toDateString();

        DB::transaction(function () use ($data, $enrollments, $meeting, $c, $tanggal, $request) {
            foreach ($data['status'] as $userId => $status) {
                $enr = $enrollments[$userId] ?? null;
                if (! $enr) {
                    continue;
                }
                // attendances has UNIQUE(meeting_id, user_id), soft-deleted rows included, and some
                // older rows have no enrollment_id: so look up by meeting+user, trashed too.
                $row = $this->attendanceRow($meeting->id, $enr->user_id);
                $row->fill([
                    'course_id' => $c->id,
                    'enrollment_id' => $enr->id,
                    'tanggal' => Carbon::parse($tanggal)->toDateString(),
                    'status' => self::STATUS_TO_DB[$status],
                    'recorded_by_user_id' => $request->user()->id,
                    'waktu_absen' => now(),
                ]);
                // Only touch the note when it was sent, so a plain status save keeps the student's note
                if (array_key_exists($userId, $data['catatan'] ?? [])) {
                    $row->catatan = $data['catatan'][$userId];
                }
                $row->save();
            }
        });

        return response()->json(['ok' => true, 'message' => "Absensi Pertemuan {$meeting->pertemuan} berhasil disimpan."]);
    }

    /**
     * POST /api/v1/mentor/kelas/{course}/nilai
     * body: {meeting_id, scores: {userId: {creativity, program, design, feedback?}}}
     * total_score = average of the three, as in ScoreController.
     */
    public function simpanNilai(Request $request, int $course): JsonResponse
    {
        $c = $this->ownCourse($request, $course);
        $data = $request->validate([
            'meeting_id' => 'required|integer',
            'scores' => 'required|array|min:1',
            'scores.*.creativity' => 'required|numeric|min:0|max:100',
            'scores.*.program' => 'required|numeric|min:0|max:100',
            'scores.*.design' => 'required|numeric|min:0|max:100',
            'scores.*.feedback' => 'nullable|string|max:2000',
        ]);
        $meeting = Meeting::where('course_id', $c->id)->findOrFail($data['meeting_id']);
        $allowed = Enrollment::where('course_id', $c->id)->pluck('user_id')->flip();

        foreach ($data['scores'] as $userId => $s) {
            if (! isset($allowed[$userId])) {
                continue;
            }
            Score::updateOrCreate(
                ['peserta_id' => $userId, 'meeting_id' => $meeting->id],
                [
                    'mentor_id' => $request->user()->id,
                    'creativity_score' => $s['creativity'],
                    'program_score' => $s['program'],
                    'design_score' => $s['design'],
                    'total_score' => round(($s['creativity'] + $s['program'] + $s['design']) / 3, 2),
                    // Without the key the earlier comment stays
                ] + (array_key_exists('feedback', $s) ? ['feedback' => $s['feedback']] : [])
            );
        }

        return response()->json(['ok' => true, 'message' => 'Nilai berhasil disimpan.']);
    }

    /** GET /api/v1/mentor/dashboard  (DashboardGuru) */
    public function dashboard(Request $request): JsonResponse
    {
        $courses = $this->courses($request);
        $ids = $courses->pluck('id');
        $stats = $this->courseStats($ids);
        $byId = $courses->keyBy('id');

        // Today's meetings
        $today = Meeting::whereIn('course_id', $ids)->whereDate('tanggal_pelaksanaan', today())->orderBy('jam_mulai')->get();
        $now = now()->format('H:i');
        // Video-call link of today's lesson, if there is one
        $joinUrls = Lesson::whereIn('pertemuan_id', $today->pluck('id'))->get()->mapWithKeys(fn ($l) => [
            $l->pertemuan_id => collect([$l->video_url1, $l->video_url2, $l->video_url3, $l->attachment_url1, $l->attachment_url2, $l->attachment_url3])
                ->first(fn ($u) => $u && preg_match('#^https?://[^/]*(zoom\.us|meet\.google\.com|teams\.(microsoft|live)\.com)/#i', $u)),
        ])->filter();
        $jadwal = $today->map(function ($m) use ($byId, $now, $joinUrls) {
            $c = $byId[$m->course_id];
            $siswa = Enrollment::with('user:id,name')->where('course_id', $c->id)->get()->filter(fn ($e) => $e->user);

            return [
                'id' => $m->id, 'courseId' => $c->id,
                'waktu' => $this->jam($m->jam_mulai),
                'judul' => $c->nama_kelas.' - P'.$m->pertemuan,
                'kelas' => $m->judul,
                'tipe' => $c->tipe_kelas ?? 'Offline', 'lokasi' => $c->kelas?->nama ?? '-',
                'joinUrl' => $joinUrls[$m->id] ?? null,
                'siswa' => $siswa->count(),
                'active' => $m->jam_mulai && $m->jam_selesai && $this->jam($m->jam_mulai) <= $now && $this->jam($m->jam_selesai) >= $now,
                'siswaList' => $siswa->map(fn ($e) => ['id' => $e->user->id, 'nama' => $e->user->name, 'nis' => (string) $e->user->id])->values(),
            ];
        })->values();

        // Courses: the 8 newest, so a class that was just created is always visible
        $kursus = $courses->sortByDesc('id')->take(8)->map(function ($c) use ($stats) {
            $item = $this->kelasItem($c, $stats);
            $meetings = Meeting::where('course_id', $c->id)->orderBy('pertemuan')->get(['id', 'judul', 'tanggal_pelaksanaan']);
            $done = $this->studentAtt()->where('course_id', $c->id)->whereNotNull('meeting_id')->distinct()->pluck('meeting_id')->flip();

            return $item + [
                'jadwal' => $c->jadwal ?: $item['periodeMulai'].' - '.$item['periodeSelesai'],
                'lokasi' => $item['kelas'],
                'silabus' => $meetings->map(fn ($m) => [
                    'id' => $m->id, 'judul' => $m->judul,
                    'status' => isset($done[$m->id]) ? 'Selesai' : ($m->tanggal_pelaksanaan && Carbon::parse($m->tanggal_pelaksanaan)->isToday() ? 'Sedang Berlangsung' : 'Belum Mulai'),
                    'tanggal' => $m->tanggal_pelaksanaan ? Carbon::parse($m->tanggal_pelaksanaan)->format('j M Y') : '-',
                ])->values(),
                'peserta' => [],
            ];
        })->values();

        // Latest enrollments
        $pendaftaran = Enrollment::with(['user:id,name,email', 'course:id,nama_kelas'])
            ->whereIn('course_id', $ids)->latest()->take(8)->get()->filter(fn ($e) => $e->user)
            ->map(fn ($e) => [
                'id' => $e->id, 'kursus' => $e->course?->nama_kelas, 'nama' => $e->user->name, 'email' => $e->user->email,
                'tanggal' => optional($e->tanggal_daftar ? Carbon::parse($e->tanggal_daftar) : $e->created_at)->format('d/m/y'),
                'tanggalIso' => optional($e->tanggal_daftar ? Carbon::parse($e->tanggal_daftar) : $e->created_at)->toDateString(),
                'avatar' => mb_substr($e->user->name, 0, 1), 'status' => ucfirst($e->status ?? 'aktif'),
            ])->values();

        // Submitted assignments
        $tugas = Assignment::terbit()->withCount('submissions')->with('meeting:id,course_id,pertemuan')
            ->whereIn('meeting_id', Meeting::whereIn('course_id', $ids)->select('id'))
            ->latest()->take(6)->get()
            ->map(function ($a, $i) use ($courses) {
                $total = $courses->firstWhere('id', $a->meeting?->course_id)?->enrollments_count ?? 0;
                $w = ['bg-purple-100 text-purple-600', 'bg-blue-100 text-blue-600', 'bg-orange-100 text-orange-600', 'bg-emerald-100 text-emerald-600'];

                return [
                    'id' => $a->id, 'inisial' => mb_strtoupper(mb_substr($a->judul, 0, 1)), 'warna' => $w[$i % 4],
                    'judul' => $a->judul, 'jumlah' => $a->submissions_count, 'total' => $total,
                    'progress' => $this->percent($a->submissions_count, max($total, 1)),
                ];
            })->values();

        // Teaching hours (meetings x duration)
        $allMeetings = Meeting::whereIn('course_id', $ids)->whereNotNull('tanggal_pelaksanaan')
            ->where('tanggal_pelaksanaan', '>=', now()->subDays(30))->where('tanggal_pelaksanaan', '<=', now())
            ->get(['tanggal_pelaksanaan', 'jam_mulai', 'jam_selesai']);
        $hours = fn ($m) => $m->jam_mulai && $m->jam_selesai
            ? round(Carbon::parse($m->jam_mulai)->diffInMinutes(Carbon::parse($m->jam_selesai)) / 60, 1) : 1.5;

        $harian = collect(['Pagi' => [0, 11], 'Siang' => [11, 15], 'Sore' => [15, 18], 'Malam' => [18, 24]])
            ->map(fn ($r, $label) => ['label' => $label, 'jam' => round($allMeetings->filter(fn ($m) => Carbon::parse($m->tanggal_pelaksanaan)->isToday()
                && $m->jam_mulai && (int) $this->jam($m->jam_mulai) >= $r[0] && (int) $this->jam($m->jam_mulai) < $r[1])->sum($hours), 1)])->values();
        $mingguan = collect(range(6, 0))->map(function ($d) use ($allMeetings, $hours) {
            $day = now()->subDays($d);

            return ['label' => $day->locale('id')->translatedFormat('D'), 'jam' => round($allMeetings->filter(fn ($m) => Carbon::parse($m->tanggal_pelaksanaan)->isSameDay($day))->sum($hours), 1)];
        })->values();
        $bulanan = $allMeetings->groupBy(fn ($m) => Carbon::parse($m->tanggal_pelaksanaan)->format('Y-m-d'))
            ->sortKeys()->map(fn ($g, $d) => ['label' => Carbon::parse($d)->format('j M'), 'jam' => round($g->sum($hours), 1)])->values();

        // Attendance per course (doughnut)
        $kehadiranRows = $this->studentAtt()->whereIn('course_id', $ids)
            ->selectRaw("course_id, SUM(status='Hadir') hadir, SUM(status IN ('Izin','Sakit')) izin, SUM(status='Tidak Hadir') alpha")
            ->groupBy('course_id')->get();
        $kehadiranMap = ['semua' => [
            'hadir' => (int) $kehadiranRows->sum('hadir'), 'izin' => (int) $kehadiranRows->sum('izin'), 'alpha' => (int) $kehadiranRows->sum('alpha'),
        ]];
        foreach ($kehadiranRows as $r) {
            $kehadiranMap[(string) $r->course_id] = ['hadir' => (int) $r->hadir, 'izin' => (int) $r->izin, 'alpha' => (int) $r->alpha];
        }

        return response()->json([
            'jadwalHariIni' => $jadwal,
            'kursusSaya' => $kursus,
            'pendaftaranTerbaru' => $pendaftaran,
            'tugasDikumpulkan' => $tugas,
            'dataAktivitasMap' => ['harian' => $harian, 'mingguan' => $mingguan, 'bulanan' => $bulanan->isEmpty() ? [['label' => '-', 'jam' => 0]] : $bulanan],
            'dataKehadiranMap' => $kehadiranMap,
            'kelasFilter' => $courses->map(fn ($c) => ['id' => (string) $c->id, 'label' => $c->nama_kelas])->values(),
            'stats' => [
                'totalKursus' => $courses->count(),
                'kursusAktif' => $courses->where('status', 'Aktif')->count(),
                'totalSiswa' => (int) $courses->sum('enrollments_count'),
                'pertemuanHariIni' => $jadwal->count(),
                'hadirHariIni' => $todayAtt = $this->studentAtt()->whereIn('course_id', $ids)->whereDate('tanggal', today())->where('status', 'Hadir')->count(),
                'absenHariIni' => $todayTotal = $this->studentAtt()->whereIn('course_id', $ids)->whereDate('tanggal', today())->count(),
                'kehadiranHariIni' => $this->percent($todayAtt, $todayTotal),
                'tugasBelumDinilai' => AssignmentSubmission::whereNull('nilai')
                    ->whereIn('assignment_id', Assignment::whereIn('meeting_id', Meeting::whereIn('course_id', $ids)->select('id'))->select('id'))
                    ->count(),
            ],
        ]);
    }

    /**
     * POST /api/v1/mentor/kelas/{course}/tugas  (AssignmentController@store rules; multipart)
     * With "id" the existing assignment of that course is updated instead.
     */
    public function simpanTugas(Request $request, int $course): JsonResponse
    {
        $c = $this->ownCourse($request, $course);
        $data = $request->validate([
            'id' => 'nullable|integer',
            'meeting_id' => 'required|integer',
            'judul' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'file_attachment' => 'nullable|file|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip|max:10240',
            'deadline' => 'nullable|date',
        ]);
        $meeting = Meeting::where('course_id', $c->id)->findOrFail($data['meeting_id']);

        $attrs = ['meeting_id' => $meeting->id, 'judul' => $data['judul'], 'deskripsi' => $data['deskripsi'] ?? null, 'deadline' => $data['deadline'] ?? null];
        if ($request->hasFile('file_attachment')) {
            $attrs['file_attachment'] = $request->file('file_attachment')->store('assignments', 'public');
        }

        if (! empty($data['id'])) {
            $a = Assignment::whereIn('meeting_id', Meeting::where('course_id', $c->id)->select('id'))->findOrFail($data['id']);
            $a->update($attrs);
        } else {
            $a = Assignment::create($attrs);
        }

        return response()->json(['ok' => true, 'id' => $a->id, 'message' => 'Tugas berhasil disimpan.']);
    }

    /** GET /api/v1/mentor/catatan  (Catatan: courses + mentor_notes history) */
    public function catatan(Request $request): JsonResponse
    {
        $courses = $this->courses($request);
        $stats = $this->courseStats($courses->pluck('id'));
        $meetings = Meeting::with('note')->whereIn('course_id', $courses->pluck('id'))->orderBy('pertemuan')->get();
        $byId = $courses->keyBy('id');

        $riwayat = $meetings->filter(fn ($m) => $m->note)->sortByDesc(fn ($m) => $m->note->updated_at)->map(fn ($m) => [
            'id' => $m->note->id,
            'meetingId' => $m->id,
            'pertemuan' => $m->pertemuan,
            'kelasId' => $m->course_id,
            'kelasNama' => explode(' Semester', $byId[$m->course_id]->nama_kelas)[0],
            'tanggal' => $this->tgl($m->tanggal_pelaksanaan ?? $m->note->created_at, 'l, d F Y'),
            'topik' => $m->judul,
            'materi' => $m->note->materi,
            'project' => $m->note->project,
            'sikap' => $m->note->sikap_siswa,
            'hambatan' => $m->note->hambatan,
            'solusi' => $m->note->solusi,
            'masukan' => $m->note->masukan,
            'lainnya' => $m->note->lain_lain,
        ])->values();

        return response()->json([
            'kelasList' => $courses->map(fn ($c) => $this->kelasItem($c, $stats) + [
                'pertemuanTanpaCatatan' => $meetings->where('course_id', $c->id)->filter(fn ($m) => ! $m->note)
                    ->map(fn ($m) => ['id' => $m->id, 'nomor' => $m->pertemuan, 'judul' => $m->judul])->values(),
            ])->values(),
            'riwayatCatatan' => $riwayat,
        ]);
    }

    /** POST /api/v1/mentor/catatan  {meeting_id, materi, project, sikap, hambatan, solusi, masukan, lainnya} */
    public function simpanCatatan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'meeting_id' => 'required|integer|exists:meetings,id',
            'materi' => 'nullable|string|max:5000',
            'project' => 'nullable|string|max:5000',
            'sikap' => 'nullable|string|max:5000',
            'hambatan' => 'nullable|string|max:5000',
            'solusi' => 'nullable|string|max:5000',
            'masukan' => 'nullable|string|max:5000',
            'lainnya' => 'nullable|string|max:5000',
        ]);
        $meeting = Meeting::findOrFail($data['meeting_id']);
        $this->ownCourse($request, $meeting->course_id);

        // Only the fields that were sent are written, so a partial save (e.g. just "materi"
        // from the meeting summary tab) keeps the other parts of the note.
        $map = ['materi' => 'materi', 'project' => 'project', 'sikap' => 'sikap_siswa', 'hambatan' => 'hambatan',
            'solusi' => 'solusi', 'masukan' => 'masukan', 'lainnya' => 'lain_lain'];
        $attrs = [];
        foreach ($map as $in => $col) {
            if ($request->exists($in)) {
                $attrs[$col] = $data[$in] ?? null;
            }
        }
        $note = MentorNote::updateOrCreate(['meeting_id' => $meeting->id], $attrs);

        return response()->json(['ok' => true, 'id' => $note->id]);
    }

    /** GET /api/v1/mentor/absensi-mentor  (the mentor's own teaching log: one row per past meeting) */
    public function absensiMentor(Request $request): JsonResponse
    {
        $courses = $this->courses($request);
        $byId = $courses->keyBy('id');
        $meetings = Meeting::with('note')->whereIn('course_id', $courses->pluck('id'))
            ->whereNotNull('tanggal_pelaksanaan')->where('tanggal_pelaksanaan', '<=', now()->endOfDay())
            ->orderByDesc('tanggal_pelaksanaan')->get();

        // The mentor's own rows (MentorAttendanceController@store: user_id = mentor, meeting_id set)
        $own = Attendance::where('user_id', $request->user()->id)->whereIn('meeting_id', $meetings->pluck('id'))
            ->get()->keyBy('meeting_id');

        $bulan = $meetings->map(fn ($m) => Carbon::parse($m->tanggal_pelaksanaan))->unique(fn ($d) => $d->format('Y-m'))
            ->map(fn ($d) => ['id' => $d->format('Y-m'), 'label' => $d->locale('id')->translatedFormat('F Y')])->values();

        return response()->json([
            'kelasOptions' => collect([['id' => 'semua', 'label' => '--- Semua Kelas ---']])
                ->concat($courses->map(fn ($c) => ['id' => (string) $c->id, 'label' => explode(' Semester', $c->nama_kelas)[0]]))->values(),
            'bulanOptions' => collect([['id' => 'semua', 'label' => 'Semua Bulan']])->concat($bulan)->values(),
            'absensiData' => $meetings->map(function ($m) use ($byId, $own) {
                $c = $byId[$m->course_id];
                $r = $own[$m->id] ?? null;
                $k = $r ? $this->attendanceKey($r->status) : null;
                $tgl = Carbon::parse($m->tanggal_pelaksanaan)->locale('id');
                $durasi = $m->jam_mulai && $m->jam_selesai ? Carbon::parse($m->jam_mulai)->diffInMinutes(Carbon::parse($m->jam_selesai)) : null;

                return [
                    'id' => $m->id,
                    'kelasId' => (string) $c->id,
                    'kelasNama' => explode(' Semester', $c->nama_kelas)[0],
                    'kelasLengkap' => $c->nama_kelas,
                    'tipe' => $this->tipe($c),
                    'pertemuan' => $m->pertemuan,
                    'tanggal' => $tgl->format('d M Y'),
                    'hari' => $tgl->translatedFormat('l'),
                    'waktu' => $this->jam($m->jam_mulai).' - '.$this->jam($m->jam_selesai),
                    'bulan' => $tgl->format('Y-m'),
                    'status' => $k ? ($k === 'alfa' ? 'alpha' : $k) : 'belum',
                    'absenAt' => $r?->waktu_absen ? Carbon::parse($r->waktu_absen)->format('d M Y, H:i') : null,
                    'catatan' => $r?->catatan ?: ($m->note?->materi ?? ''),
                    'lokasi' => '-',
                    'topik' => $m->judul,
                    'jumlahSiswa' => $c->enrollments_count,
                    'durasi' => $durasi ? round($durasi / 60, 1).' jam' : '-',
                ];
            })->values(),
        ]);
    }

    /**
     * GET /api/v1/mentor/absen-kursus/{course}  (KursusSaya: meetings + the mentor's own attendance,
     * same data as MentorAttendanceController@meetings)
     */
    public function absenKursus(Request $request, int $course): JsonResponse
    {
        $c = $this->ownCourse($request, $course);
        $own = Attendance::where('user_id', $request->user()->id)->where('course_id', $c->id)
            ->whereNotNull('meeting_id')->get()->keyBy('meeting_id');

        return response()->json(Meeting::where('course_id', $c->id)->orderBy('pertemuan')->get()->map(function (Meeting $m) use ($own) {
            $r = $own[$m->id] ?? null;
            $tgl = $m->tanggal_pelaksanaan ? Carbon::parse($m->tanggal_pelaksanaan) : null;

            return [
                'id' => $m->id,
                'nomor' => $m->pertemuan,
                'topik' => $m->judul,
                'tanggal' => $tgl ? $tgl->format('d M Y') : '-',
                'waktu' => $this->jam($m->jam_mulai).' - '.$this->jam($m->jam_selesai),
                'status' => $r ? 'sudah' : 'belum',
                'statusAbsen' => $r?->status,
                'catatan' => $r?->catatan,
                'lokasi' => '-',
                'absenAt' => $r?->waktu_absen ? Carbon::parse($r->waktu_absen)->format('d M Y, H:i') : null,
                'absenVia' => $r ? ($r->file_attache ? 'Scan Muka' : 'Manual') : null,
            ];
        })->values());
    }

    /**
     * POST /api/v1/mentor/absen-kursus  (same rules as MentorAttendanceController@store:
     * one row per mentor per meeting; "Hadir" needs a photo and a location)
     */
    public function simpanAbsenKursus(Request $request): JsonResponse
    {
        $hadir = $request->input('status') === 'Hadir';
        $data = $request->validate([
            'course_id' => 'required|integer',
            'meeting_id' => 'required|integer',
            'status' => 'required|in:Hadir,Tidak Hadir,Izin,Sakit',
            'latitude' => $hadir ? 'required|numeric' : 'nullable|numeric',
            'longitude' => $hadir ? 'required|numeric' : 'nullable|numeric',
            'photo_capture' => $hadir ? 'required|string' : 'nullable|string',
            'catatan' => 'nullable|string|max:1000',
        ], [
            'catatan.max' => 'Catatan maksimal 1000 karakter.',
            'latitude.required' => 'Lokasi wajib diizinkan untuk absen Hadir.',
            'photo_capture.required' => 'Foto wajah wajib diambil untuk absen Hadir.',
        ]);

        $c = $this->ownCourse($request, (int) $data['course_id']);
        $meeting = Meeting::where('course_id', $c->id)->findOrFail($data['meeting_id']);
        $userId = $request->user()->id;

        if (Attendance::where('user_id', $userId)->where('course_id', $c->id)->where('meeting_id', $meeting->id)->exists()) {
            return response()->json(['message' => 'Anda sudah melakukan absen untuk pertemuan ini.'], 422);
        }

        $photoPath = null;
        if ($hadir && ! empty($data['photo_capture'])) {
            $photoPath = $this->storeAttendancePhoto($userId, $data['photo_capture']);
            if ($photoPath === false) {
                return response()->json(['message' => 'Foto tidak valid.'], 422);
            }
        }

        // Reuses a soft-deleted row if there is one (UNIQUE(meeting_id, user_id) still counts it)
        $this->attendanceRow($meeting->id, $userId)->fill([
            'course_id' => $c->id,
            'tanggal' => today()->toDateString(),
            'status' => $data['status'],
            'waktu_absen' => now(),
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'file_attache' => $photoPath,
            'catatan' => $data['catatan'] ?? null,
        ])->save();

        return response()->json(['ok' => true, 'message' => "Absen Pertemuan {$meeting->pertemuan} berhasil disimpan."]);
    }

    /** GET /api/v1/mentor/projects  (student projects + assignment submissions in the mentor's courses) */
    public function projects(Request $request): JsonResponse
    {
        $courses = $this->courses($request);
        $ids = $courses->pluck('id');
        $byId = $courses->keyBy('id');

        $projects = Project::with('user:id,name')->whereIn('course_id', $ids)->latest()->take(200)->get()
            ->map(fn ($p) => [
                'id' => 'p'.$p->id, 'sourceId' => $p->id, 'source' => 'project',
                'judul' => $p->title, 'deskripsi' => $p->link_scratch ? 'Project Scratch' : 'Project web (HTML/CSS/JS)', 'link' => $p->link_scratch,
                'siswa' => $p->user?->name ?? '-', 'nis' => (string) $p->user_id, 'avatar' => mb_substr($p->user?->name ?? '?', 0, 1),
                'kursus' => $byId[$p->course_id]->nama_kelas ?? '-', 'kursusId' => (string) $p->course_id,
                'kelas' => $byId[$p->course_id]->kelas?->nama ?? '-',
                'deadline' => '-', 'tanggalKumpul' => $p->created_at?->format('d M Y'),
                'status' => 'menunggu', 'nilai' => null, 'progress' => 100,
                'files' => [], 'kategori' => $p->link_scratch ? 'Scratch' : 'Web Development', 'catatan' => '',
                'viewUrl' => $p->link_scratch ?: route('mentor.projects.show', $p->id),
            ]);

        $subs = AssignmentSubmission::with(['user:id,name', 'assignment.meeting:id,course_id,pertemuan'])
            ->whereHas('assignment.meeting', fn ($q) => $q->whereIn('course_id', $ids))
            ->latest()->take(300)->get()
            ->map(function ($s) use ($byId) {
                $cid = $s->assignment?->meeting?->course_id;

                return [
                    'id' => 's'.$s->id, 'sourceId' => $s->id, 'source' => 'submission',
                    'judul' => $s->assignment?->judul ?? 'Tugas', 'deskripsi' => strip_tags((string) $s->assignment?->deskripsi),
                    'siswa' => $s->user?->name ?? '-', 'nis' => (string) $s->user_id, 'avatar' => mb_substr($s->user?->name ?? '?', 0, 1),
                    'kursus' => $byId[$cid]->nama_kelas ?? '-', 'kursusId' => (string) $cid,
                    'kelas' => $byId[$cid]->kelas?->nama ?? '-',
                    'deadline' => $s->assignment?->deadline ? Carbon::parse($s->assignment->deadline)->format('d M Y') : '-',
                    'tanggalKumpul' => $s->created_at?->format('d M Y'),
                    'status' => is_null($s->nilai) ? 'menunggu' : 'dinilai',
                    'nilai' => $s->nilai, 'feedback' => $s->feedback, 'progress' => 100,
                    'files' => $s->file_submission ? [['id' => 1, 'name' => basename($s->file_submission)]] : [],
                    'assignmentId' => $s->assignment_id, 'userId' => $s->user_id, 'jawaban' => $this->presentJawaban($s),
                    'kategori' => 'Tugas Pertemuan '.($s->assignment?->meeting?->pertemuan ?? '-'),
                    'catatan' => $s->catatan ?? '',
                ];
            });

        return response()->json([
            'kursusList' => collect([['id' => 'semua', 'label' => 'Semua Kursus']])
                ->concat($courses->map(fn ($c) => ['id' => (string) $c->id, 'label' => $c->nama_kelas]))->values(),
            'kelasList' => collect([['id' => 'semua', 'label' => 'Semua Kelas']])
                ->concat($courses->pluck('kelas.nama')->filter()->unique()->map(fn ($k) => ['id' => $k, 'label' => $k]))->values(),
            'projects' => $subs->concat($projects)->values(),
        ]);
    }

    /** POST /api/v1/mentor/submissions/{submission}/nilai  {nilai, feedback} */
    public function nilaiSubmission(Request $request, AssignmentSubmission $submission): JsonResponse
    {
        $courseId = $submission->assignment?->meeting?->course_id;
        abort_unless($courseId, 404);
        $this->ownCourse($request, $courseId);

        $data = $request->validate(['nilai' => 'required|numeric|min:0|max:100', 'feedback' => 'nullable|string|max:2000']);
        $submission->update($data);

        return response()->json(['ok' => true]);
    }

    /** GET /api/v1/mentor/submissions/{submission}/file  (PDF and pictures inline, the rest as a download) */
    public function submissionFile(Request $request, AssignmentSubmission $submission)
    {
        $courseId = $submission->assignment?->meeting?->course_id;
        abort_unless($courseId, 404);
        $this->ownCourse($request, $courseId);

        return $this->jawabanFile($submission);
    }

    /** GET /api/v1/mentor/kegiatan  (activities the mentor is registered to + own attendance) */
    public function kegiatan(Request $request): JsonResponse
    {
        $user = $request->user();
        $acts = $user->activities()->orderByDesc('waktu_mulai')->get();
        $att = Attendance::where('user_id', $user->id)->whereIn('activity_id', $acts->pluck('id'))->whereNull('course_id')
            ->get()->keyBy('activity_id');

        return response()->json($acts->map(function (Activity $a) use ($att, $user) {
            $r = $att[$a->id] ?? null;
            $mulai = $a->waktu_mulai ? Carbon::parse($a->waktu_mulai) : null;
            $akhir = $a->waktu_akhir ? Carbon::parse($a->waktu_akhir) : null;

            return [
                'id' => $a->id,
                'nama' => $a->nama_kegiatan,
                'kategori' => 'Kegiatan',
                'tanggalMulai' => $mulai?->format('d M Y') ?? '-',
                'tanggalSelesai' => $akhir?->format('d M Y') ?? '-',
                'waktu' => ($mulai?->format('H:i') ?? '--:--').' - '.($akhir?->format('H:i') ?? '--:--'),
                'lokasi' => $a->lokasi ?? '-',
                'penyelenggara' => 'Anagata Academy',
                'deskripsi' => strip_tags((string) $a->deskripsi),
                'status' => $r ? 'sudah' : 'belum',
                'absenStatus' => $r ? ($r->status === 'Hadir' ? 'hadir' : 'tidak-hadir') : null,
                'absenAt' => $r?->waktu_absen ? Carbon::parse($r->waktu_absen)->format('d M Y, H:i') : null,
                'absenBy' => $r ? $user->name : null,
                'fotoAbsen' => $r ? $this->storageUrl($r->file_attache) : null,
            ];
        })->values());
    }

    /** POST /api/v1/mentor/kegiatan/{activity}/absen  {status: hadir|tidak-hadir} */
    public function absenKegiatan(Request $request, Activity $activity): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->activities()->whereKey($activity->id)->exists(), 403);
        $data = $request->validate([
            'status' => 'required|in:hadir,tidak-hadir,izin,sakit',
            'photo_capture' => 'nullable|string',
        ]);

        if (Attendance::where('user_id', $user->id)->where('activity_id', $activity->id)->whereNull('course_id')->whereDate('tanggal', today())->exists()) {
            return response()->json(['message' => 'Sudah absen hari ini untuk kegiatan ini.'], 422);
        }

        $photo = null;
        if (! empty($data['photo_capture'])) {
            $photo = $this->storeAttendancePhoto($user->id, $data['photo_capture']);
            if ($photo === false) {
                return response()->json(['message' => 'Foto tidak valid.'], 422);
            }
        }

        Attendance::create([
            'user_id' => $user->id,
            'activity_id' => $activity->id,
            'tanggal' => today()->toDateString(),
            'waktu_absen' => now(),
            'status' => ['hadir' => 'Hadir', 'tidak-hadir' => 'Tidak Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit'][$data['status']],
            'file_attache' => $photo,
        ]);

        return response()->json(['ok' => true, 'message' => 'Absensi kegiatan berhasil disimpan.']);
    }

    /** GET /api/v1/mentor/eraport  (open batches of the mentor's courses + their entries) */
    public function eraport(Request $request): JsonResponse
    {
        $courses = $this->courses($request)->keyBy('id');
        $batches = EraportBatch::with('entries.student:id,name')
            ->whereIn('course_id', $courses->keys())
            ->orderByDesc('id')->get();

        $kelasList = $batches->map(function ($b) use ($courses) {
            $c = $courses[$b->course_id];
            $done = $b->entries->filter(fn ($e) => ! is_null($e->logic_score) && ! is_null($e->creativity_score));

            return [
                'id' => $b->id, 'courseId' => $c->id,
                'nama' => $c->nama_kelas, 'deskripsi' => $c->nama_kelas,
                'semester' => $b->semester_label ?? '-', 'semesterId' => $b->semester_id,
                'status' => $b->status, 'kategori' => $c->kategori?->nama_kategori ?? '-',
                'platform' => $b->entries->pluck('platform')->filter()->first() ?? ($c->kategori?->nama_kategori ?? '-'),
                'totalSiswa' => $b->entries->count(), 'sudahDinilai' => $done->count(),
                'rataRata' => $done->count() ? (int) round($done->avg(fn ($e) => ((float) $e->logic_score + (float) $e->creativity_score + (float) $e->avg_project_score) / 3)) : 0,
                'tipe' => $this->tipe($c),
                'editable' => $b->status !== 'PUBLISHED',
            ];
        })->values();

        $siswaList = $batches->flatMap(fn ($b) => $b->entries->map(fn (EraportEntry $e) => [
            'id' => $e->id, 'userId' => $e->user_id, 'kelasId' => $b->id,
            'nama' => $e->student?->name ?? '-', 'nis' => (string) $e->user_id,
            'nilaiProyek' => $e->avg_project_score, 'nilaiLogika' => $e->logic_score, 'predikatLogika' => $e->logic_predicate,
            'nilaiKreativitas' => $e->creativity_score, 'predikatKreativitas' => $e->creativity_predicate,
            'catatan' => $e->mentor_note,
            'hadir' => (int) $e->hadir_count, 'sakit' => (int) $e->sakit_count, 'izin' => (int) $e->izin_count, 'alpha' => (int) $e->alpha_count,
            'status' => ! is_null($e->logic_score ?? $e->logic_predicate) && ! is_null($e->creativity_score ?? $e->creativity_predicate) ? 'completed' : 'draft',
            'locked' => (bool) $e->locked_at,
        ]))->values();

        return response()->json(['kelasList' => $kelasList, 'siswaList' => $siswaList]);
    }

    /** PUT /api/v1/mentor/eraport/entries/{entry}  (same rules as Mentor\EraportEntryController@update) */
    public function simpanEraport(Request $request, EraportEntry $entry): JsonResponse
    {
        $this->ownCourse($request, (int) $entry->batch?->course_id);
        if ($entry->locked_at) {
            return response()->json(['message' => 'Entry sudah dikunci (batch publish).'], 423);
        }

        $data = $request->validate([
            'platform' => ['nullable', 'string', 'max:80'],
            'avg_project_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'logic_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'logic_predicate' => ['nullable', 'string', 'max:30'],
            'creativity_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'creativity_predicate' => ['nullable', 'string', 'max:30'],
            'mentor_note' => ['nullable', 'string', 'max:5000'],
            'hadir_count' => ['nullable', 'integer', 'min:0'],
            'sakit_count' => ['nullable', 'integer', 'min:0'],
            'izin_count' => ['nullable', 'integer', 'min:0'],
            'alpha_count' => ['nullable', 'integer', 'min:0'],
        ]);
        $data['mentor_id'] = $request->user()->id;
        $entry->update($data);

        return response()->json(['ok' => true]);
    }

    /** GET /api/v1/mentor/materi/{course}  (lessons of a course, for the meeting "materi" tab) */
    public function materi(Request $request, int $course): JsonResponse
    {
        $this->ownCourse($request, $course);

        return response()->json(Lesson::where('course_id', $course)->orderBy('pertemuan_ke')->get()->map(fn ($l) => [
            'id' => $l->id, 'pertemuan' => $l->pertemuan_ke, 'meetingId' => $l->pertemuan_id, 'judul' => $l->judul, 'konten' => $l->konten,
            'videos' => collect([$l->video_url1, $l->video_url2, $l->video_url3])->filter()->map(fn ($u) => $this->media($u))->values(),
        ])->values());
    }

    // ------------------------------------------------------------ rekap nilai

    /** GET /api/v1/mentor/kelas/{course}/rekap-nilai */
    public function rekapNilai(Request $request, int $course): JsonResponse
    {
        $c = $this->ownCourse($request, $course);

        return response()->json($this->recapPayload($c,
            route('api.v1.mentor.kelas.rekap.excel', $c->id, false),
            route('api.v1.mentor.kelas.rekap.pdf', $c->id, false)));
    }

    /** GET /api/v1/mentor/kelas/{course}/rekap-nilai/excel (same file as the Blade export) */
    public function rekapNilaiExcel(Request $request, int $course)
    {
        return $this->recapExcel($this->ownCourse($request, $course));
    }

    /** GET /api/v1/mentor/kelas/{course}/rekap-nilai/pdf (same view as the Blade export) */
    public function rekapNilaiPdf(Request $request, int $course)
    {
        return $this->recapPdf($this->ownCourse($request, $course));
    }
}
