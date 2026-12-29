<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Meeting;
use App\Models\Score;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/** Data of the facilitator report page and of its exports. One row = one meeting. */
class FacilitatorReportService
{
    public const SECTIONS = [
        'laporan' => 'Laporan Pertemuan',
        'aktivitas' => 'Aktivitas Mengajar',
        'kehadiran' => 'Kehadiran Siswa',
        'nilai' => 'Nilai Siswa',
        'pendaftaran' => 'Pendaftaran',
    ];

    private const STATUS = ['selesai' => 'Selesai', 'belum' => 'Belum diabsen', 'terjadwal' => 'Terjadwal'];

    public function payload(User $mentor, array $f): array
    {
        $rows = $this->meetingRows($mentor, $f);
        $absen = $rows->sum('hadir') + $rows->sum('izin') + $rows->sum('alpha');
        $nilai = $rows->whereNotNull('rataNilai');

        return [
            'kelas' => $mentor->mentorCourses()->orderBy('nama_kelas')->get(['id', 'nama_kelas'])->map(fn ($c) => ['id' => $c->id, 'nama' => $c->nama_kelas]),
            'ringkasan' => [
                'pertemuan' => $rows->count(),
                'selesai' => $rows->where('status', 'selesai')->count(),
                'kehadiran' => $absen ? round($rows->sum('hadir') / $absen * 100, 1) : null,
                'rataNilai' => $nilai->count() ? round($nilai->avg('rataNilai'), 1) : null,
            ],
            'rows' => $rows,
        ];
    }

    public function periodLabel(array $f): string
    {
        $d = fn ($v) => Carbon::parse($v)->locale('id')->translatedFormat('j F Y');

        return match (true) {
            ! empty($f['from']) && ! empty($f['to']) => $d($f['from']).' – '.$d($f['to']),
            ! empty($f['from']) => 'Sejak '.$d($f['from']),
            ! empty($f['to']) => 'Sampai '.$d($f['to']),
            default => 'Semua tanggal',
        };
    }

    /** @return array<int, array{title: string, header: array, rows: array}> */
    public function sections(User $mentor, array $f, array $keys): array
    {
        return array_map(function ($key) use ($mentor, $f) {
            [$header, $rows] = $this->{$key}($mentor, $f);

            return ['title' => self::SECTIONS[$key], 'header' => $header, 'rows' => $rows];
        }, $keys);
    }

    // ------------------------------------------------------------ tables

    private function laporan(User $u, array $f): array
    {
        return [
            ['Tanggal', 'Kelas', 'Pertemuan', 'Judul', 'Status', 'Hadir', 'Izin/Sakit', 'Alpha', 'Kehadiran (%)', 'Rata-rata Nilai', 'Tugas', 'Tugas Terkumpul'],
            $this->meetingRows($u, $f)->map(fn ($r) => [
                $r['tanggal'], $r['kelas'], $r['pertemuan'], $r['judul'], self::STATUS[$r['status']],
                $r['hadir'], $r['izin'], $r['alpha'], $r['kehadiran'], $r['rataNilai'], $r['tugas'], $r['terkumpul'],
            ])->all(),
        ];
    }

    private function aktivitas(User $u, array $f): array
    {
        return [
            ['Tanggal', 'Jam', 'Kelas', 'Pertemuan', 'Judul', 'Durasi (jam)', 'Status'],
            $this->meetingRows($u, $f)->map(fn ($r) => [
                $r['tanggal'], $r['jam'], $r['kelas'], $r['pertemuan'], $r['judul'], $r['durasi'], self::STATUS[$r['status']],
            ])->all(),
        ];
    }

    private function kehadiran(User $u, array $f): array
    {
        $meetings = $this->meetingRows($u, $f);
        $rows = Attendance::with(['user:id,name'])->whereIn('meeting_id', $meetings->pluck('id'))
            ->whereIn('user_id', User::where('role_id', 3)->select('id'))
            ->selectRaw("course_id, user_id, SUM(status='Hadir') h, SUM(status='Izin') i, SUM(status='Sakit') s, SUM(status='Tidak Hadir') a, COUNT(*) n")
            ->groupBy('course_id', 'user_id')->get();

        return [
            ['Kelas', 'Siswa', 'Hadir', 'Izin', 'Sakit', 'Alpha', 'Kehadiran (%)'],
            $this->byClassAndName($rows, $meetings, fn ($r) => $r->user?->name, fn ($r, $kelas, $nama) => [
                $kelas, $nama, (int) $r->h, (int) $r->i, (int) $r->s, (int) $r->a, round($r->h / max(1, $r->n) * 100, 1),
            ]),
        ];
    }

    private function nilai(User $u, array $f): array
    {
        $meetings = $this->meetingRows($u, $f);
        $rows = Score::join('meetings', 'meetings.id', '=', 'scores.meeting_id')->whereIn('scores.meeting_id', $meetings->pluck('id'))
            ->selectRaw('meetings.course_id, scores.peserta_id, AVG(creativity_score) c, AVG(design_score) d, AVG(program_score) p, AVG(total_score) t, COUNT(*) n')
            ->groupBy('meetings.course_id', 'scores.peserta_id')->get();
        $names = User::whereIn('id', $rows->pluck('peserta_id'))->pluck('name', 'id');
        $n = fn ($v) => $v === null ? null : round((float) $v, 1);

        return [
            ['Kelas', 'Siswa', 'Creativity', 'Design', 'Programming', 'Rata-rata', 'Pertemuan dinilai'],
            $this->byClassAndName($rows, $meetings, fn ($r) => $names[$r->peserta_id] ?? null, fn ($r, $kelas, $nama) => [
                $kelas, $nama, $n($r->c), $n($r->d), $n($r->p), $n($r->t), (int) $r->n,
            ]),
        ];
    }

