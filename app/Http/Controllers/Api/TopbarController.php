<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Topbar of the React SPA (search + notifications) for Mentor (2), Peserta (3)
 * and PIC Sekolah (6). Everything is scoped to what that user may already see
 * on their own pages:
 *   - peserta: courses they are enrolled in (+ open courses of their jenjang), their activities
 *   - mentor : courses where they are mentor_id / mentor_id_2 / mentor_id_3
 *   - sekolah: peserta with the same sekolah_id and the courses those peserta follow
 *
 * Notifications are derived from existing data (there is no notifications table),
 * each with a stable key; spa_notification_reads remembers which keys were read.
 *
 * Every result carries `page`: the SPA page key to open (see src/lib/routes.js).
 */
class TopbarController extends Controller
{
    private const PER_GROUP = 5;

    // ------------------------------------------------------------------ scope

    /** Course ids visible to the user (for search & notifications). */
    private function courseIds($user, bool $includeOpen = false): Collection
    {
        $ids = match ((int) $user->role_id) {
            3 => DB::table('enrollments')->where('user_id', $user->id)->pluck('course_id')
                ->when($includeOpen, fn ($ids) => $ids->merge(
                    DB::table('courses')->whereNull('deleted_at')->where('status', 'Aktif')
                        ->when($user->jenjang_id, fn ($q) => $q->where('jenjang_id', $user->jenjang_id))
                        ->pluck('id')
                )),
            2 => DB::table('courses')->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('mentor_id', $user->id)
                    ->orWhere('mentor_id_2', $user->id)->orWhere('mentor_id_3', $user->id))
                ->pluck('id'),
            6 => DB::table('courses')->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('sekolah_id', $user->sekolah_id ?: -1)
                    ->orWhereIn('id', DB::table('enrollments')->whereIn('user_id', $this->schoolStudents($user))->select('course_id')))
                ->pluck('id'),
            default => collect(),
        };

        return $ids->unique()->values();
    }

    private function schoolStudents($user)
    {
        return DB::table('users')->where('role_id', 3)->whereNull('deleted_at')
            ->where('sekolah_id', $user->sekolah_id ?: -1)->select('id');
    }

    // ----------------------------------------------------------------- search

    /** GET /api/v1/search?q=  ->  { q, groups: [{ key, label, items: [{type,id,title,subtitle,page}] }] } */
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['q' => $q, 'groups' => []]);
        }

        $user = $request->user();
        $like = '%'.addcslashes($q, '%_\\').'%';
        $role = (int) $user->role_id;
        $groups = [];

        $courseIds = $this->courseIds($user, includeOpen: $role === 3);
        $coursePage = match ($role) { 3 => 'kursus', 2 => 'kursus-saya', default => 'silabus' };

        $groups[] = ['key' => 'kursus', 'label' => 'Kursus', 'items' => DB::table('courses')
            ->whereIn('id', $courseIds)->whereNull('deleted_at')
            ->where(fn ($w) => $w->where('nama_kelas', 'like', $like)->orWhere('kode_unik', 'like', $like))
            ->orderByDesc('waktu_mulai')->limit(self::PER_GROUP)
            ->get(['id', 'nama_kelas', 'kode_unik', 'status'])
            ->map(fn ($c) => [
                'type' => 'course', 'id' => $c->id, 'title' => $c->nama_kelas,
                'subtitle' => trim(($c->kode_unik ?? '').' · '.($c->status ?? ''), ' ·'), 'page' => $coursePage,
            ])];

        // Materials (topics): only courses the user actually follows / teaches / whose students follow
        $ownCourseIds = $role === 3 ? $this->courseIds($user) : $courseIds;
        $groups[] = ['key' => 'materi', 'label' => 'Materi & Topik', 'items' => DB::table('lessons')
            ->join('courses', 'courses.id', '=', 'lessons.course_id')
            ->whereIn('lessons.course_id', $ownCourseIds)->whereNull('courses.deleted_at')
            ->where('lessons.judul', 'like', $like)
            ->orderBy('lessons.course_id')->orderBy('lessons.pertemuan_ke')->limit(self::PER_GROUP)
            ->get(['lessons.id', 'lessons.judul', 'lessons.pertemuan_ke', 'lessons.course_id', 'courses.nama_kelas'])
            ->map(fn ($l) => [
                'type' => 'lesson', 'id' => $l->id, 'courseId' => $l->course_id, 'title' => $l->judul,
                'subtitle' => 'Pertemuan '.($l->pertemuan_ke ?? '-').' · '.$l->nama_kelas,
                'page' => match ($role) { 3 => 'materi-tugas', 2 => 'kursus-saya', default => 'silabus' },
            ])];

        if ($role === 3) {
            $groups[] = ['key' => 'tugas', 'label' => 'Tugas', 'items' => DB::table('assignments')
                ->join('meetings', 'meetings.id', '=', 'assignments.meeting_id')
                ->join('courses', 'courses.id', '=', 'meetings.course_id')
                ->whereIn('meetings.course_id', $ownCourseIds)->whereNull('courses.deleted_at')
                ->where('assignments.status', 'terbit')
                ->where('assignments.judul', 'like', $like)
                ->orderByDesc('assignments.deadline')->limit(self::PER_GROUP)
                ->get(['assignments.id', 'assignments.judul', 'assignments.deadline', 'meetings.course_id', 'courses.nama_kelas'])
                ->map(fn ($a) => [
                    'type' => 'assignment', 'id' => $a->id, 'courseId' => $a->course_id, 'title' => $a->judul,
                    'subtitle' => $a->nama_kelas.($a->deadline ? ' · deadline '.Carbon::parse($a->deadline)->locale('id')->translatedFormat('j M Y') : ''),
                    'page' => 'materi-tugas',
                ])];

            $groups[] = ['key' => 'kegiatan', 'label' => 'Kegiatan', 'items' => DB::table('activities')
                ->join('activity_user', 'activity_user.activity_id', '=', 'activities.id')
                ->where('activity_user.user_id', $user->id)->whereNull('activities.deleted_at')
                ->where('activities.nama_kegiatan', 'like', $like)
                ->orderByDesc('activities.waktu_mulai')->limit(self::PER_GROUP)
                ->get(['activities.id', 'activities.nama_kegiatan', 'activities.lokasi'])
                ->map(fn ($a) => [
                    'type' => 'activity', 'id' => $a->id, 'title' => $a->nama_kegiatan,
                    'subtitle' => $a->lokasi ?: 'Kegiatan', 'page' => 'kursus',
                ])];
        }

        if ($role === 2 || $role === 6) {
            // People: students of the mentor's courses / of the school
            $students = $role === 2
                ? DB::table('enrollments')->whereIn('course_id', $courseIds)->select('user_id')
                : $this->schoolStudents($user);

            $groups[] = ['key' => 'siswa', 'label' => 'Siswa', 'items' => DB::table('users')
                ->whereIn('id', $students)->where('role_id', 3)->whereNull('deleted_at')
                ->where('name', 'like', $like)
                ->orderBy('name')->limit(self::PER_GROUP)
                ->get(['id', 'name'])
                ->map(fn ($u) => [
                    'type' => 'student', 'id' => $u->id, 'title' => $u->name, 'subtitle' => 'Peserta',
                    'page' => $role === 2 ? 'absensi-siswa' : 'daftar-peserta',
                ])];
        }

        if ($role === 6) {
            $mentorIds = DB::table('courses')->whereIn('id', $courseIds)
                ->get(['mentor_id', 'mentor_id_2', 'mentor_id_3'])
                ->flatMap(fn ($c) => [$c->mentor_id, $c->mentor_id_2, $c->mentor_id_3])->filter()->unique();

            $groups[] = ['key' => 'mentor', 'label' => 'Mentor', 'items' => DB::table('users')
                ->whereIn('id', $mentorIds)->whereNull('deleted_at')->where('name', 'like', $like)
                ->orderBy('name')->limit(self::PER_GROUP)->get(['id', 'name'])
                ->map(fn ($u) => [
                    'type' => 'mentor', 'id' => $u->id, 'title' => $u->name, 'subtitle' => 'Mentor',
                    'page' => 'laporan-mentor',
                ])];
        }

        return response()->json([
            'q' => $q,
            'groups' => collect($groups)->filter(fn ($g) => $g['items']->isNotEmpty())->values(),
        ]);
    }

    // ---------------------------------------------------------- notifications

    /** GET /api/v1/notifications  ->  { unread, items: [{id,type,title,body,time,page,read}] } */
    public function notifications(Request $request): JsonResponse
    {
        $user = $request->user();
        $items = $this->feed($user);
        $read = $this->readKeys($user->id, $items->pluck('id'));

        $items = $items->map(fn ($n) => $n + ['read' => isset($read[$n['id']])])->values();

        return response()->json([
            'unread' => $items->where('read', false)->count(),
            'items' => $items,
            'tracking' => $this->trackingEnabled(),
        ]);
    }

    /** POST /api/v1/notifications/read   body: { ids: ["graded:12", ...] }  or  { all: true } */
    public function markRead(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => 'array|max:200',
            'ids.*' => 'string|max:80',
            'all' => 'boolean',
        ]);

        $user = $request->user();
        $valid = $this->feed($user)->pluck('id');
        // Only keys that really belong to this user's feed.
        $keys = ! empty($data['all']) ? $valid : $valid->intersect($data['ids'] ?? []);

        if ($this->trackingEnabled() && $keys->isNotEmpty()) {
            $now = now();
            DB::table('spa_notification_reads')->insertOrIgnore(
                $keys->map(fn ($k) => ['user_id' => $user->id, 'notif_key' => $k, 'read_at' => $now])->values()->all()
            );
        }

        return $this->notifications($request);
    }

    private function trackingEnabled(): bool
    {
        static $has;

        return $has ??= Schema::hasTable('spa_notification_reads');
    }

    private function readKeys(int $userId, Collection $keys): array
    {
        if (! $this->trackingEnabled() || $keys->isEmpty()) {
            return [];
        }

        return DB::table('spa_notification_reads')->where('user_id', $userId)
            ->whereIn('notif_key', $keys)->pluck('notif_key')->flip()->all();
    }

    /** Newest first; upcoming items (meetings/deadlines) are dated by when they happen. */
    private function feed($user): Collection
    {
        $items = match ((int) $user->role_id) {
            3 => $this->pesertaFeed($user),
            2 => $this->mentorFeed($user),
            6 => $this->sekolahFeed($user),
            default => collect(),
        };

        return $items->sortByDesc('time')->take(30)->values();
    }

    private function item(string $id, string $type, string $title, string $body, $time, string $page): array
    {
        return [
            'id' => $id, 'type' => $type, 'title' => $title, 'body' => $body,
            'time' => Carbon::parse($time)->toIso8601String(), 'page' => $page,
        ];
    }

    private function meetingItems(Collection $courseIds, string $page): Collection
    {
        return DB::table('meetings')->join('courses', 'courses.id', '=', 'meetings.course_id')
            ->whereIn('meetings.course_id', $courseIds)->whereNull('courses.deleted_at')
            ->whereBetween('meetings.tanggal_pelaksanaan', [today()->toDateString(), today()->addDays(2)->toDateString()])
            ->get(['meetings.id', 'meetings.pertemuan', 'meetings.judul', 'meetings.tanggal_pelaksanaan', 'meetings.jam_mulai', 'courses.nama_kelas'])
            ->map(function ($m) use ($page) {
                $date = Carbon::parse($m->tanggal_pelaksanaan);
                $when = $date->isToday() ? 'Hari ini' : ($date->isTomorrow() ? 'Besok' : $date->locale('id')->translatedFormat('l, j M'));

                return $this->item("meeting:{$m->id}", 'jadwal', "{$when}: Pertemuan {$m->pertemuan}",
                    trim("{$m->judul} · {$m->nama_kelas}".($m->jam_mulai ? ' · '.substr($m->jam_mulai, 0, 5) : '')),
                    $date->toDateString().' '.($m->jam_mulai ?: '07:00:00'), $page);
            });
    }

    private function pesertaFeed($user): Collection
    {
        $courseIds = $this->courseIds($user);
        $since = now()->subDays(30);

        $meetings = $this->meetingItems($courseIds, 'absen-hari-ini');

        $deadlines = DB::table('assignments')->join('meetings', 'meetings.id', '=', 'assignments.meeting_id')
            ->join('courses', 'courses.id', '=', 'meetings.course_id')
            ->whereIn('meetings.course_id', $courseIds)->whereNull('courses.deleted_at')
            ->where('assignments.status', 'terbit')
            ->whereBetween('assignments.deadline', [now(), now()->addDays(3)])
            ->whereNotExists(fn ($q) => $q->from('assignment_submissions')
                ->whereColumn('assignment_submissions.assignment_id', 'assignments.id')
                ->where('assignment_submissions.user_id', $user->id))
            ->get(['assignments.id', 'assignments.judul', 'assignments.deadline', 'courses.nama_kelas'])
            ->map(fn ($a) => $this->item("deadline:{$a->id}", 'tugas', 'Deadline tugas: '.$a->judul,
                $a->nama_kelas.' · '.Carbon::parse($a->deadline)->locale('id')->diffForHumans(), $a->deadline, 'materi-tugas'));

        $graded = DB::table('assignment_submissions')->join('assignments', 'assignments.id', '=', 'assignment_submissions.assignment_id')
            ->where('assignment_submissions.user_id', $user->id)->whereNotNull('assignment_submissions.nilai')
            ->where('assignment_submissions.updated_at', '>=', $since)
            ->get(['assignment_submissions.id', 'assignment_submissions.nilai', 'assignment_submissions.feedback', 'assignment_submissions.updated_at', 'assignments.judul'])
            ->map(fn ($s) => $this->item("graded:{$s->id}", 'nilai', 'Tugas dinilai: '.$s->judul,
                'Nilai Anda: '.$s->nilai.$this->komentar($s->feedback), $s->updated_at, 'materi-tugas'));

        $scores = DB::table('scores')->join('meetings', 'meetings.id', '=', 'scores.meeting_id')
            ->where('scores.peserta_id', $user->id)->whereNull('scores.deleted_at')
            ->where('scores.created_at', '>=', $since)
            ->get(['scores.id', 'scores.total_score', 'scores.feedback', 'scores.created_at', 'meetings.pertemuan', 'meetings.judul'])
            ->map(fn ($s) => $this->item("score:{$s->id}", 'nilai', "Nilai pertemuan {$s->pertemuan} masuk",
                "{$s->judul} · total {$s->total_score}".$this->komentar($s->feedback), $s->created_at, 'materi-tugas'));

        $certs = DB::table('certificates')->where('user_id', $user->id)->where('status', 'Diterbitkan')
            ->where('updated_at', '>=', now()->subDays(60))
            ->get(['id', 'kode_sertifikat', 'updated_at'])
            ->map(fn ($c) => $this->item("cert:{$c->id}", 'sertifikat', 'Sertifikat diterbitkan',
                'Kode '.($c->kode_sertifikat ?: '-'), $c->updated_at, 'sertifikat'));

        $eraports = DB::table('eraports')->where('user_id', $user->id)->whereNotNull('published_at')
            ->where('published_at', '>=', now()->subDays(60))
            ->get(['id', 'report_number', 'published_at'])
            ->map(fn ($e) => $this->item("eraport:{$e->id}", 'eraport', 'E-Raport Anda sudah terbit',
                'No. '.($e->report_number ?: '-'), $e->published_at, 'e-raport'));

        return $meetings->concat($deadlines)->concat($graded)->concat($scores)
            ->concat($certs)->concat($eraports)->concat($this->helpdeskItems($user));
    }

    /** Start of the mentor's comment, for one line of a notification. */
    private function komentar(?string $teks): string
    {
        return trim((string) $teks) === '' ? '' : ' · "'.\Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', $teks)), 80).'"';
    }

    private function mentorFeed($user): Collection
    {
        $courseIds = $this->courseIds($user);

        $meetings = $this->meetingItems($courseIds, 'absen-kursus');

        $toGrade = DB::table('assignment_submissions')->join('assignments', 'assignments.id', '=', 'assignment_submissions.assignment_id')
            ->join('meetings', 'meetings.id', '=', 'assignments.meeting_id')
            ->whereIn('meetings.course_id', $courseIds)->whereNull('assignment_submissions.nilai')
            ->where('assignment_submissions.created_at', '>=', now()->subDays(14))
            ->selectRaw('assignments.id, assignments.judul, COUNT(*) n, MAX(assignment_submissions.created_at) last_at')
            ->groupBy('assignments.id', 'assignments.judul')->get()
            ->map(fn ($a) => $this->item("to-grade:{$a->id}:{$a->n}", 'tugas', "{$a->n} pengumpulan menunggu dinilai",
                $a->judul, $a->last_at, 'project'));

        $eraport = DB::table('eraport_batches')->join('courses', 'courses.id', '=', 'eraport_batches.course_id')
            ->whereIn('eraport_batches.course_id', $courseIds)->where('eraport_batches.status', 'DRAFT')
            ->get(['eraport_batches.id', 'eraport_batches.semester_label', 'eraport_batches.created_at', 'courses.nama_kelas'])
            ->map(fn ($b) => $this->item("eraport-draft:{$b->id}", 'eraport', 'E-Raport perlu dilengkapi',
                trim($b->nama_kelas.' · '.($b->semester_label ?? ''), ' ·'), $b->created_at, 'e-raport-guru'));

        $kegiatan = DB::table('activities')->join('activity_user', 'activity_user.activity_id', '=', 'activities.id')
            ->where('activity_user.user_id', $user->id)->whereNull('activities.deleted_at')
            ->whereBetween('activities.waktu_mulai', [today(), today()->addDays(3)->endOfDay()])
            ->get(['activities.id', 'activities.nama_kegiatan', 'activities.waktu_mulai', 'activities.lokasi'])
            ->map(fn ($a) => $this->item("activity:{$a->id}", 'jadwal', 'Kegiatan: '.$a->nama_kegiatan,
                ($a->lokasi ?: '-').' · '.Carbon::parse($a->waktu_mulai)->locale('id')->translatedFormat('l, j M H.i'),
                $a->waktu_mulai, 'absen-kegiatan'));

        return $meetings->concat($toGrade)->concat($eraport)->concat($kegiatan)->concat($this->helpdeskItems($user));
    }

    private function sekolahFeed($user): Collection
    {
        $courseIds = $this->courseIds($user);

        $meetings = DB::table('meetings')->whereIn('course_id', $courseIds)
            ->whereDate('tanggal_pelaksanaan', today())->count();
        $today = $meetings
            ? collect([$this->item('school-today:'.today()->toDateString(), 'jadwal', "{$meetings} pertemuan berlangsung hari ini",
                'Lihat laporan absensi siswa', today()->setTime(7, 0), 'laporan-absensi')])
            : collect();

        $eraports = DB::table('eraports')->where('sekolah_id', $user->sekolah_id ?: -1)
            ->whereNotNull('published_at')->where('published_at', '>=', now()->subDays(60))
            ->selectRaw('batch_id, COUNT(*) n, MAX(published_at) last_at')->groupBy('batch_id')->get()
            ->map(fn ($e) => $this->item("eraport-batch:{$e->batch_id}:{$e->n}", 'eraport', "E-Raport {$e->n} peserta diterbitkan",
                'Buka E-Raport Peserta', $e->last_at, 'e-raport-peserta'));

        $notes = DB::table('mentor_notes')->join('meetings', 'meetings.id', '=', 'mentor_notes.meeting_id')
            ->join('courses', 'courses.id', '=', 'meetings.course_id')
            ->whereIn('meetings.course_id', $courseIds)->where('mentor_notes.created_at', '>=', now()->subDays(14))
            ->get(['mentor_notes.id', 'mentor_notes.created_at', 'meetings.pertemuan', 'courses.nama_kelas'])
            ->map(fn ($n) => $this->item("mentor-note:{$n->id}", 'laporan', 'Laporan harian mentor baru',
                "{$n->nama_kelas} · pertemuan {$n->pertemuan}", $n->created_at, 'laporan-mentor'));

        $newStudents = DB::table('users')->whereIn('id', $this->schoolStudents($user))
            ->where('created_at', '>=', now()->subDays(14))->count();
        $students = $newStudents
            ? collect([$this->item('new-students:'.now()->format('o-W').":{$newStudents}", 'peserta', "{$newStudents} peserta baru terdaftar",
                '14 hari terakhir', now()->startOfDay(), 'daftar-peserta')])
            : collect();

        return $today->concat($eraports)->concat($notes)->concat($students)->concat($this->helpdeskItems($user));
    }

    /** Replies from admin on the user's own helpdesk tickets. */
    private function helpdeskItems($user): Collection
    {
        return DB::table('helpdesk_messages')->join('helpdesk_tickets', 'helpdesk_tickets.id', '=', 'helpdesk_messages.ticket_id')
            ->where('helpdesk_tickets.user_id', $user->id)->where('helpdesk_messages.sender_type', 'admin')
            ->where('helpdesk_messages.created_at', '>=', now()->subDays(30))
            ->get(['helpdesk_messages.id', 'helpdesk_messages.message', 'helpdesk_messages.created_at', 'helpdesk_tickets.subject'])
            ->map(fn ($m) => $this->item("helpdesk:{$m->id}", 'helpdesk', 'Balasan Helpdesk: '.($m->subject ?: 'Tiket'),
                mb_strimwidth(strip_tags((string) $m->message), 0, 120, '…'), $m->created_at, 'dashboard'));
    }
}
