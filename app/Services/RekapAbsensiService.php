<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Course;
use App\Models\Meeting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Rekap absensi gabungan mentor + siswa. The role comes from users.role_id: both kinds of rows
 * already share the attendances table and point at the same meeting, so old data is included.
 * One filter() serves the table, the percentages and the CSV export, so they always agree.
 */
class RekapAbsensiService
{
    public const ROLES = ['mentor' => 2, 'siswa' => 3];

    public const STATUSES = ['Hadir', 'Izin', 'Sakit', 'Tidak Hadir'];

    public static function rules(): array
    {
        return [
            'course_id' => ['nullable', 'integer'],
            'meeting_id' => ['nullable', 'integer'],
            'sekolah_id' => ['nullable', 'integer'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
            'status' => ['nullable', 'in:'.implode(',', self::STATUSES)],
            'peran' => ['nullable', 'in:mentor,siswa,peserta'],
            'jenis' => ['nullable', 'in:kursus,kegiatan'],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function filter(array $f): Builder
    {
        $q = Attendance::query()->join('users', 'users.id', '=', 'attendances.user_id')->select('attendances.*');
        foreach (['course_id', 'meeting_id'] as $k) {
            if (! empty($f[$k])) {
                $q->where("attendances.{$k}", $f[$k]);
            }
        }
        if (! empty($f['dari'])) {
            $q->where('attendances.tanggal', '>=', $f['dari']);
        }
        if (! empty($f['sampai'])) {
            $q->where('attendances.tanggal', '<=', $f['sampai']);
        }
        if (! empty($f['status'])) {
            $q->where('attendances.status', $f['status']);
        }
        if (! empty($f['peran'])) {
            $q->where('users.role_id', self::ROLES[$f['peran'] === 'peserta' ? 'siswa' : $f['peran']]);
        } else {
            $q->whereIn('users.role_id', self::ROLES);
        }
        if (! empty($f['jenis'])) {
            $f['jenis'] === 'kegiatan' ? $q->whereNotNull('attendances.activity_id')
                : $q->whereNotNull('attendances.course_id')->whereNull('attendances.activity_id');
        }
        if (! empty($f['sekolah_id'])) {
            $q->where('users.sekolah_id', $f['sekolah_id']);
        }
        if (! empty($f['q'])) {
            $q->where('users.name', 'like', '%'.addcslashes($f['q'], '%_\\').'%');
        }

        if (! empty($f['user_id'])) {
            $q->where('attendances.user_id', $f['user_id']);
        }

        return $q;
    }

    public function rows(array $f): Builder
    {
        return $this->filter($f)->with([
            'user' => fn ($u) => $u->withTrashed()->select('id', 'name', 'email', 'email_is_placeholder', 'role_id', 'sekolah_id', 'deleted_at'),
            'user.sekolah:id,nama_sekolah',
            'course' => fn ($c) => $c->withTrashed()->select('id', 'nama_kelas', 'deleted_at'),
            'activity' => fn ($a) => $a->select('id', 'nama_kegiatan'),
            'meeting:id,pertemuan,judul',
            'recordedByMentor:id,name',
        ])->orderByDesc('attendances.tanggal')->orderByDesc('attendances.id');
    }

    /** One row, used by both the table and the CSV. */
    public function row(Attendance $a): array
    {
        $file = $a->file_attache;

        return [
            'id' => $a->id,
            'userId' => $a->user_id,
            'nama' => $a->user?->name,
            'email' => $a->user && ! $a->user->email_is_placeholder ? $a->user->email : null,
            'peran' => (int) $a->user?->role_id === 2 ? 'mentor' : 'siswa',
            'sekolah' => $a->user?->sekolah?->nama_sekolah,
            'jenis' => $a->activity_id ? 'Kegiatan' : 'Kursus',
            'courseId' => $a->activity_id ? null : $a->course_id,
            'meetingId' => $a->meeting_id,
            'untuk' => $a->course?->nama_kelas ?? $a->activity?->nama_kegiatan,
            'pertemuan' => $a->meeting?->pertemuan,
            'pertemuanJudul' => $a->meeting?->judul,
            'tanggal' => substr((string) $a->tanggal, 0, 10),
            'status' => $a->status,
            'checkIn' => $a->waktu_absen,
            'catatan' => $a->catatan,
            'dicatatOleh' => $a->recordedByMentor?->name,
            'fotoUrl' => $file ? (preg_match('#^https?://#i', $file) ? $file : Storage::disk('public')->url($file)) : null,
        ];
    }

    /** Counts and attendance percentage per role: {mentor: {...}, siswa: {...}} */
    public function ringkasan(array $f): array
    {
        $n = $this->filter($f)->toBase()->select([])
            ->selectRaw('users.role_id, attendances.status, COUNT(*) n')->groupBy('users.role_id', 'attendances.status')->get();

        return collect(self::ROLES)->map(function ($role) use ($n) {
            $c = $n->where('role_id', $role)->pluck('n', 'status');

            return self::hitung(fn ($s) => (int) ($c[$s] ?? 0));
        })->all();
    }

    private static function hitung(callable $get): array
    {
        [$h, $i, $s, $a] = array_map($get, self::STATUSES);
        $total = $h + $i + $s + $a;

        return ['hadir' => $h, 'izin' => $i, 'sakit' => $s, 'alfa' => $a, 'total' => $total,
            'persen' => $total ? round($h / $total * 100, 1) : null];
    }

    /** One attendance record with everything stored about it, and who else was recorded in the same meeting. */
    public function detail(int $id): array
    {
        $a = $this->rows([])->where('attendances.id', $id)->firstOrFail();
        $m = $a->meeting_id ? Meeting::find($a->meeting_id) : null;
        $jam = fn ($v) => $v ? Carbon::parse($v)->format('H:i') : null;
        $sesi = null;
        if ($m) {
            $q = fn (int $role) => DB::table('attendances as a')->join('users as u', 'u.id', '=', 'a.user_id')
                ->where('a.meeting_id', $m->id)->whereNull('a.deleted_at')->where('u.role_id', $role);
            $n = $q(3)->selectRaw('a.status, COUNT(*) n')->groupBy('a.status')->pluck('n', 'status');
            $sesi = [
                'siswa' => self::hitung(fn ($s) => (int) ($n[$s] ?? 0)),
                'mentor' => $q(2)->orderBy('u.name')->get(['a.id', 'u.name', 'a.status'])->map(fn ($r) => ['absensiId' => $r->id, 'nama' => $r->name, 'status' => $r->status]),
            ];
        }

        return $this->row($a) + [
            'lat' => $a->latitude !== null ? (float) $a->latitude : null,
            'lng' => $a->longitude !== null ? (float) $a->longitude : null,
            'dicatatPada' => $a->created_at?->toDateTimeString(),
            'diubahPada' => $a->updated_at && $a->created_at && $a->updated_at->gt($a->created_at) ? $a->updated_at->toDateTimeString() : null,
            'jadwal' => $m ? ['tanggal' => $m->tanggal_pelaksanaan?->toDateString(), 'mulai' => $jam($m->jam_mulai), 'selesai' => $jam($m->jam_selesai)] : null,
            'sesi' => $sesi,
            'orang' => $this->orang((int) $a->user_id),
        ];
    }

    /** People with attendance (or courses), one row each: the "Rekap Murid" / "Rekap Fasilitator" list. */
    public function perOrang(array $f): Builder
    {
        $hitung = $this->filter(array_diff_key($f, ['q' => 1, 'sekolah_id' => 1]))->select('attendances.user_id')
            ->selectRaw("SUM(attendances.status = 'Hadir') hadir, SUM(attendances.status = 'Izin') izin, SUM(attendances.status = 'Sakit') sakit,
                SUM(attendances.status = 'Tidak Hadir') alfa, COUNT(*) total, MAX(attendances.tanggal) terakhir")->groupBy('attendances.user_id');

        return User::withTrashed()->joinSub($hitung, 'h', 'h.user_id', '=', 'users.id')
            ->select('users.id', 'users.name', 'users.role_id', 'users.sekolah_id', 'users.kelas_id', 'users.jenjang_id', 'h.hadir', 'h.izin', 'h.sakit', 'h.alfa', 'h.total', 'h.terakhir')
            ->with(['sekolah:id,nama_sekolah', 'kelas:id,nama', 'jenjang:id,nama_jenjang'])
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where('users.name', 'like', '%'.addcslashes($v, '%_\\').'%'))
            ->when($f['sekolah_id'] ?? null, fn ($q, $v) => $q->where('users.sekolah_id', $v))
            ->orderBy('users.name')->orderBy('users.id');
    }

    public function orangRow(User $u): array
    {
        $n = ['Hadir' => $u->hadir, 'Izin' => $u->izin, 'Sakit' => $u->sakit, 'Tidak Hadir' => $u->alfa];

        return ['id' => $u->id, 'nama' => $u->name, 'peran' => (int) $u->role_id === 2 ? 'mentor' : 'siswa', 'sekolah' => $u->sekolah?->nama_sekolah,
            'kelas' => trim(($u->jenjang?->nama_jenjang ?? '').' '.($u->kelas?->nama ?? '')) ?: null, 'terakhir' => $u->terakhir]
            + self::hitung(fn ($s) => (int) $n[$s]);
    }

    /**
     * Recap of one student or facilitator over all their records: the same numbers they see in
     * Riwayat Absensi (student) and Absensi Mentor (facilitator).
     */
    public function orang(int $userId): array
    {
        $u = User::withTrashed()->with(['sekolah:id,nama_sekolah', 'kelas:id,nama', 'jenjang:id,nama_jenjang'])->whereIn('role_id', self::ROLES)->findOrFail($userId);
        $peran = (int) $u->role_id === 2 ? 'mentor' : 'siswa';
        $per = $this->filter(['user_id' => $userId])->toBase()->select([])
            ->selectRaw('IF(attendances.activity_id IS NULL, attendances.course_id, NULL) cid, attendances.activity_id aid, attendances.status, COUNT(*) n, MAX(attendances.tanggal) terakhir')
            ->groupBy('cid', 'aid', 'attendances.status')->get();
        $kursus = Course::withTrashed()->whereIn('id', $per->pluck('cid')->filter()->unique())->pluck('nama_kelas', 'id');
        $kegiatan = DB::table('activities')->whereIn('id', $per->pluck('aid')->filter()->unique())->pluck('nama_kegiatan', 'id');

        // Past meetings of a facilitator's own courses without a check-in (status "belum" on their page)
        $belum = collect();
        if ($peran === 'mentor') {
            $belum = Meeting::whereIn('course_id', $u->mentorCourses()->select('id'))->whereNotNull('tanggal_pelaksanaan')->where('tanggal_pelaksanaan', '<=', now()->endOfDay())
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('attendances as a')->whereColumn('a.meeting_id', 'meetings.id')->where('a.user_id', $u->id)->whereNull('a.deleted_at'))
                ->selectRaw('course_id, COUNT(*) n')->groupBy('course_id')->pluck('n', 'course_id');
            $kursus = $kursus->union(Course::whereIn('id', $belum->keys())->pluck('nama_kelas', 'id'));
        }

        $perKursus = $per->groupBy(fn ($r) => $r->aid ? "a{$r->aid}" : "c{$r->cid}");
        foreach ($belum->keys() as $cid) {
            $perKursus["c{$cid}"] ??= collect();
        }

        return [
            'id' => $u->id, 'nama' => $u->name, 'email' => $u->email_is_placeholder ? null : $u->email, 'peran' => $peran, 'nis' => $u->nis,
            'sekolah' => $u->sekolah?->nama_sekolah, 'kelas' => trim(($u->jenjang?->nama_jenjang ?? '').' '.($u->kelas?->nama ?? '')) ?: null, 'dihapus' => $u->trashed(),
            'ringkasan' => self::hitung(fn ($s) => (int) $per->where('status', $s)->sum('n')) + ['belum' => $peran === 'mentor' ? (int) $belum->sum() : null],
            'perKursus' => $perKursus->map(function ($rows, $k) use ($kursus, $kegiatan, $belum, $peran) {
                $id = (int) substr($k, 1);
                $kegiatanKah = $k[0] === 'a';

                return ['kunci' => $k, 'jenis' => $kegiatanKah ? 'Kegiatan' : 'Kursus', 'courseId' => $kegiatanKah ? null : ($id ?: null),
                    'nama' => ($kegiatanKah ? $kegiatan : $kursus)[$id] ?? 'Lainnya', 'terakhir' => $rows->max('terakhir'),
                    'belum' => $peran === 'mentor' && ! $kegiatanKah ? (int) ($belum[$id] ?? 0) : null]
                    + self::hitung(fn ($s) => (int) $rows->where('status', $s)->sum('n'));
            })->sortByDesc('terakhir')->values(),
        ];
    }

    /** Course view: every meeting with its student counts, who is still missing, and mentor check-ins. */
    public function perPertemuan(int $courseId, ?string $dari = null, ?string $sampai = null): array
    {
        $meetings = Meeting::where('course_id', $courseId)
            ->when($dari, fn ($q) => $q->where('tanggal_pelaksanaan', '>=', $dari))
            ->when($sampai, fn ($q) => $q->where('tanggal_pelaksanaan', '<=', $sampai))
            ->orderBy('pertemuan')->orderBy('id')->get();
        $siswa = DB::table('enrollments')->where('course_id', $courseId)->where('status', 'aktif')->distinct()->pluck('user_id');
        $att = DB::table('attendances as a')->join('users as u', 'u.id', '=', 'a.user_id')
            ->whereIn('a.meeting_id', $meetings->pluck('id'))->whereNull('a.deleted_at')->whereIn('u.role_id', self::ROLES)
            ->get(['a.meeting_id', 'a.user_id', 'a.status', 'u.role_id', 'u.name'])->groupBy('meeting_id');

        return $meetings->map(function ($m) use ($att, $siswa) {
            $rows = $att[$m->id] ?? collect();
            $s = $rows->where('role_id', 3);

            return [
                'id' => $m->id,
                'nomor' => $m->pertemuan,
                'judul' => $m->judul,
                'tanggal' => $m->tanggal_pelaksanaan?->toDateString(),
                'siswa' => self::hitung(fn ($st) => $s->where('status', $st)->count()),
                'belumAbsen' => $siswa->diff($s->pluck('user_id'))->count(),
                'mentor' => $rows->where('role_id', 2)->map(fn ($r) => ['nama' => $r->name, 'status' => $r->status])->values(),
            ];
        })->all();
    }

    public function options(): array
    {
        return [
            'kursus' => Course::orderBy('nama_kelas')->get(['id', 'nama_kelas'])->map(fn ($c) => ['value' => $c->id, 'label' => $c->nama_kelas]),
            'sekolah' => DB::table('sekolah')->whereNull('deleted_at')->orderBy('nama_sekolah')->get(['id', 'nama_sekolah'])->map(fn ($s) => ['value' => $s->id, 'label' => $s->nama_sekolah]),
        ];
    }
}
