<?php

use App\Models\CertificateTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Uploaded template pictures move into the database: files in storage/ are lost when a host without
 * a volume redeploys. Also adds the coding class template with its built-in background (no signature
 * or stamp, because this repository is public). Additive, and safe to run again after a stop halfway.
 */
return new class extends Migration
{
    private const NAMA = ['Sertifikat Kelas Koding', 'Sertifikat Kelas Koding (contoh dari PDF)'];

    public function up(): void
    {
        if (! Schema::hasTable('certificate_template_images')) {
            Schema::create('certificate_template_images', function (Blueprint $table) {
                $table->unsignedBigInteger('template_id')->primary();
                $table->longText('isi'); // JPEG, base64
            });
        }
        foreach (DB::table('certificate_templates')->get(['id', 'background_path']) as $t) {
            if (! str_starts_with($t->background_path, CertificateTemplate::BAWAAN) && Storage::disk('local')->exists($t->background_path)) {
                DB::table('certificate_template_images')->insertOrIgnore(['template_id' => $t->id, 'isi' => base64_encode(Storage::disk('local')->get($t->background_path))]);
            }
        }

        $koding = DB::table('certificate_templates')->whereIn('nama', self::NAMA)->get(['id', 'background_path']);
        foreach ($koding as $t) {
            // The picture was lost in an earlier deploy: use the built-in one
            if (! str_starts_with($t->background_path, CertificateTemplate::BAWAAN) && ! DB::table('certificate_template_images')->where('template_id', $t->id)->exists()) {
                DB::table('certificate_templates')->where('id', $t->id)->update(['background_path' => CertificateTemplate::BAWAAN.'koding.jpg']);
            }
        }
        if ($koding->isNotEmpty()) {
            return;
        }
        $f = fn (string $id, string $isi, float $x, float $y, float $w, float $ukuran, string $warna, array $o = []) => $o + [
            'id' => $id, 'jenis' => 'teks', 'teks' => $isi, 'x' => $x, 'y' => $y, 'w' => $w, 'ukuran' => $ukuran, 'warna' => $warna,
            'rata' => 'center', 'tebal' => true, 'miring' => false, 'huruf' => 'Montserrat', 'spasi' => 0, 'sebaris' => true,
        ];
        DB::table('certificate_templates')->insert([
            'nama' => self::NAMA[0], 'background_path' => CertificateTemplate::BAWAAN.'koding.jpg', 'orientasi' => 'landscape',
            'fields' => json_encode([
                $f('nama', '{{nama_siswa}}', 14, 38.3, 72, 42, '#23578d', ['spasi' => 1]),
                $f('kursus', '{{kursus}}', 15, 59, 70, 20, '#2a4780', ['sebaris' => false]),
                $f('periode', '{{periode}}', 20, 69.9, 60, 13, '#2a518e'),
                $f('kode', '{{kode_sertifikat}}', 13.5, 93.2, 24.5, 8, '#343535', ['tebal' => false]),
                $f('qr', '', 22, 81.5, 7.5, 10, '#000000', ['jenis' => 'qr', 'tebal' => false]),
            ]),
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Pictures uploaded after this migration exist only in the table: write them back to files first
        foreach (DB::table('certificate_template_images')->get() as $g) {
            $path = DB::table('certificate_templates')->where('id', $g->template_id)->value('background_path');
            if ($path && ! str_starts_with($path, CertificateTemplate::BAWAAN)) {
                Storage::disk('local')->put($path, base64_decode($g->isi));
            }
        }
        Schema::drop('certificate_template_images');
    }
};
