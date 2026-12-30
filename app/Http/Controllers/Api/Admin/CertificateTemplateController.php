<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Services\SertifikatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Admin: certificate templates. The background often carries a signature, so it is kept in the
 * database and only served to admins.
 */
class CertificateTemplateController extends Controller
{
    private function row(CertificateTemplate $t): array
    {
        return [
            'id' => $t->id, 'nama' => $t->nama, 'orientasi' => $t->orientasi, 'fields' => $t->fields, 'aktif' => $t->is_active,
            'dipakai' => $t->certificates_count ?? $t->certificates()->count(),
            'backgroundUrl' => "/api/v1/admin/sertifikat/template/{$t->id}/background?v=".md5($t->background_path),
        ];
    }

    /** GET /admin/sertifikat/template */
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => CertificateTemplate::withCount('certificates')->orderByDesc('is_active')->orderByDesc('id')->get()->map(fn ($t) => $this->row($t)),
            'placeholder' => SertifikatService::PLACEHOLDER,
            'huruf' => array_keys(SertifikatService::HURUF),
        ]);
    }

    private function data(Request $request, bool $baru): array
    {
        // FormData carries the fields as JSON text
        if (is_string($request->input('fields'))) {
            $request->merge(['fields' => json_decode($request->input('fields'), true)]);
        }

        return $request->validate([
            'nama' => ['required', 'string', 'max:150'], 'aktif' => ['nullable', 'boolean'],
            'background' => [$baru ? 'required' : 'nullable', 'file', 'max:8192', 'mimes:jpg,jpeg,png'],
            'fields' => ['required', 'array', 'min:1', 'max:30'],
            'fields.*.id' => ['required', 'string', 'max:40'],
            'fields.*.jenis' => ['required', 'in:teks,qr'],
            'fields.*.teks' => ['nullable', 'string', 'max:300'],
            'fields.*.x' => ['required', 'numeric', 'between:0,100'], 'fields.*.y' => ['required', 'numeric', 'between:0,100'],
            'fields.*.w' => ['required', 'numeric', 'between:2,100'], 'fields.*.ukuran' => ['required', 'numeric', 'between:6,120'],
            'fields.*.warna' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'], 'fields.*.rata' => ['required', 'in:left,center,right'],
            'fields.*.tebal' => ['required', 'boolean'], 'fields.*.spasi' => ['required', 'numeric', 'between:0,30'], 'fields.*.sebaris' => ['required', 'boolean'],
            'fields.*.huruf' => ['nullable', Rule::in(array_keys(SertifikatService::HURUF))], 'fields.*.miring' => ['nullable', 'boolean'],
        ], [
            'nama.required' => 'Nama template wajib diisi.', 'nama.max' => 'Nama maksimal 150 karakter.', 'background.required' => 'Pilih gambar latar.',
            'background.mimes' => 'Latar harus JPG atau PNG. Ekspor desain dari Canva sebagai PNG/JPG tanpa nama siswa.', 'background.max' => 'Gambar latar maksimal 8 MB.',
            'fields.required' => 'Tambahkan minimal satu teks.', 'fields.max' => 'Maksimal 30 elemen.', 'fields.*.x.between' => 'Posisi harus di dalam halaman.', 'fields.*.y.between' => 'Posisi harus di dalam halaman.',
            'fields.*.ukuran.between' => 'Ukuran huruf 6 sampai 120.', 'fields.*.warna.regex' => 'Warna tidak valid.',
        ]);
    }

    /** Decodes and re-encodes the picture, so only pixels are stored and the PDF stays small. */
    private function olahLatar(UploadedFile $f): array
    {
        $info = @getimagesize($f->getRealPath());
        $gagal = fn ($m) => throw ValidationException::withMessages(['background' => [$m]]);
        if (! $info || $info[0] < 600 || $info[1] < 400) {
            $gagal('Gambar terlalu kecil. Minimal 600 × 400 piksel, disarankan 2000 × 1414.');
        }
        if ($info[0] * $info[1] > 40_000_000) {
            $gagal('Gambar terlalu besar. Maksimal 40 megapiksel.');
        }
        ini_set('memory_limit', '512M');
        $src = @imagecreatefromstring((string) file_get_contents($f->getRealPath()));
        if (! $src) {
            $gagal('Gambar rusak atau tidak bisa dibaca.');
        }
        [$w, $h] = [imagesx($src), imagesy($src)];
        $skala = min(1, 2400 / max($w, $h));
        $out = imagecreatetruecolor((int) ($w * $skala), (int) ($h * $skala));
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255)); // transparent PNG on white
        imagecopyresampled($out, $src, 0, 0, 0, 0, imagesx($out), imagesy($out), $w, $h);
        ob_start();
        imagejpeg($out, null, 90);

        // background_path only tells pictures apart; the bytes go to the database
        return [(string) ob_get_clean(), ['background_path' => 'sertifikat-template/'.Str::random(40).'.jpg', 'orientasi' => $w >= $h ? 'landscape' : 'portrait']];
    }

    private function simpan(CertificateTemplate $t, Request $request, array $d): CertificateTemplate
    {
        $lama = $t->background_path;
        $t->fill(['nama' => $d['nama'], 'fields' => array_values($d['fields']), 'is_active' => $d['aktif'] ?? true]);
        $jpeg = null;
        if ($request->hasFile('background')) {
            [$jpeg, $info] = $this->olahLatar($request->file('background'));
            $t->fill($info);
        }
        DB::transaction(function () use ($t, $jpeg) {
            $t->save();
            if ($jpeg !== null) {
                $t->simpanGambar($jpeg);
            }
        });
        if ($lama && $lama !== $t->background_path) {
            Storage::disk('local')->delete($lama);
        }

        return $t;
    }

    /** POST /admin/sertifikat/template (multipart: nama, background, fields JSON, aktif) */
    public function store(Request $request): JsonResponse
    {
        $t = $this->simpan(new CertificateTemplate(['created_by' => $request->user()->id]), $request, $this->data($request, true));

        return response()->json(['ok' => true, 'message' => 'Template disimpan.', 'row' => $this->row($t)], 201);
    }

    /** POST /admin/sertifikat/template/{id} : POST because PHP reads multipart only there */
    public function update(Request $request, int $id): JsonResponse
    {
        $t = $this->simpan(CertificateTemplate::findOrFail($id), $request, $this->data($request, false));

        return response()->json(['ok' => true, 'message' => 'Template diperbarui.', 'row' => $this->row($t)]);
    }

    /** DELETE /admin/sertifikat/template/{id} */
    public function destroy(int $id): JsonResponse
    {
        $t = CertificateTemplate::findOrFail($id);
        $n = Certificate::where('template_id', $id)->count();
        abort_if($n > 0, 409, "Template ini dipakai {$n} sertifikat. Nonaktifkan saja agar tidak muncul di pilihan.");
        $t->delete();
        Storage::disk('local')->delete($t->background_path);

        return response()->json(['ok' => true, 'message' => 'Template dihapus.']);
    }

    /** GET /admin/sertifikat/template/{id}/background */
    public function background(int $id)
    {
        $t = CertificateTemplate::findOrFail($id);
        $gambar = $t->gambarLatar();
        abort_if($gambar === null, 404, 'Gambar latar tidak ditemukan di server.');

        return response($gambar, 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=86400']);
    }
}
