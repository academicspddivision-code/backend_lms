<?php

namespace App\Http\Controllers\Api\Student;

use App\Models\Assignment;

/** What a student may see of a task or quiz. The answer key is only included after submitting. */
trait PresentsAssignments
{
    /** Needs meeting and submissions (own ones only) to be loaded. */
    protected function presentAssignment(Assignment $a): array
    {
        $s = $a->submissions->first();
        $quiz = collect($a->soal ?? []);

        return [
            'id' => $a->id,
            'meeting_id' => $a->meeting_id,
            'meeting_number' => $a->meeting?->pertemuan,
            'title' => $a->judul,
            'description' => $a->deskripsi,
            'type' => $a->tipe,
            'deadline' => $a->deadline?->toIso8601String(),
            'overdue' => ! $s && (bool) $a->deadline?->isPast(),
            'file_url' => $this->storageUrl($a->file_attachment),
            'status' => ! $s ? 'belum' : ($s->nilai !== null ? 'dinilai' : 'dikumpulkan'),
            // null = answered with a file, link or text on the tab "Upload Tugas"
            'questions' => $quiz->isEmpty() ? null : $quiz->map(fn ($q) => ['id' => $q['id'], 'text' => $q['teks'], 'options' => $q['opsi']])->values(),
            'submission' => $s ? [
                'id' => $s->id,
                'file_url' => $this->storageUrl($s->file_submission),
                'file_name' => $s->file_submission ? basename($s->file_submission) : null,
                'link' => $s->link_scratch,
                'notes' => $s->catatan,
                'score' => $s->nilai,
                'feedback' => $s->feedback,
                'submitted_at' => $s->created_at?->toIso8601String(),
                'answers' => $quiz->isEmpty() || $s->jawaban === null ? null : $quiz->map(fn ($q) => [
                    'question_id' => $q['id'],
                    'answer' => $s->jawaban[$q['id']] ?? null,
                    'correct' => $q['jawaban'],
                    'explanation' => $q['pembahasan'] ?? null,
                ])->values(),
            ] : null,
        ];
    }
}
