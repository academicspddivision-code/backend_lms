<?php

namespace App\Http\Controllers\Api\Admin\Resources;

use App\Models\Jenjang;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Data Sekolah, with its PIC accounts (role 6). Several PICs per school are allowed. */
class SekolahResource extends Resource
{
    protected string $model = Sekolah::class;

    protected array $search = ['nama_sekolah', 'alamat', 'npsn'];

    protected array $with = ['jenjang:id,nama_jenjang'];

    protected string $orderBy = 'nama_sekolah';

    protected string $orderDir = 'asc';

    public bool $softDeletes = true;

    protected array $labels = ['nama_sekolah' => 'Nama sekolah', 'npsn' => 'NPSN', 'alamat' => 'Alamat', 'jenjang_id' => 'Jenjang', 'pic_ids' => 'PIC'];

    protected function filter(Builder $q, Request $request): void
    {
        if ($request->filled('jenjang_id')) {
            $q->where('jenjang_id', (int) $request->jenjang_id);
        }
    }

    public function row(Model $s): array
    {
        $pics = User::where('role_id', 6)->where('sekolah_id', $s->id)->get(['id', 'name']);

        return [
            'id' => $s->id,
            'nama_sekolah' => $s->nama_sekolah,
            'npsn' => $s->npsn,
            'alamat' => $s->alamat === '-' ? '' : $s->alamat,
            'jenjang_id' => $s->jenjang_id,
            'jenjang' => $s->jenjang?->nama_jenjang,
            'pic_ids' => $pics->pluck('id'),
            'pic' => $pics->pluck('name')->implode(', '),
            'peserta' => User::where('role_id', 3)->where('sekolah_id', $s->id)->count(),
            'kursus' => \App\Models\Course::where('sekolah_id', $s->id)->count(),
            'dokumen' => \App\Models\SchoolDocument::where('sekolah_id', $s->id)->count(),
            'deleted' => (bool) $s->deleted_at,
        ];
    }

    public function rules(?Model $m): array
    {
        return [
            'nama_sekolah' => ['required', 'string', 'max:255'],
            'npsn' => ['nullable', 'regex:/^\d{8}$/', Rule::unique('sekolah', 'npsn')->ignore($m?->id)],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'jenjang_id' => ['required', 'integer', 'exists:jenjang,id'],
            'pic_ids' => ['nullable', 'array'],
            'pic_ids.*' => ['integer', Rule::exists('users', 'id')->where('role_id', 6)],
        ];
    }

    public function save(Model $s, array $data, Request $request): void
    {
        $s->forceFill([
            'nama_sekolah' => $data['nama_sekolah'],
            'npsn' => array_key_exists('npsn', $data) ? $data['npsn'] : $s->npsn,
            'alamat' => trim((string) ($data['alamat'] ?? '')) ?: '-', // column is NOT NULL
            'jenjang_id' => $data['jenjang_id'],
        ])->save();

        if (array_key_exists('pic_ids', $data)) {
            $ids = collect($data['pic_ids'] ?? [])->map(fn ($v) => (int) $v)->unique();
            User::where('role_id', 6)->where('sekolah_id', $s->id)->whereNotIn('id', $ids)->update(['sekolah_id' => null]);
            if ($ids->isNotEmpty()) {
                User::where('role_id', 6)->whereIn('id', $ids)->update(['sekolah_id' => $s->id]);
            }
        }
    }

    public function deleteBlocker(Model $s): ?string
    {
        $users = User::where('sekolah_id', $s->id)->count();

        return $users ? "Sekolah ini masih terhubung dengan {$users} akun (peserta/PIC). Pindahkan atau lepas dulu akun tersebut." : null;
    }

    public function meta(): array
    {
        return [
            'jenjang' => self::options(Jenjang::orderBy('id')->get(['id', 'nama_jenjang']), 'nama_jenjang'),
            'pic' => User::where('role_id', 6)->with('sekolah:id,nama_sekolah')->orderBy('name')->get(['id', 'name', 'sekolah_id'])
                ->map(fn ($u) => ['value' => $u->id, 'label' => $u->name.($u->sekolah ? ' — '.$u->sekolah->nama_sekolah : ' (belum tertaut)'), 'sekolah_id' => $u->sekolah_id]),
        ];
    }
}
