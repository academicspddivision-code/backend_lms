<?php

namespace App\Http\Controllers\Api\Admin\Resources;

use App\Models\Attendance;
use App\Models\Course;
use App\Models\Sekolah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Data Absensi: read-only with the filters of AttendanceController@adminIndex (+ CSV export). */
class AbsensiResource extends Resource
{
    protected string $model = Attendance::class;

    protected array $with = ['user:id,name,role_id,sekolah_id', 'user.sekolah:id,nama_sekolah', 'course:id,nama_kelas',
        'activity:id,nama_kegiatan', 'meeting:id,pertemuan,judul'];

    public bool $creatable = false;

    public bool $editable = false;

    public bool $deletable = false;

    protected int $perPage = 25;

    public const STATUSES = ['Hadir', 'Tidak Hadir', 'Izin', 'Sakit'];

    /** Same filters for the list, the summary and the CSV export. */
    public function filtered(Request $request): Builder
    {
        $q = Attendance::query();
        $this->filter($q, $request);
        $term = trim((string) $request->query('q', ''));
        if ($term !== '') {
            $this->applySearch($q, $term);
        }

        return $q;
    }

    protected function filter(Builder $q, Request $request): void
    {
        if ($request->filled('dari')) {
            $q->whereDate('tanggal', '>=', $request->dari);
        }
        if ($request->filled('sampai')) {
            $q->whereDate('tanggal', '<=', $request->sampai);
        }
        if ($request->filled('status')) {
            $q->where('status', $request->status);
        }
        if ($request->filled('jenis')) {
            $request->jenis === 'kegiatan' ? $q->whereNotNull('activity_id') : $q->whereNotNull('course_id')->whereNull('activity_id');
        }
        if ($request->filled('peran')) {
            $q->whereHas('user', fn ($u) => $u->where('role_id', $request->peran === 'mentor' ? 2 : 3));
        }
        if ($request->filled('course_id')) {
            $q->where('course_id', (int) $request->course_id);
        }
        if ($request->filled('sekolah_id')) {
            $q->whereHas('user', fn ($u) => $u->where('sekolah_id', (int) $request->sekolah_id));
        }
    }

    protected function applySearch(Builder $q, string $term): void
    {
        $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%"));
    }

    protected function order(Builder $q, Request $request): Builder
    {
        return $q->orderByDesc('attendances.tanggal')->orderByDesc('attendances.id');
    }

    public function row(Model $a): array
    {
        $file = $a->file_attache;

        return [
            'id' => $a->id,
            'nama' => $a->user?->name,
            'peran' => (int) $a->user?->role_id === 2 ? 'Mentor' : 'Peserta',
            'sekolah' => $a->user?->sekolah?->nama_sekolah,
            'untuk' => $a->course?->nama_kelas ?? $a->activity?->nama_kegiatan,
            'jenis' => $a->activity_id ? 'Kegiatan' : 'Kursus',
            'pertemuan' => $a->meeting ? 'P'.$a->meeting->pertemuan.($a->meeting->judul ? ' · '.$a->meeting->judul : '') : null,
            'tanggal' => $this->date($a->tanggal),
            'waktu' => $a->waktu_absen ? $this->date($a->waktu_absen, 'H:i') : null,
            'status' => $a->status,
            'foto_url' => $file ? (preg_match('#^https?://#i', $file) ? $file : Storage::disk('public')->url($file)) : null,
        ];
    }

    public function meta(): array
    {
        return [
            'status' => collect(self::STATUSES)->map(fn ($s) => ['value' => $s, 'label' => $s]),
            'kursus' => self::options(Course::orderBy('nama_kelas')->get(['id', 'nama_kelas']), 'nama_kelas'),
            'sekolah' => self::options(Sekolah::orderBy('nama_sekolah')->get(['id', 'nama_sekolah']), 'nama_sekolah'),
        ];
    }

    public function summary(Request $request): ?array
    {
        return $this->filtered($request)->selectRaw('status, COUNT(*) n')->groupBy('status')->pluck('n', 'status')->all();
    }
}