    private function pendaftaran(User $u, array $f): array
    {
        $courses = $this->courses($u, $f);
        $rows = Enrollment::with('user:id,name,email,email_is_placeholder')->whereIn('course_id', $courses->keys())
            ->when($f['from'] ?? null, fn ($q, $d) => $q->whereDate('tanggal_daftar', '>=', $d))
            ->when($f['to'] ?? null, fn ($q, $d) => $q->whereDate('tanggal_daftar', '<=', $d))
            ->orderByDesc('tanggal_daftar')->get()->filter(fn ($e) => $e->user);

        return [
            ['Tanggal Daftar', 'Kelas', 'Siswa', 'Email', 'Status'],
            $rows->map(fn ($e) => [
                Carbon::parse($e->tanggal_daftar)->toDateString(), $courses[$e->course_id], $e->user->name,
                $e->user->email_is_placeholder ? '-' : $e->user->email, $e->status === 'aktif' ? 'Aktif' : 'Tidak aktif',
            ])->values()->all(),
        ];
    }

    // ------------------------------------------------------------ queries

    private function byClassAndName(Collection $rows, Collection $meetings, callable $name, callable $line): array
    {
        $kelas = $meetings->pluck('kelas', 'courseId');

        return $rows->filter(fn ($r) => $name($r) !== null)
            ->sortBy(fn ($r) => mb_strtolower($kelas[$r->course_id].'|'.$name($r)))
            ->map(fn ($r) => $line($r, $kelas[$r->course_id], $name($r)))->values()->all();
    }

    /** id => name of the mentor's classes that match the class filter */
    private function courses(User $u, array $f): Collection
    {
        return $u->mentorCourses()->when($f['course_id'] ?? null, fn ($q, $id) => $q->whereKey($id))->pluck('nama_kelas', 'id');
    }

    /** @var array<string, Collection> an export asks for the same rows once per table */
    private array $cache = [];

    private function meetingRows(User $u, array $f): Collection
    {
        return $this->cache[$u->id.json_encode($f)] ??= $this->loadMeetingRows($u, $f);
    }

    private function loadMeetingRows(User $u, array $f): Collection
    {
        $courses = $this->courses($u, $f);
        $meetings = Meeting::whereIn('course_id', $courses->keys())
            ->when($f['from'] ?? null, fn ($q, $d) => $q->whereDate('tanggal_pelaksanaan', '>=', $d))
            ->when($f['to'] ?? null, fn ($q, $d) => $q->whereDate('tanggal_pelaksanaan', '<=', $d))
            ->orderByDesc('tanggal_pelaksanaan')->orderByDesc('id')->get();
        $ids = $meetings->pluck('id');

        // Mentor self-attendance lives in the same table, so only students (role 3) count
        $att = Attendance::whereIn('meeting_id', $ids)->whereIn('user_id', User::where('role_id', 3)->select('id'))
            ->selectRaw("meeting_id, SUM(status='Hadir') h, SUM(status IN ('Izin','Sakit')) i, SUM(status='Tidak Hadir') a, COUNT(*) n")
            ->groupBy('meeting_id')->get()->keyBy('meeting_id');
        $nilai = Score::whereIn('meeting_id', $ids)->selectRaw('meeting_id, AVG(total_score) v')->groupBy('meeting_id')->pluck('v', 'meeting_id');
        $tugas = Assignment::terbit()->whereIn('meeting_id', $ids)->selectRaw('meeting_id, COUNT(*) n')->groupBy('meeting_id')->pluck('n', 'meeting_id');
        $kumpul = AssignmentSubmission::join('assignments', 'assignments.id', '=', 'assignment_submissions.assignment_id')
            ->whereIn('assignments.meeting_id', $ids)->selectRaw('assignments.meeting_id, COUNT(*) n')->groupBy('assignments.meeting_id')->pluck('n', 'meeting_id');

        return $meetings->map(function (Meeting $m) use ($courses, $att, $nilai, $tugas, $kumpul) {
            $a = $att[$m->id] ?? null;
            $adaJam = $m->jam_mulai && $m->jam_selesai;

            return [
                'id' => $m->id,
                'courseId' => $m->course_id,
                'kelas' => $courses[$m->course_id],
                'pertemuan' => $m->pertemuan,
                'judul' => $m->judul,
                'tanggal' => $m->tanggal_pelaksanaan?->toDateString(),
                'jam' => $adaJam ? $m->jam_mulai->format('H:i').' - '.$m->jam_selesai->format('H:i') : '-',
                'durasi' => $adaJam ? round(abs($m->jam_mulai->diffInMinutes($m->jam_selesai)) / 60, 1) : null,
                'status' => $a ? 'selesai' : ($m->tanggal_pelaksanaan?->gte(today()) ? 'terjadwal' : 'belum'),
                'hadir' => (int) ($a->h ?? 0),
                'izin' => (int) ($a->i ?? 0),
                'alpha' => (int) ($a->a ?? 0),
                'kehadiran' => $a ? round($a->h / $a->n * 100, 1) : null,
                'rataNilai' => isset($nilai[$m->id]) ? round((float) $nilai[$m->id], 1) : null,
                'tugas' => (int) ($tugas[$m->id] ?? 0),
                'terkumpul' => (int) ($kumpul[$m->id] ?? 0),
            ];
        })->when($f['status'] ?? null, fn ($c, $s) => $c->where('status', $s))->values();
    }
}
