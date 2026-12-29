<?php

namespace App\Http\Controllers\Api\Facilitator;

use App\Http\Controllers\Api\Concerns\StoresMaterials;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Jenjang;
use App\Models\Kategori;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Classes (courses) created by a mentor from the facilitator dashboard. */
class ClassController extends Controller
{
    use StoresMaterials;

    /** GET /api/v1/classes/options */
    public function options(): JsonResponse
    {
        return response()->json([
            'kategori' => Kategori::orderBy('nama_kategori')->get()->map(fn ($k) => ['id' => $k->id, 'nama' => $k->nama_kategori]),
            'jenjang' => Jenjang::orderBy('id')->get()->map(fn ($j) => ['id' => $j->id, 'nama' => $j->nama_jenjang]),
        ]);
    }

    /** POST /api/v1/classes  (JSON, or multipart when a material holds a file) */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'min:3', 'max:255'],
            'kategori_id' => ['required', 'integer', Rule::exists('kategoris', 'id')->whereNull('deleted_at')],
            'jenjang_id' => ['required', 'integer', Rule::exists('jenjang', 'id')->whereNull('deleted_at')],
            'tipe' => ['required', 'in:Offline,Online'],
            'jadwal' => ['nullable', 'string', 'max:255'],
            'kapasitas' => ['required', 'integer', 'min:1', 'max:1000'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'materials' => ['nullable', 'array', 'max:10'],
        ] + $this->materialRules('materials.*.'), [
            'nama.required' => 'Nama kelas wajib diisi.',
            'nama.min' => 'Nama kelas minimal 3 karakter.',
            'kategori_id.required' => 'Pilih kategori.',
            'jenjang_id.required' => 'Pilih jenjang.',
            'kapasitas.*' => 'Kapasitas harus angka 1 sampai 1000.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ] + $this->materialMessages('materials.*.'));

        $stored = [];
        try {
            $course = DB::transaction(function () use ($request, $data, &$stored) {
                $course = Course::create([
                    'kode_unik' => Course::generateKodeKelas(),
                    'mentor_id' => $request->user()->id,
                    'nama_kelas' => $data['nama'],
                    // Printed as HTML by the Blade course pages
                    'deskripsi' => isset($data['deskripsi']) ? nl2br(e($data['deskripsi']), false) : null,
                    'kategori_id' => $data['kategori_id'],
                    'jenjang_id' => $data['jenjang_id'],
                    'level' => 'Beginner',
                    'status' => 'Aktif',
                    'waktu_mulai' => $data['tanggal_mulai'],
                    'waktu_akhir' => $data['tanggal_selesai'],
                    'jumlah_peserta' => $data['kapasitas'],
                    'tipe_kelas' => $data['tipe'],
                    'jadwal' => $data['jadwal'] ?? null,
                ]);
                foreach ($data['materials'] ?? [] as $m) {
                    $this->createMaterial($course->id, $m, null, $stored);
                }

                return $course;
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($stored);
            throw $e;
        }

        return response()->json([
            'ok' => true,
            'message' => "Kelas \"{$course->nama_kelas}\" berhasil dibuat.",
            'data' => ['id' => $course->id, 'nama' => $course->nama_kelas, 'kode' => $course->kode_unik, 'jumlahMateri' => count($data['materials'] ?? [])],
        ], 201);
    }
}
