<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Graduation indicator of students in a course: attendance percentage and average score against
 * the minimums in config/lms.php. It is information for the admin only and never blocks
 * publishing a rapor or issuing a certificate.
 */
class KelayakanService
{
    public static function batas(): array
    {
        return ['kehadiran' => (float) config('lms.min_kehadiran', 75), 'nilai' => (float) config('lms.min_nilai', 70)];
    }

    /** @return array{layak:bool, kehadiran:?float, nilai:?float, tercatat:int, pertemuan:int, catatan:string[]} */
    public static function nilai(int $hadir, int $tercatat, int $pertemuan, ?float $rata): array
    {
        $min = self::batas();
        $persen = $tercatat ? round($hadir / $tercatat * 100, 1) : null;
        $fmt = fn ($v) => rtrim(rtrim(number_format($v, 1, ',', '.'), '0'), ',');
        $catatan = [];
        if ($persen === null) {
            $catatan[] = 'Belum ada absensi';
        } elseif ($persen < $min['kehadiran']) {
            $catatan[] = "Kehadiran {$fmt($persen)}% di bawah minimal {$fmt($min['kehadiran'])}%";
        }
        if ($rata === null) {
            $catatan[] = 'Belum ada nilai';
        } elseif ($rata < $min['nilai']) {
            $catatan[] = "Nilai {$fmt($rata)} di bawah minimal {$fmt($min['nilai'])}";
        }
        $layak = $catatan === [];
        if ($persen !== null && $tercatat < $pertemuan) {
            $catatan[] = "Absensi baru tercatat {$tercatat} dari {$pertemuan} pertemuan";
        }

        return ['layak' => $layak, 'kehadiran' => $persen, 'nilai' => $rata === null ? null : round($rata, 1),
            'tercatat' => $tercatat, 'pertemuan' => $pertemuan, 'catatan' => $catatan];
    }

    /** Recorded attendance and scores of the given students (all active students when null), keyed by user id. */
    public function kursus(int $courseId, ?iterable $userIds = null): Collection
    {
        $userIds ??= DB::table('enrollments')->where('course_id', $courseId)->where('status', 'aktif')->pluck('user_id');
        $ids = collect($userIds)->map(fn ($v) => (int) $v)->unique()->values();
        $pertemuan = DB::table('meetings')->where('course_id', $courseId)->count();
        $att = DB::table('attendances')->where('course_id', $courseId)->whereNotNull('meeting_id')->whereNull('deleted_at')->whereIn('user_id', $ids)
            ->groupBy('user_id')->selectRaw("user_id, SUM(CASE WHEN status = 'Hadir' THEN 1 ELSE 0 END) hadir, COUNT(*) n")->get()->keyBy('user_id');
        $skor = DB::table('scores as s')->join('meetings as m', 'm.id', '=', 's.meeting_id')->where('m.course_id', $courseId)
            ->whereNull('s.deleted_at')->whereIn('s.peserta_id', $ids)->groupBy('s.peserta_id')
            ->selectRaw('s.peserta_id uid, AVG(s.total_score) rata')->pluck('rata', 'uid');

        return $ids->mapWithKeys(fn ($id) => [$id => self::nilai(
            (int) ($att[$id]->hadir ?? 0), (int) ($att[$id]->n ?? 0), $pertemuan, isset($skor[$id]) ? (float) $skor[$id] : null
        )]);
    }
}
