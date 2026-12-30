<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\Course;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/** Issue, revoke, re-issue and render certificates. The PDF is made on request, so it always matches the record. */
class SertifikatService
{
    /** What a template text may contain => what it means (shown in the template editor). */
    public const PLACEHOLDER = [
        '{{nama_siswa}}' => 'Nama penerima', '{{kode_sertifikat}}' => 'Kode sertifikat', '{{kursus}}' => 'Kursus / judul',
        '{{tanggal}}' => 'Tanggal terbit', '{{periode}}' => 'Periode kursus', '{{sekolah}}' => 'Sekolah siswa',
        '{{penandatangan}}' => 'Penandatangan', '{{jabatan}}' => 'Jabatan penandatangan',
        '{{level}}' => 'Level / gelar', '{{predikat}}' => 'Predikat', '{{tahun_ajaran}}' => 'Tahun ajaran',
    ];

    /** Extra printed texts, kept together in certificates.isian */
    public const ISIAN = ['level', 'predikat', 'tahun_ajaran', 'sekolah'];

    /**
     * line-height for dompdf, which multiplies it by the height of the font. With these values a line is
     * 1.2 em and the letters stand 0.96 em below the top, as in the browser. Montserrat keeps the
     * older 1.2: templates were laid out with it. PratinjauSertifikat.jsx draws the same positions.
     */
    private const TINGGI_BARIS = ['Montserrat' => 1.2, 'Poppins' => 0.7273, 'Parisienne' => 0.8004];

    /** Letters a template may use => files in storage/fonts: regular, bold, italic, bold italic (also listed in installed-fonts.json) */
    public const HURUF = [
        'Montserrat' => ['Montserrat-Regular', 'Montserrat-Bold', 'Montserrat-Italic', 'Montserrat-BoldItalic'],
        'Poppins' => ['Poppins-Regular', 'Poppins-Bold', 'Poppins-Italic', 'Poppins-BoldItalic'],
        'Parisienne' => ['Parisienne-Regular', 'Parisienne-Regular', 'Parisienne-Regular', 'Parisienne-Regular'],
    ];

    /**
     * One certificate per student for a course or an activity. A student who already holds a valid
     * one is skipped, never given a second.
     *
     * @param  array  $d  course_id|activities_id, user_ids, tanggal_terbit, penandatangan, jabatan_penandatangan, judul?,
     *                    template_id?, level?, tahun_ajaran?, predikat?, sekolah?,
     *                    khusus? [user_id => [nama?, kode?, predikat?, sekolah?]]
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
                $k = $d['khusus'][$u->id] ?? [];
                $dibuat[] = $this->buat(['nama_penerima' => trim($k['nama'] ?? '') ?: $u->name] + array_filter(Arr::only($k, self::ISIAN)) + $d, $u->id, $judul, trim($k['kode'] ?? '') ?: $nomor(), $adminId);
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

            return $this->buat($d + $ref + ($lama->isian ?? []) + ['nama_penerima' => $lama->nama_penerima ?: $lama->user?->name, 'template_id' => $lama->template_id, 'replaces_id' => $lama->id],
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
            'template_id' => $d['template_id'] ?? null,
            'isian' => self::isian($d),
            'sumber' => 'sistem',
            'issued_by' => $adminId,
            'replaces_id' => $d['replaces_id'] ?? null,
        ])->save();

        return $c;
    }

    /** The filled extra texts of the input, null when there are none. */
    public static function isian(array $d): ?array
    {
        return array_filter(array_map(fn ($v) => trim((string) $v), Arr::only($d, self::ISIAN)), fn ($v) => $v !== '') ?: null;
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

        if ($c->template_id && $c->template) {
            return $this->pdfTemplate($c, $c->template, $qr);
        }

        return Pdf::loadView('sertifikat.pdf', ['c' => $c, 'qr' => $qr, 'lembaga' => config('lms.nama_lembaga')])
            ->setPaper('a4', 'landscape')->setOption('isHtml5ParserEnabled', true)->output();
    }

