<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\EnrollmentRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Enrolling students, used by the admin, by the school PIC and when a request is approved. */
class PesertaKursusService
{
    /** @return array{terisi:int, kuota:?int, sisa:?int}  kuota null = no limit (courses.jumlah_peserta = 0) */
    public static function kapasitas(Course $c): array
    {
        $terisi = Enrollment::where('course_id', $c->id)->where('status', 'aktif')->count();
        $kuota = (int) $c->jumlah_peserta ?: null;

        return ['terisi' => $terisi, 'kuota' => $kuota, 'sisa' => $kuota === null ? null : max(0, $kuota - $terisi)];
    }

    /** Stops with 409 when $n more active students do not fit. Call with the course row locked. */
    public static function pastikanMuat(Course $c, int $n): void
    {
        $k = self::kapasitas($c);
        abort_if($n > 0 && $k['sisa'] !== null && $n > $k['sisa'], 409,
            "Kapasitas tidak cukup: terisi {$k['terisi']} / {$k['kuota']} peserta, akan ditambah {$n}. Naikkan kuota di Data Kursus atau kurangi pilihan.");
    }

    /**
     * Enrolls students; the ones already enrolled are skipped.
     *
     * @return array{ditambah:int, dilewati:int}
     */
    public function tambah(int $courseId, array $userIds, int $pelaku): array
    {
        return DB::transaction(function () use ($courseId, $userIds, $pelaku) {
            // Two people adding at once wait for each other, so neither doubles nor overfills
            $c = Course::lockForUpdate()->findOrFail($courseId);
            $ada = Enrollment::where('course_id', $c->id)->whereIn('user_id', $userIds)->pluck('user_id');
            $baru = User::where('role_id', 3)->whereIn('id', $userIds)->whereNotIn('id', $ada)->get();
            self::pastikanMuat($c, $baru->count());
            foreach ($baru as $u) {
                Enrollment::create([
                    'course_id' => $c->id, 'user_id' => $u->id, 'mentor_id' => $c->mentor_id,
                    'tanggal_daftar' => now(), 'tanggal_mulai' => now(), 'status' => 'aktif',
                    'jenjang_id' => $u->jenjang_id, 'sekolah_id' => $u->sekolah_id, 'kelas_id' => $u->kelas_id,
                ]);
            }
            // Enrolled now, so an open request is settled
            EnrollmentRequest::pending()->where('course_id', $c->id)->whereIn('user_id', $userIds)
                ->update(['status' => 'APPROVED', 'reviewed_by' => $pelaku, 'reviewed_at' => now()]);

            return ['ditambah' => $baru->count(), 'dilewati' => count(array_unique($userIds)) - $baru->count()];
        }, 3);
    }
}
