<?php

use App\Models\CertificateTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Extra texts printed on a certificate (level, predikat, school year, school) and the
 * extracurricular template. Additive. The built-in background has no signature or stamp, because
 * this repository is public: the admin uploads the signed picture in the tab Template.
 */
return new class extends Migration
{
    private const NAMA = 'Sertifikat Ekstrakurikuler';

    private const BERTANDA_TANGAN = 'sertifikat-template/ekskul-ttd.jpg';

    public function up(): void
    {
        if (! Schema::hasColumn('certificates', 'isian')) {
            Schema::table('certificates', fn (Blueprint $t) => $t->json('isian')->nullable());
        }
        if (DB::table('certificate_templates')->where('nama', self::NAMA)->exists()) {
            return;
        }
        $teks = fn (string $id, string $isi, float $y, float $ukuran, array $o = []) => $o + [
            'id' => $id, 'jenis' => 'teks', 'teks' => $isi, 'x' => 12, 'y' => $y, 'w' => 76, 'ukuran' => $ukuran, 'warna' => '#081427',
            'rata' => 'center', 'tebal' => false, 'miring' => false, 'huruf' => 'Poppins', 'spasi' => 0, 'sebaris' => true,
        ];
        DB::table('certificate_templates')->insert([
            'nama' => self::NAMA,
            'background_path' => Storage::disk('local')->exists(self::BERTANDA_TANGAN) ? self::BERTANDA_TANGAN : CertificateTemplate::BAWAAN.'ekskul.jpg',
            'orientasi' => 'portrait',
            'fields' => json_encode([
                $teks('kode', '{{kode_sertifikat}}', 25.92, 12),
                $teks('level', '{{level}}', 29.31, 24, ['warna' => '#FC6738']),
                $teks('kepada', 'PROUDLY PRESENTED TO', 32.69, 12),
                $teks('nama', '{{nama_siswa}}', 36.08, 30, ['huruf' => 'Parisienne', 'warna' => '#000000']),
                $teks('sekolah', '{{sekolah}}', 42.04, 14),
                $teks('isi', "this competency certificate is a proof of completion for\nCodingMu Course Extracurricular, Academic Year {{tahun_ajaran}}\nwith the final result", 45.7, 14, ['miring' => true, 'warna' => '#000000', 'sebaris' => false]),
                $teks('predikat', '{{predikat}}', 56.65, 22, ['tebal' => true, 'warna' => '#FC6738', 'x' => 25, 'w' => 52]),
                $teks('penandatangan', '{{penandatangan}}', 75, 12, ['warna' => '#000000']),
                $teks('jabatan', '{{jabatan}}', 76.7, 12, ['tebal' => true, 'warna' => '#825800']),
                $teks('qr', '', 80.5, 10, ['jenis' => 'qr', 'x' => 45, 'w' => 10]),
            ]),
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Deleted only while no certificate uses it
        DB::table('certificate_templates')->where('nama', self::NAMA)
            ->whereNotIn('id', fn ($q) => $q->select('template_id')->from('certificates')->whereNotNull('template_id'))->delete();
        Schema::table('certificates', fn (Blueprint $t) => $t->dropColumn('isian'));
    }
};