    /** Values of the placeholders for one certificate. */
    private function nilai(Certificate $c): array
    {
        $tgl = fn ($v) => $v ? Carbon::parse($v)->locale('id')->translatedFormat('j F Y') : '';
        $k = $c->course;
        $isi = $c->isian ?? [];
        $sekolah = $isi['sekolah'] ?? ($c->user_id ? ($c->user?->sekolah?->nama_sekolah ?? '') : 'Nama Sekolah');

        return [
            '{{nama_siswa}}' => $c->nama_penerima ?: (string) $c->user?->name, '{{kode_sertifikat}}' => (string) $c->kode_sertifikat,
            '{{kursus}}' => $c->judul ?: (string) ($k?->nama_kelas ?? $c->activity?->nama_kegiatan), '{{tanggal}}' => $tgl($c->tanggal_terbit),
            '{{periode}}' => $k ? $tgl($k->waktu_mulai).' - '.$tgl($k->waktu_akhir) : $tgl($c->tanggal_terbit), '{{sekolah}}' => $sekolah,
            '{{penandatangan}}' => (string) $c->penandatangan, '{{jabatan}}' => (string) $c->jabatan_penandatangan,
            '{{level}}' => $isi['level'] ?? '', '{{predikat}}' => $isi['predikat'] ?? '', '{{tahun_ajaran}}' => $isi['tahun_ajaran'] ?? '',
        ];
    }

    private function pdfTemplate(Certificate $c, CertificateTemplate $t, ?string $qr): string
    {
        [$lebar, $tinggi] = $t->orientasi === 'portrait' ? [210, 297] : [297, 210];
        $nilai = $this->nilai($c);
        $latar = $t->gambarLatar();
        abort_if($latar === null, 404, 'Gambar latar template tidak ditemukan di server. Unggah ulang di tab Template.');
        $elemen = array_map(function ($f) use ($nilai, $lebar, $tinggi) {
            $f['teks'] = trim(strtr((string) ($f['teks'] ?? ''), $nilai));
            $f['huruf'] = isset(self::HURUF[$f['huruf'] ?? '']) ? $f['huruf'] : 'Montserrat';
            $f['baris'] = self::TINGGI_BARIS[$f['huruf']];
            $f['miring'] = (bool) ($f['miring'] ?? false);
            [$f['x'], $f['y'], $f['w']] = [$f['x'] * $lebar / 100, $f['y'] * $tinggi / 100, $f['w'] * $lebar / 100];
            if ($f['jenis'] === 'teks' && $f['sebaris']) {
                $f = self::muatkan($f);
            }

            return $f;
        }, $t->fields);

        return Pdf::loadView('sertifikat.template', ['elemen' => $elemen, 'lebar' => $lebar, 'tinggi' => $tinggi, 'qr' => $qr,
            'latar' => 'data:image/jpeg;base64,'.base64_encode($latar), 'cap' => $c->revoked_at ? 'DICABUT' : ($c->exists ? null : 'CONTOH')])
            ->setPaper('a4', $t->orientasi)->setOption('isHtml5ParserEnabled', true)->output();
    }

    /** A long name gets smaller letters instead of running out of its box. */
    private static function muatkan(array $f): array
    {
        $b = imagettfbbox($f['ukuran'], 0, storage_path('fonts/'.self::HURUF[$f['huruf']][($f['tebal'] ? 1 : 0) + ($f['miring'] ? 2 : 0)].'.ttf'), $f['teks']);
        // GD measures at 96 dpi: pixels * 0.75 = points
        $lebar = ($b[2] - $b[0]) * 0.75 + mb_strlen($f['teks']) * $f['spasi'];
        $muat = $f['w'] / 25.4 * 72 * 0.98;
        if ($lebar > $muat) {
            $r = $muat / $lebar;
            $f['y'] += $f['ukuran'] * (1 - $r) * 0.6 * 25.4 / 72; // keep the middle of the line where it was
            $f['ukuran'] = round($f['ukuran'] * $r, 2);
            $f['spasi'] = round($f['spasi'] * $r, 2);
        }

        return $f;
    }

    public static function namaFile(Certificate $c): string
    {
        return Str::slug('sertifikat-'.str_replace('/', '-', (string) $c->kode_sertifikat).'-'.$c->nama_penerima).'.pdf';
    }
}
