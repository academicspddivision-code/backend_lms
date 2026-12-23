<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Admin\EraportBatchController;
use App\Http\Controllers\Controller;
use App\Models\EraportBatch;
use App\Models\EraportEntry;
use App\Services\KelayakanService;
use App\Support\CsvExport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Admin: type in / correct one student's rapor inside a batch, preview it, and export a batch to CSV. */
class RaporEntryController extends Controller
{
    private const SKOR = ['avg_project_score', 'logic_score', 'creativity_score'];

    private const ABSEN = ['hadir_count', 'sakit_count', 'izin_count', 'alpha_count'];

    private function entry(int $batch, int $entry): EraportEntry
    {
        return EraportEntry::with(['batch', 'student:id,name'])->where('batch_id', $batch)->findOrFail($entry);
    }

    private function terkunci(EraportEntry $e): ?JsonResponse
    {
        return $e->batch->status === EraportBatch::STATUS_PUBLISHED || $e->isLocked()
            ? response()->json(['message' => 'Rapor sudah terbit. Buka kembali batch dulu jika ingin merevisi.'], 423) : null;
    }

    private function json(EraportEntry $e): array
    {
        $num = fn ($v) => $v === null ? null : (float) $v;
        $tercatat = $e->hadir_count + $e->sakit_count + $e->izin_count + $e->alpha_count;

        return [
            'id' => $e->id, 'userId' => $e->user_id, 'nama' => $e->student?->name,
            'platform' => $e->platform, 'category' => $e->category,
            'avg_project_score' => $num($e->avg_project_score),
            'logic_score' => $num($e->logic_score), 'logic_predicate' => $e->logic_predicate,
            'creativity_score' => $num($e->creativity_score), 'creativity_predicate' => $e->creativity_predicate,
            'mentor_note' => $e->mentor_note,
            'hadir_count' => (int) $e->hadir_count, 'sakit_count' => (int) $e->sakit_count,
            'izin_count' => (int) $e->izin_count, 'alpha_count' => (int) $e->alpha_count,
            'manual' => (bool) $e->manual_at, 'terkunci' => $e->isLocked(),
            'kelayakan' => KelayakanService::nilai((int) $e->hadir_count, $tercatat, $e->manual_at ? $tercatat : $e->batch->course()->withTrashed()->first()?->meetings()->count() ?? 0, $num($e->avg_project_score)),
        ];
    }

    /** GET /admin/eraport/batch/{id}/entry/{entry} */
    public function show(int $id, int $entry): JsonResponse
    {
        return response()->json($this->json($this->entry($id, $entry)));
    }

    /** PUT /admin/eraport/batch/{id}/entry/{entry}: component scores, attendance counts and final note */
    public function update(Request $request, int $id, int $entry): JsonResponse
    {
        $e = $this->entry($id, $entry);
        if ($r = $this->terkunci($e)) {
            return $r;
        }
        $rules = ['platform' => 'nullable|string|max:80', 'category' => 'nullable|string|max:120', 'mentor_note' => 'nullable|string|max:5000',
            'logic_predicate' => 'nullable|string|max:30', 'creativity_predicate' => 'nullable|string|max:30'];
        $rules += array_fill_keys(self::SKOR, 'nullable|numeric|min:0|max:100') + array_fill_keys(self::ABSEN, 'required|integer|min:0|max:1000');
        $data = $request->validate(array_map(fn ($r) => 'sometimes|'.$r, $rules), [
            'numeric' => 'Isi dengan angka.', 'integer' => 'Isi dengan angka bulat.', 'required' => 'Wajib diisi.',
            'min' => 'Minimal :min.', 'max' => 'Maksimal :max.',
        ]);
        // An empty predicate follows the score
        foreach (['logic', 'creativity'] as $k) {
            if (array_key_exists("{$k}_score", $data) && empty($data["{$k}_predicate"])) {
                $data["{$k}_predicate"] = EraportEntry::predikat($data["{$k}_score"]);
            }
        }
        $e->update($data); // the model marks it manual when scores or attendance change

        return response()->json(['ok' => true, 'message' => "Rapor {$e->student?->name} disimpan.", 'entri' => $this->json($e->refresh())]);
    }

    /** POST /admin/eraport/batch/{id}/entry/{entry}/otomatis: back to the automatic recap; the note stays */
    public function otomatis(int $id, int $entry): JsonResponse
    {
        $e = $this->entry($id, $entry);
        if ($r = $this->terkunci($e)) {
            return $r;
        }
        app(EraportBatchController::class)->resetEntry($e->batch, $e);

        return response()->json(['ok' => true, 'message' => 'Nilai dan absensi kembali mengikuti rekap otomatis.', 'entri' => $this->json($this->entry($id, $entry))]);
    }

    /** GET /admin/eraport/batch/{id}/entry/{entry}/preview: the rapor PDF shown inline, nothing is stored */
    public function preview(int $id, int $entry)
    {
        $e = $this->entry($id, $entry);
        $pdf = app(EraportBatchController::class)->previewPdf($e->batch, $e);
        if (! $pdf) {
            return response()->json(['message' => 'Pratinjau PDF gagal dibuat.'], 422);
        }

        return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="'.Str::slug('rapor-'.$e->student?->name).'.pdf"']);
    }

    /** GET /admin/eraport/batch/{id}/export: CSV of every entry of the batch */
    public function export(int $id)
    {
        $b = EraportBatch::with('course')->findOrFail($id);
        $rows = EraportEntry::with(['student:id,name,sekolah_id', 'student.sekolah:id,nama_sekolah', 'mentor:id,name'])->where('batch_id', $id)->orderBy('id')->get();
        $nomor = $b->raports()->pluck('report_number', 'user_id');

        return CsvExport::download('rapor-'.Str::slug(($b->course?->nama_kelas ?? $id).'-'.$b->semester_label).'.csv', [
            'No Rapor', 'ID Peserta', 'Nama', 'Sekolah', 'Kursus', 'Semester', 'Mentor', 'Nilai Project', 'Nilai Logika', 'Predikat Logika',
            'Nilai Kreativitas', 'Predikat Kreativitas', 'Hadir', 'Sakit', 'Izin', 'Alfa', 'Catatan Akhir', 'Sumber Nilai', 'Status',
        ], $rows->map(fn ($e) => [
            $nomor[$e->user_id] ?? null, $e->user_id, $e->student?->name, $e->student?->sekolah?->nama_sekolah, $b->course?->nama_kelas, $b->semester_label,
            $e->mentor?->name, $e->avg_project_score, $e->logic_score, $e->logic_predicate, $e->creativity_score, $e->creativity_predicate,
            $e->hadir_count, $e->sakit_count, $e->izin_count, $e->alpha_count, $e->mentor_note, $e->manual_at ? 'Manual' : 'Otomatis', $b->status,
        ]));
    }
}
