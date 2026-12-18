<?php

namespace App\Http\Controllers\Api\Admin\Resources;

use App\Models\Program;
use Illuminate\Database\Eloquent\Model;

class ProgramResource extends Resource
{
    protected string $model = Program::class;

    protected array $search = ['nama_program', 'deskripsi'];

    public bool $softDeletes = true;

    protected array $labels = ['nama_program' => 'Nama program', 'deskripsi' => 'Deskripsi'];

    public function row(Model $p): array
    {
        return [
            'id' => $p->id,
            'nama_program' => $p->nama_program,
            'deskripsi' => $p->deskripsi,
            'kursus' => \App\Models\Course::where('program_id', $p->id)->count(),
            'dibuat' => $this->date($p->created_at),
            'deleted' => (bool) $p->deleted_at,
        ];
    }

    public function rules(?Model $m): array
    {
        return ['nama_program' => ['required', 'string', 'max:255'], 'deskripsi' => ['nullable', 'string', 'max:2000']];
    }
}
