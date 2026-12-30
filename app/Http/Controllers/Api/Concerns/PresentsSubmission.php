<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Models\AssignmentSubmission;
use Illuminate\Support\Facades\Storage;

/** The answer of a student as the mentor sees it: file, link, text and quiz answers. */
trait PresentsSubmission
{
    /** Types a browser shows safely; everything else (also HTML and SVG) is only downloaded. */
    private const PRATINJAU = ['pdf' => 'pdf', 'png' => 'image', 'jpg' => 'image', 'jpeg' => 'image', 'gif' => 'image', 'webp' => 'image'];

    /** $s needs its assignment loaded. */
    protected function presentJawaban(AssignmentSubmission $s): array
    {
        $path = (string) $s->file_submission;
        $luar = (bool) preg_match('#^https?://#i', $path);
        $isi = $s->jawaban ?? [];

        return [
            'submissionId' => $s->id,
            'file' => $path === '' || $luar ? null : [
                'url' => "/mentor/submissions/{$s->id}/file",
                'nama' => basename($path),
                'jenis' => self::PRATINJAU[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? 'lain',
                'ada' => Storage::disk('public')->exists($path),
            ],
            'link' => $s->link_scratch ?: ($luar ? $path : null),
            'catatan' => $s->catatan,
            'kuis' => $s->jawaban === null ? [] : collect($s->assignment?->soal ?? [])->map(fn ($q) => [
                'id' => $q['id'], 'soal' => $q['teks'], 'opsi' => $q['opsi'], 'dipilih' => $isi[$q['id']] ?? null, 'benar' => $q['jawaban'],
            ])->values(),
            'dikumpulkan' => $s->created_at?->toIso8601String(),
            'terlambat' => (bool) ($s->assignment?->deadline && $s->created_at?->gt($s->assignment->deadline)),
        ];
    }

    protected function jawabanFile(AssignmentSubmission $s)
    {
        $path = (string) $s->file_submission;
        $disk = Storage::disk('public');
        abort_unless($path !== '' && $disk->exists($path), 404, 'Berkas jawaban tidak ada di server. Minta murid mengunggah ulang.');
        $lihat = isset(self::PRATINJAU[strtolower(pathinfo($path, PATHINFO_EXTENSION))]);

        return $disk->response($path, basename($path), ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'], $lihat ? 'inline' : 'attachment');
    }
}
