<?php

namespace App\Http\Controllers\Api\Admin\Resources;

use App\Models\Jenjang;
use App\Models\Kelas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class KelasResource extends Resource
{
    protected string $model = Kelas::class;

    protected array $search = ['nama'];

    protected array $with = ['jenjang:id,nama_jenjang'];

    protected string $orderBy = 'id';

    protected string $orderDir = 'asc';

    public bool $softDeletes = true;

    protected array $labels = ['nama' => 'Nama kelas', 'id_jenjang' => 'Jenjang'];

    protected function filter(Builder $q, Request $request): void
    {
        if ($request->filled('id_jenjang')) {
            $q->where('id_jenjang', (int) $request->id_jenjang);
        }
    }

    public function row(Model $k): array
    {
        return [
            'id' => $k->id,
            'nama' => $k->nama,
            'id_jenjang' => $k->id_jenjang,
            'jenjang' => $k->jenjang?->nama_jenjang,
            'siswa' => \App\Models\User::where('kelas_id', $k->id)->count(),
            'deleted' => (bool) $k->deleted_at,
        ];
    }

    public function rules(?Model $m): array
    {
        return ['nama' => ['required', 'string', 'max:100'], 'id_jenjang' => ['required', 'integer', 'exists:jenjang,id']];
    }

    public function meta(): array
    {
        return ['jenjang' => self::options(Jenjang::orderBy('id')->get(['id', 'nama_jenjang']), 'nama_jenjang')];
    }
}
