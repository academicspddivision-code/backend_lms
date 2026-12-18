<?php

namespace App\Http\Controllers\Api\Admin\Resources;

use App\Models\Semester;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SemesterResource extends Resource
{
    protected string $model = Semester::class;

    protected array $search = ['name', 'year'];

    protected array $labels = ['name' => 'Nama semester', 'year' => 'Tahun ajaran', 'start_date' => 'Tanggal mulai', 'end_date' => 'Tanggal selesai'];

    public function row(Model $s): array
    {
        return [
            'id' => $s->id,
            'name' => $s->name,
            'year' => $s->year,
            'start_date' => $this->ymd($s->start_date),
            'end_date' => $this->ymd($s->end_date),
            'periode' => $s->start_date ? $this->date($s->start_date).' – '.$this->date($s->end_date) : null,
            'is_active' => (bool) $s->is_active,
            'peserta' => DB::table('student_semesters')->where('semester_id', $s->id)->count(),
        ];
    }

    public function rules(?Model $m): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'year' => ['required', 'string', 'max:20'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function save(Model $s, array $data, Request $request): void
    {
        $active = ! empty($data['is_active']);
        $s->forceFill([
            'name' => $data['name'], 'year' => $data['year'],
            'start_date' => $data['start_date'] ?? null, 'end_date' => $data['end_date'] ?? null,
            'is_active' => $active ? 1 : 0,
        ])->save();
        // Only one active semester (SemesterController@update).
        if ($active) {
            Semester::where('is_active', 1)->where('id', '!=', $s->id)->update(['is_active' => 0]);
        }
    }

    public function deleteBlocker(Model $s): ?string
    {
        $used = DB::table('student_semesters')->where('semester_id', $s->id)->count()
            + DB::table('courses')->where('semester_id', $s->id)->count()
            + DB::table('eraport_batches')->where('semester_id', $s->id)->count();

        return $used ? 'Semester ini sudah dipakai (peserta, kursus, atau e-raport) sehingga tidak bisa dihapus.' : null;
    }
}
