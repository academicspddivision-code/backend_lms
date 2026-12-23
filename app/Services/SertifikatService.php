<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/** Issue, revoke, re-issue and render certificates. The PDF is made on request, so it always matches the record. */
class SertifikatService
{
    /**
     * One certificate per student for a course or an activity. A student who already holds a valid
     * one is skipped, never given a second.
     *
     * @param  array  $d  course_id|activities_id, user_ids, tanggal_terbit, penandatangan, jabatan_penandatangan, judul?
     * @return array{dibuat:Certificate[], dilewati:array}
     */
    public function terbitkan(array $d, int $adminId): array
    {
        $judul = trim((string) ($d['judul'] ?? '')) ?: (! empty($d['course_id'])
            ? Course::findOrFail($d['course_id'])->nama_kelas : Activity::findOrFail($d['activities_id'])->nama_kegiatan);

        $this->siapkanPenghitung($d['tanggal_terbit']);

        return DB::transaction(function () use ($d, $adminId, $judul) {
            // Locks the counter first: two admins issuing at once wait for each other here
            $nomor = $this->penomoran(Carbon::parse($d['tanggal_terbit']));
            $users = User::whereIn('id', $d['user_ids'])->orderBy('name')->get(['id', 'name']);
            $punya = $this->untuk($d)->berlaku()->whereIn('user_id', $users->pluck('id'))->pluck('kode_sertifikat', 'user_id');
            $dibuat = $dilewati = [];
            foreach ($users as $u) {
                if (isset($punya[$u->id])) {
                    $dilewati[] = ['nama' => $u->name, 'alasan' => "Sudah punya sertifikat {$punya[$u->id]}"];

                    continue;
                }
                $dibuat[] = $this->buat($d + ['nama_penerima' => $u->name], $u->id, $judul, $nomor(), $adminId);
            }

            return compact('dibuat', 'dilewati');
        }, 3);
    }

    public function cabut(Certificate $c, string $alasan, int $adminId): void
    {
        $c->forceFill(['revoked_at' => now(), 'revoked_by' => $adminId, 'revoke_reason' => $alasan, 'status' => 'Belum Diterbitkan'])->save();
    }

    /** New number and token for the same student; the old certificate is revoked when it still was valid. */
    public function terbitUlang(Certificate $lama, array $d, int $adminId): Certificate
    {
        $this->siapkanPenghitung($d['tanggal_terbit']);

        return DB::transaction(function () use ($lama, $d, $adminId) {
            $nomor = $this->penomoran(Carbon::parse($d['tanggal_terbit']));
            $lama = Certificate::lockForUpdate()->findOrFail($lama->id);
            $ref = $lama->only(['course_id', 'activities_id']);
            $lain = $this->untuk($ref)->berlaku()->where('user_id', $lama->user_id)->where('id', '!=', $lama->id)->value('kode_sertifikat');
            abort_if($lain, 422, "Peserta sudah punya sertifikat lain yang berlaku ({$lain}).");
            if (! $lama->revoked_at) {
                $this->cabut($lama, $d['alasan'] ?? 'Diterbitkan ulang', $adminId);
            }
            $judul = ($d['judul'] ?? null) ?: ($lama->judul ?: ($lama->course?->nama_kelas ?? $lama->activity?->nama_kegiatan ?? 'Sertifikat'));

            return $this->buat($d + $ref + ['nama_penerima' => $lama->nama_penerima ?: $lama->user?->name, 'replaces_id' => $lama->id],
                $lama->user_id, $judul, $nomor(), $adminId);
        }, 3);
    }

    private function untuk(array $ref)
    {
        return ! empty($ref['course_id']) ? Certificate::where('course_id', $ref['course_id'])
            : Certificate::where('activities_id', $ref['activities_id'])->whereNull('course_id');
    }

    private function buat(array $d, int $userId, string $judul, string $kode, int $adminId): Certificate
    {
        $c = new Certificate;
        $c->forceFill([
            'user_id' => $userId,
            'course_id' => $d['course_id'] ?? null,
            'activities_id' => empty($d['course_id']) ? ($d['activities_id'] ?? null) : null,
            'kode_sertifikat' => $kode,
            'file_sertifikat' => '', // rendered on request
            'tanggal_terbit' => $d['tanggal_terbit'],
            'status' => 'Diterbitkan',
            'verify_token' => Str::random(40),
            'nama_penerima' => $d['nama_penerima'],
            'judul' => $judul,
            'penandatangan' => $d['penandatangan'],
            'jabatan_penandatangan' => $d['jabatan_penandatangan'] ?? null,
            'sumber' => 'sistem',
            'issued_by' => $adminId,
            'replaces_id' => $d['replaces_id'] ?? null,
        ])->save();

        return $c;
    }

    /** Creates the year's counter before the transaction: doing it inside lets two first-time issuers deadlock. */
    private function siapkanPenghitung(string $tanggal): void
    {
        DB::table('certificate_counters')->insertOrIgnore(['period' => Carbon::parse($tanggal)->format('Y'), 'last_number' => 0]);
    }

    /** Returns a function giving the next free number, e.g. CERT/2026/00012. Call inside a transaction. */
    private function penomoran(Carbon $tanggal): \Closure
    {
        $period = $tanggal->format('Y');
        $counter = fn () => DB::table('certificate_counters')->where('period', $period);
        $n = (int) $counter()->lockForUpdate()->value('last_number');

        return function () use (&$n, $period, $counter) {
            do { // also steps over the same number typed in by hand
                $kode = sprintf('%s/%s/%05d', config('lms.sertifikat_prefix', 'CERT'), $period, ++$n);
            } while (Certificate::where('kode_sertifikat', $kode)->exists());
            $counter()->update(['last_number' => $n]);

            return $kode;
        };
    }

    public static function verifyUrl(?string $token): ?string
    {
        if (! $token) {
            return null;
        }

        return rtrim(config('lms.verify_url') ?: url('/app/verifikasi-sertifikat'), '?').'?token='.$token;
    }

    public function pdf(Certificate $c): string
    {
        $url = self::verifyUrl($c->verify_token);
        $qr = $url ? 'data:image/svg+xml;base64,'.base64_encode(QrCode::format('svg')->size(240)->margin(1)->errorCorrection('M')->generate($url)) : null;

        return Pdf::loadView('sertifikat.pdf', ['c' => $c, 'qr' => $qr, 'lembaga' => config('lms.nama_lembaga')])
            ->setPaper('a4', 'landscape')->setOption('isHtml5ParserEnabled', true)->output();
    }

    public static function namaFile(Certificate $c): string
    {
        return Str::slug('sertifikat-'.str_replace('/', '-', (string) $c->kode_sertifikat).'-'.$c->nama_penerima).'.pdf';
    }
}
