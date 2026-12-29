<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Exports\ScoreRecapExport;
use App\Models\Course;
use App\Models\Score;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Score recap of one course (meetings × enrolled students), shared by the mentor and admin
 * SPA endpoints. Callers check access to the course first.
 */
trait BuildsScoreRecap
{
    /** Meetings, enrolled students and their scores (same data as the Blade recap). */
    protected function recapData(Course $course): array
    {
        $meetings = $course->meetings()->orderBy('pertemuan')->get();
        $enrollments = $course->enrollments()->with('user:id,name,email,email_is_placeholder')->get()
            ->filter(fn ($e) => $e->user)->sortBy(fn ($e) => mb_strtolower($e->user->name))->values();
        $scores = Score::whereIn('meeting_id', $meetings->pluck('id'))->get()
            ->groupBy(fn ($s) => $s->peserta_id.'-'.$s->meeting_id);

        return [$meetings, $enrollments, $scores];
    }

    /** Average of the scores that are filled in (null when none is), the same rule as scores.total_score. */
    public static function rataSkor($s, int $desimal = 1): ?float
    {
        $v = array_filter([$s->creativity_score, $s->design_score, $s->program_score], fn ($x) => $x !== null);

        return $v ? round(array_sum($v) / count($v), $desimal) : null;
    }

    /** JSON payload of the recap page. */
    protected function recapPayload(Course $c, string $excelUrl, string $pdfUrl): array
    {
        [$meetings, $enrollments, $scores] = $this->recapData($c);

        $avg3 = fn ($s) => self::rataSkor($s);

        $siswa = $enrollments->map(function ($e) use ($meetings, $scores, $avg3) {
            $nilai = [];
            $rata = [];
            foreach ($meetings as $m) {
                $s = $scores[$e->user_id.'-'.$m->id][0] ?? null;
                if ($s) {
                    $r = $avg3($s);
                    if ($r !== null) {
                        $rata[] = $r;
                    }
                    $nilai[$m->id] = [
                        'creativity' => $s->creativity_score !== null ? (float) $s->creativity_score : null,
                        'design' => $s->design_score !== null ? (float) $s->design_score : null,
                        'program' => $s->program_score !== null ? (float) $s->program_score : null,
                        'rata' => $r,
                    ];
                }
            }

            return [
                'id' => $e->user_id,
                'nama' => $e->user->name,
                'email' => $e->user->email_is_placeholder ? null : $e->user->email,
                'nilai' => (object) $nilai,
                'dinilai' => count($rata),
                'rataRata' => $rata ? round(array_sum($rata) / count($rata), 1) : null,
            ];
        })->values();

        $pertemuan = $meetings->map(function ($m) use ($siswa) {
            $vals = $siswa->map(fn ($s) => $s['nilai']->{$m->id}['rata'] ?? null)->filter(fn ($v) => $v !== null);

            return [
                'id' => $m->id,
                'pertemuan' => $m->pertemuan,
                'judul' => $m->judul,
                'tanggal' => $m->tanggal_pelaksanaan ? Carbon::parse($m->tanggal_pelaksanaan)->locale('id')->translatedFormat('d M Y') : null,
                'dinilai' => $vals->count(),
                'rataKelas' => $vals->count() ? round($vals->avg(), 1) : null,
            ];
        })->values();

        $semua = $siswa->pluck('rataRata')->filter(fn ($v) => $v !== null);

        return [
            'kursus' => ['id' => $c->id, 'judul' => $c->nama_kelas, 'status' => $c->status],
            'pertemuan' => $pertemuan,
            'siswa' => $siswa,
            'ringkasan' => [
                'totalSiswa' => $siswa->count(),
                'totalPertemuan' => $pertemuan->count(),
                'pertemuanDinilai' => $pertemuan->where('dinilai', '>', 0)->count(),
                'rataKelas' => $semua->count() ? round($semua->avg(), 1) : null,
                'nilaiTertinggi' => $semua->count() ? $semua->max() : null,
                'nilaiTerendah' => $semua->count() ? $semua->min() : null,
            ],
            'exportExcelUrl' => $excelUrl,
            'exportPdfUrl' => $pdfUrl,
        ];
    }

    protected function recapExcel(Course $c)
    {
        return Excel::download(new ScoreRecapExport($c), 'rekap-nilai-'.Str::slug($c->nama_kelas ?: 'kursus').'.xlsx');
    }

    protected function recapPdf(Course $c)
    {
        [$meetings, $enrollments, $scores] = $this->recapData($c);

        return Pdf::loadView('mentor.scores.recap-pdf', [
            'course' => $c, 'meetings' => $meetings, 'enrollments' => $enrollments, 'scores' => $scores,
        ])->setPaper('a4', 'landscape')
            ->download('rekap-nilai-'.Str::slug($c->nama_kelas ?: 'kursus').'.pdf');
    }
}
