<?php

namespace App\Http\Controllers\Api\Admin\Resources;

use App\Models\Course;
use App\Models\Jenjang;
use App\Models\Kategori;
use App\Models\Kelas;
use App\Models\Program;
use App\Models\Sekolah;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Data Kursus: same fields/rules as CourseController@store/update. */
class KursusResource extends Resource
{
    protected string $model = Course::class;

    protected array $search = ['nama_kelas', 'kode_unik'];

    protected array $with = ['mentor:id,name', 'mentor2:id,name', 'mentor3:id,name', 'kategori:id,nama_kategori',
        'jenjang:id,nama_jenjang', 'kelas:id,nama', 'sekolah:id,nama_sekolah', 'program:id,nama_program'];

    protected string $orderBy = 'waktu_mulai';

    public bool $softDeletes = true;

    protected array $labels = [
        'nama_kelas' => 'Nama kursus', 'mentor_id' => 'Mentor utama', 'mentor_id_2' => 'Mentor 2', 'mentor_id_3' => 'Mentor 3',
        'deskripsi' => 'Deskripsi', 'kategori_id' => 'Kategori', 'jenjang_id' => 'Jenjang', 'kelas_id' => 'Kelas',
        'program_id' => 'Program', 'sekolah_id' => 'Sekolah', 'semester_id' => 'Semester', 'level' => 'Level',
        'status' => 'Status', 'waktu_mulai' => 'Tanggal mulai', 'waktu_akhir' => 'Tanggal selesai',
        'harga' => 'Harga', 'jumlah_peserta' => 'Kuota peserta', 'rpp_drive_link' => 'Link RPP',
    ];

    public function query(Request $request): Builder
    {
        return parent::query($request)->withCount(['enrollments', 'meetings']);
    }

    protected function filter(Builder $q, Request $request): void
    {
        foreach (['status', 'jenjang_id', 'sekolah_id', 'kategori_id', 'program_id', 'semester_id'] as $f) {
            if ($request->filled($f)) {
                $q->where($f, $request->input($f));
            }
        }
        if ($request->filled('mentor_id')) {
            $id = (int) $request->mentor_id;
            $q->where(fn ($w) => $w->where('mentor_id', $id)->orWhere('mentor_id_2', $id)->orWhere('mentor_id_3', $id));
        }
    }

    public function row(Model $c): array
    {
        return [
            'id' => $c->id,
            'nama_kelas' => $c->nama_kelas,
            'kode_unik' => $c->kode_unik,
            'deskripsi' => $c->deskripsi,
            'mentor_id' => $c->mentor_id, 'mentor_id_2' => $c->mentor_id_2, 'mentor_id_3' => $c->mentor_id_3,
            'mentor' => collect([$c->mentor?->name, $c->mentor2?->name, $c->mentor3?->name])->filter()->implode(', '),
            'kategori_id' => $c->kategori_id, 'kategori' => $c->kategori?->nama_kategori,
            'jenjang_id' => $c->jenjang_id, 'jenjang' => $c->jenjang?->nama_jenjang,
            'kelas_id' => $c->kelas_id, 'kelas' => $c->kelas?->nama,
            'program_id' => $c->program_id, 'program' => $c->program?->nama_program,
            'sekolah_id' => $c->sekolah_id, 'sekolah' => $c->sekolah?->nama_sekolah,
            'semester_id' => $c->semester_id,
            'level' => $c->level,
            'status' => $c->status,
            'waktu_mulai' => $this->ymd($c->waktu_mulai),
            'waktu_akhir' => $this->ymd($c->waktu_akhir),
            'periode' => $this->date($c->waktu_mulai).' – '.$this->date($c->waktu_akhir),
            'harga' => $c->harga !== null ? (float) $c->harga : null,
            'jumlah_peserta' => $c->jumlah_peserta,
            'rpp_drive_link' => $c->rpp_drive_link,
            'siswa' => $c->enrollments_count ?? $c->enrollments()->count(),
            'pertemuan' => $c->meetings_count ?? $c->meetings()->count(),
            'deleted' => (bool) $c->deleted_at,
        ];
    }

    public function rules(?Model $m): array
    {
        $mentor = Rule::exists('users', 'id')->where('role_id', 2);

        return [
            'nama_kelas' => ['required', 'string', 'max:255'],
            'mentor_id' => ['required', 'integer', $mentor],
            'mentor_id_2' => ['nullable', 'integer', $mentor],
            'mentor_id_3' => ['nullable', 'integer', $mentor],
            'deskripsi' => ['required', 'string', 'max:255'],
            'kategori_id' => ['required', 'integer', 'exists:kategoris,id'],
            'jenjang_id' => ['required', 'integer', 'exists:jenjang,id'],
            'kelas_id' => ['nullable', 'integer', 'exists:kelas,id'],
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
            'sekolah_id' => ['nullable', 'integer', 'exists:sekolah,id'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'level' => ['required', Rule::in(['Beginner', 'Intermediate', 'Advanced'])],
            'status' => ['required', Rule::in(['Aktif', 'Nonaktif'])],
            'waktu_mulai' => ['required', 'date'],
            'waktu_akhir' => ['required', 'date', 'after:waktu_mulai'],
            'harga' => ['nullable', 'numeric', 'min:0'],
            'jumlah_peserta' => ['required', 'integer', 'min:0'],
            'rpp_drive_link' => ['nullable', 'url', 'max:500'],
        ];
    }

    public function save(Model $c, array $data, Request $request): void
    {
        if (! $c->exists) {
            $c->kode_unik = Course::generateKodeKelas();
        }
        $c->forceFill($data)->save();
    }

    public function meta(): array
    {
        return [
            'mentor' => self::options(User::where('role_id', 2)->orderBy('name')->get(['id', 'name']), 'name'),
            'kategori' => self::options(Kategori::orderBy('nama_kategori')->get(['id', 'nama_kategori']), 'nama_kategori'),
            'jenjang' => self::options(Jenjang::orderBy('id')->get(['id', 'nama_jenjang']), 'nama_jenjang'),
            'kelas' => Kelas::orderBy('id')->get(['id', 'nama', 'id_jenjang'])->map(fn ($k) => ['value' => $k->id, 'label' => $k->nama, 'jenjang_id' => $k->id_jenjang]),
            'program' => self::options(Program::orderBy('nama_program')->get(['id', 'nama_program']), 'nama_program'),
            'sekolah' => self::options(Sekolah::orderBy('nama_sekolah')->get(['id', 'nama_sekolah']), 'nama_sekolah'),
            'semester' => Semester::orderByDesc('id')->get()->map(fn ($s) => ['value' => $s->id, 'label' => trim($s->name.' '.$s->year).($s->is_active ? ' (aktif)' : '')]),
        ];
    }

    public function summary(Request $request): ?array
    {
        return ['Aktif' => Course::where('status', 'Aktif')->count(), 'Nonaktif' => Course::where('status', 'Nonaktif')->count()];
    }
}
