<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Admin\Resources as R;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Generic admin CRUD for the SPA: /api/v1/admin/r/{resource}[/{id}[/restore]].
 * Admin only (SpaRole:1 on the route group). Each module is a Resources\* class.
 */
class AdminResourceController extends Controller
{
    public const RESOURCES = [
        'pengguna' => R\PenggunaResource::class,
        'semester' => R\SemesterResource::class,
        'program' => R\ProgramResource::class,
        'kategori' => R\KategoriResource::class,
        'faq' => R\FaqResource::class,
        'kelas' => R\KelasResource::class,
        'sekolah' => R\SekolahResource::class,
        'dokumen-sekolah' => R\DokumenSekolahResource::class,
        'kursus' => R\KursusResource::class,
        'projects' => R\ProjectResource::class,
        'sertifikat' => R\SertifikatResource::class,
        'kegiatan' => R\KegiatanResource::class,
        'absensi' => R\AbsensiResource::class,
        'helpdesk' => R\HelpdeskResource::class,
        'eraport-template' => R\EraportTemplateResource::class,
    ];

    /** Validation messages in Indonesian (APP_LOCALE is en). */
    private const MESSAGES = [
        'required' => ':attribute wajib diisi.',
        'required_if' => ':attribute wajib diisi.',
        'required_without' => ':attribute wajib diisi (pilih kursus atau kegiatan).',
        'string' => ':attribute harus berupa teks.',
        'max.string' => ':attribute maksimal :max karakter.',
        'max.numeric' => ':attribute maksimal :max.',
        'min.string' => ':attribute minimal :min karakter.',
        'min.numeric' => ':attribute minimal :min.',
        'email' => 'Format :attribute tidak valid.',
        'unique' => ':attribute sudah dipakai.',
        'exists' => ':attribute yang dipilih tidak ditemukan.',
        'date' => ':attribute bukan tanggal yang valid.',
        'after' => ':attribute harus setelah :date.',
        'after_or_equal' => ':attribute tidak boleh sebelum :date.',
        'integer' => ':attribute harus berupa angka bulat.',
        'numeric' => ':attribute harus berupa angka.',
        'boolean' => ':attribute tidak valid.',
        'in' => ':attribute tidak valid.',
        'array' => ':attribute tidak valid.',
        'confirmed' => 'Konfirmasi :attribute tidak sama.',
        'url' => ':attribute harus berupa URL yang valid.',
        'regex' => 'Format :attribute tidak valid.',
        'different' => ':attribute harus berbeda.',
    ];

    private function resource(string $name): R\Resource
    {
        $class = self::RESOURCES[$name] ?? null;
        abort_unless($class, 404, 'Modul tidak dikenal.');

        return app($class);
    }

    /** GET /admin/r/{resource}?q=&page=&trashed=1&meta=1&... */
    public function index(Request $request, string $resource): JsonResponse
    {
        $r = $this->resource($resource);
        $p = $r->query($request)->paginate($r->perPage())->withQueryString();

        $out = [
            'data' => collect($p->items())->map(fn ($m) => $r->row($m))->values(),
            'meta' => [
                'page' => $p->currentPage(),
                'lastPage' => $p->lastPage(),
                'total' => $p->total(),
                'perPage' => $p->perPage(),
            ],
            'summary' => $r->summary($request),
        ];

        if ($request->boolean('meta')) {
            $out['options'] = $r->meta();
            $out['capabilities'] = [
                'create' => $r->creatable,
                'edit' => $r->editable,
                'delete' => $r->deletable,
                'trash' => $r->softDeletes,
            ];
        }

        return response()->json($out);
    }

    public function show(string $resource, int $id): JsonResponse
    {
        $r = $this->resource($resource);

        return response()->json($r->detail($r->find($id, true)));
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        $r = $this->resource($resource);
        abort_unless($r->creatable, 405, 'Data ini tidak bisa ditambah dari sini.');

        $data = $request->validate($r->rules(null), self::MESSAGES, $r->labels());
        $m = $r->newModel();
        DB::transaction(fn () => $r->save($m, $data, $request));

        return response()->json(['ok' => true, 'message' => 'Data berhasil ditambahkan.', 'row' => $r->row($m->fresh() ?? $m)], 201);
    }

    public function update(Request $request, string $resource, int $id): JsonResponse
    {
        $r = $this->resource($resource);
        abort_unless($r->editable, 405, 'Data ini tidak bisa diubah dari sini.');

        $m = $r->find($id);
        $data = $request->validate($r->rules($m), self::MESSAGES, $r->labels());
        DB::transaction(fn () => $r->save($m, $data, $request));

        return response()->json(['ok' => true, 'message' => 'Perubahan tersimpan.', 'row' => $r->row($m->fresh() ?? $m)]);
    }

    public function destroy(string $resource, int $id): JsonResponse
    {
        $r = $this->resource($resource);
        abort_unless($r->deletable, 405, 'Data ini tidak bisa dihapus dari sini.');

        $m = $r->find($id);
        if ($why = $r->deleteBlocker($m)) {
            return response()->json(['message' => $why], 422);
        }
        DB::transaction(fn () => $r->delete($m));

        return response()->json([
            'ok' => true,
            'message' => $r->softDeletes ? 'Data dipindahkan ke tempat sampah (bisa dipulihkan).' : 'Data dihapus.',
        ]);
    }

    public function restore(string $resource, int $id): JsonResponse
    {
        $r = $this->resource($resource);
        abort_unless($r->softDeletes, 405, 'Data ini tidak punya fitur pulihkan.');

        $m = $r->find($id, true);
        $m->restore();

        return response()->json(['ok' => true, 'message' => 'Data dipulihkan.', 'row' => $r->row($m)]);
    }
}
