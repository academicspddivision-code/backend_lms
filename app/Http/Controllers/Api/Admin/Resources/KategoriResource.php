<?php

namespace App\Http\Controllers\Api\Admin\Resources;

use App\Models\Kategori;
use Illuminate\Database\Eloquent\Model;

class KategoriResource extends Resource
{
    protected string $model = Kategori::class;

    protected array $search = ['nama_kategori', 'description'];

    public bool $softDeletes = true;

    protected array $labels = ['nama_kategori' => 'Nama kategori', 'description' => 'Deskripsi'];

    public function row(Model $k): array
    {
        return [
            'id' => $k->id,
            'nama_kategori' => $k->nama_kategori,
            'description' => $k->description,
            'kursus' => \App\Models\Course::where('kategori_id', $k->id)->count(),
            'deleted' => (bool) $k->deleted_at,
        ];
    }

    public function rules(?Model $m): array
    {
        return ['nama_kategori' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:2000']];
    }
}
