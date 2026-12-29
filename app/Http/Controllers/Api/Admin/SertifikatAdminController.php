<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\User;
use App\Services\KelayakanService;
use App\Services\SertifikatService;
use App\Support\Tabel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Admin: Kelola Sertifikat (recipients, issue, revoke, re-issue, preview). */
class SertifikatAdminController extends Controller
{
    public function __construct(private SertifikatService $sertifikat) {}

    private const PESAN = [
        'required' => ':attribute wajib diisi.', 'date' => ':attribute tidak valid.', 'exists' => ':attribute tidak ditemukan.',
        'max' => ':attribute maksimal :max karakter.', 'user_ids.required' => 'Pilih minimal satu peserta.',
        'user_ids.max' => 'Maksimal 200 peserta sekali terbit.', 'required_without' => 'Pilih kursus atau kegiatan.',
        'kode_sertifikat.unique' => 'Kode sertifikat sudah dipakai.', 'khusus.*.kode.unique' => 'Kode sertifikat :input sudah dipakai.', 'khusus.*.kode.distinct' => 'Kode sertifikat :input dipakai lebih dari sekali.',
        'regex' => 'Kode sertifikat hanya huruf, angka, spasi, titik, "/", "_" dan "-".',
    ];

    private const LABEL = ['tanggal_terbit' => 'Tanggal terbit', 'penandatangan' => 'Nama penandatangan', 'jabatan_penandatangan' => 'Jabatan',
        'judul' => 'Judul', 'nama_penerima' => 'Nama penerima', 'alasan' => 'Alasan', 'course_id' => 'Kursus', 'activities_id' => 'Kegiatan', 'template_id' => 'Template', 'kode_sertifikat' => 'Kode sertifikat'];

    private function metadata(): array
    {
        return [
            'tanggal_terbit' => ['required', 'date'],
            'judul' => ['nullable', 'string', 'max:255'],
            'penandatangan' => ['required', 'string', 'max:150'],
            'jabatan_penandatangan' => ['nullable', 'string', 'max:150'],
            'template_id' => ['nullable', 'integer', 'exists:certificate_templates,id'],
        ];
    }

    /** Own code: letters, digits and a few signs, because it is printed and ends up in a file name. */
    private function kode(?int $id = null): array
    {
        return ['string', 'max:100', 'regex:/^[A-Za-z0-9][A-Za-z0-9 .\/_-]*$/', Rule::unique('certificates', 'kode_sertifikat')->ignore($id)];
    }

    private function row(Certificate $c): array
    {
        $file = (string) $c->file_sertifikat;
        $sistem = $c->sumber === 'sistem';

        return [
            'id' => $c->id, 'userId' => $c->user_id, 'nama' => $c->nama_penerima ?: $c->user?->name,
            'sekolah' => $c->user?->sekolah?->nama_sekolah,
            'untuk' => $c->judul ?: ($c->course?->nama_kelas ?? $c->activity?->nama_kegiatan),
            'judul' => $c->judul, 'tipe' => $c->course_id ? 'Kursus' : 'Kegiatan', 'courseId' => $c->course_id,
            'kode' => $c->kode_sertifikat, 'tanggal' => $c->tanggal_terbit?->toDateString(),
            'penandatangan' => $c->penandatangan, 'jabatan' => $c->jabatan_penandatangan, 'templateId' => $c->template_id,
            'sumber' => $sistem ? 'sistem' : 'manual',
            'status' => $c->revoked_at ? 'Dicabut' : $c->status,
            'dicabut' => $c->revoked_at?->toDateString(), 'alasanCabut' => $c->revoke_reason,
            'verifyUrl' => SertifikatService::verifyUrl($c->verify_token),
            // System PDFs come from the file endpoint; manual ones keep their link or stored file
            'fileUrl' => $sistem ? null : ($file === '' ? null : (preg_match('#^https?://#i', $file) ? $file : Storage::disk('public')->url($file))),
        ];
    }

    /** GET /admin/sertifikat?course_id&activities_id&status=berlaku|draf|dicabut&sumber&q&page */
    public function index(Request $request): JsonResponse
    {
        $f = $request->validate([
            'course_id' => 'nullable|integer', 'activities_id' => 'nullable|integer', 'q' => 'nullable|string|max:100',
            'status' => 'nullable|in:berlaku,draf,dicabut', 'sumber' => 'nullable|in:sistem,manual',
        ]);
        $q = Certificate::with(['user' => fn ($u) => $u->withTrashed()->select('id', 'name', 'sekolah_id', 'deleted_at'), 'user.sekolah:id,nama_sekolah',
            'course' => fn ($c) => $c->withTrashed()->select('id', 'nama_kelas', 'deleted_at'), 'activity:id,nama_kegiatan'])
            ->orderByDesc('tanggal_terbit')->orderByDesc('id');
        foreach (['course_id', 'activities_id', 'sumber'] as $k) {
            if (! empty($f[$k])) {
                $q->where($k, $f[$k]);
            }
        }
        match ($f['status'] ?? null) {
            'berlaku' => $q->berlaku()->where('status', 'Diterbitkan'),
            'draf' => $q->berlaku()->where('status', 'Belum Diterbitkan'),
            'dicabut' => $q->whereNotNull('revoked_at'),
            default => null,
        };
        if ($term = trim((string) ($f['q'] ?? ''))) {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $q->where(fn ($w) => $w->where('kode_sertifikat', 'like', $like)->orWhere('nama_penerima', 'like', $like)
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)));
        }
        $p = $q->paginate(Tabel::PER_HALAMAN);

        return response()->json([
            'data' => collect($p->items())->map(fn ($c) => $this->row($c))->values(),
            'meta' => ['page' => $p->currentPage(), 'lastPage' => $p->lastPage(), 'total' => $p->total()],
            'ringkasan' => [
                'berlaku' => Certificate::berlaku()->where('status', 'Diterbitkan')->count(),
                'draf' => Certificate::berlaku()->where('status', 'Belum Diterbitkan')->count(),
                'dicabut' => Certificate::whereNotNull('revoked_at')->count(),
            ],
        ]);
    }

    /** GET /admin/sertifikat/opsi: filter choices and the signatory used last */
    public function opsi(): JsonResponse
    {
        $last = Certificate::where('sumber', 'sistem')->latest('id')->first();

        return response()->json([
            'kursus' => Course::orderBy('nama_kelas')->get(['id', 'nama_kelas'])->map(fn ($c) => ['value' => $c->id, 'label' => $c->nama_kelas]),
            'kegiatan' => Activity::orderByDesc('waktu_mulai')->get(['id', 'nama_kegiatan'])->map(fn ($a) => ['value' => $a->id, 'label' => $a->nama_kegiatan]),
            'terakhir' => ['penandatangan' => $last?->penandatangan, 'jabatan_penandatangan' => $last?->jabatan_penandatangan],
            'batas' => KelayakanService::batas(),
        ]);
    }

    /** GET /admin/sertifikat/kandidat?course_id= | ?activities_id= : participants, eligibility, current certificate */
    public function kandidat(Request $request, KelayakanService $kelayakan): JsonResponse
    {
        $d = $request->validate(['course_id' => 'nullable|required_without:activities_id|integer|exists:courses,id', 'activities_id' => 'nullable|integer|exists:activities,id'], self::PESAN, self::LABEL);
        $course = $d['course_id'] ?? null;
        $users = User::where('role_id', 3)->with('sekolah:id,nama_sekolah')->orderBy('name')
            ->when($course, fn ($q) => $q->whereIn('id', fn ($s) => $s->select('user_id')->from('enrollments')->where('course_id', $course)),
                fn ($q) => $q->whereIn('id', fn ($s) => $s->select('user_id')->from('activity_user')->where('activity_id', $d['activities_id'])))
            ->get(['id', 'name', 'sekolah_id']);
        $punya = Certificate::berlaku()->where($course ? 'course_id' : 'activities_id', $course ?: $d['activities_id'])->pluck('kode_sertifikat', 'user_id');
        $layak = $course ? $kelayakan->kursus($course, $users->pluck('id')) : collect();

        return response()->json($users->map(fn ($u) => [
            'id' => $u->id, 'nama' => $u->name, 'sekolah' => $u->sekolah?->nama_sekolah,
            'kelayakan' => $layak[$u->id] ?? null, 'sertifikat' => $punya[$u->id] ?? null,
        ])->values());
    }

    /** POST /admin/sertifikat/terbitkan {course_id|activities_id, user_ids[], tanggal_terbit, judul?, penandatangan, jabatan_penandatangan?} */
    public function terbitkan(Request $request): JsonResponse
    {
        $d = $request->validate($this->metadata() + [
            'course_id' => ['nullable', 'required_without:activities_id', 'integer', Rule::exists('courses', 'id')->whereNull('deleted_at')],
            'activities_id' => ['nullable', 'integer', 'exists:activities,id'],
            'user_ids' => ['required', 'array', 'min:1', 'max:200'],
            'user_ids.*' => ['integer'],
            'khusus' => ['nullable', 'array'], 'khusus.*.nama' => ['nullable', 'string', 'max:255'], 'khusus.*.kode' => ['nullable', 'distinct:ignore_case', ...$this->kode()],
        ], self::PESAN, self::LABEL);

        // Only participants of that course / activity can receive its certificate
        $peserta = collect($this->kandidat($request, app(KelayakanService::class))->getData(true))->pluck('id');
        if (collect($d['user_ids'])->diff($peserta)->isNotEmpty()) {
            return response()->json(['message' => 'Ada peserta yang tidak terdaftar di kursus/kegiatan ini. Muat ulang halaman.'], 422);
        }
        $r = $this->sertifikat->terbitkan($d, $request->user()->id);
        $n = count($r['dibuat']);

        return response()->json([
            'ok' => true,
            'message' => ($n ? "{$n} sertifikat diterbitkan." : 'Tidak ada sertifikat baru.').($r['dilewati'] ? ' '.count($r['dilewati']).' peserta dilewati karena sudah punya.' : ''),
            'dibuat' => array_map(fn ($c) => $this->row($c), $r['dibuat']),
            'dilewati' => $r['dilewati'],
        ], $n ? 201 : 200);
    }

    /** PUT /admin/sertifikat/{id}: correct what is printed, also the code; the verification link stays */
    public function update(Request $request, int $id): JsonResponse
    {
        $c = Certificate::findOrFail($id);
        if ($c->sumber !== 'sistem' || $c->revoked_at) {
            return response()->json(['message' => $c->revoked_at ? 'Sertifikat sudah dicabut dan tidak bisa diubah.' : 'Sertifikat unggahan diubah lewat tab Unggahan manual.'], 422);
        }
        $d = $request->validate(['nama_penerima' => ['required', 'string', 'max:255'], 'judul' => ['required', 'string', 'max:255'], 'kode_sertifikat' => ['sometimes', 'required', ...$this->kode($id)]] + $this->metadata(), self::PESAN, self::LABEL);
        $c->forceFill($d)->save();

        return response()->json(['ok' => true, 'message' => 'Sertifikat diperbarui.', 'row' => $this->row($c->refresh())]);
    }

    /** POST /admin/sertifikat/{id}/cabut {alasan} */
    public function cabut(Request $request, int $id): JsonResponse
    {
        $d = $request->validate(['alasan' => ['required', 'string', 'max:500']], self::PESAN, self::LABEL);
        $c = Certificate::findOrFail($id);
        if ($c->revoked_at) {
            return response()->json(['message' => 'Sertifikat ini sudah dicabut.'], 422);
        }
        $this->sertifikat->cabut($c, $d['alasan'], $request->user()->id);

        return response()->json(['ok' => true, 'message' => "Sertifikat {$c->kode_sertifikat} dicabut.", 'row' => $this->row($c)]);
    }

    /** POST /admin/sertifikat/{id}/terbit-ulang {tanggal_terbit, penandatangan, jabatan_penandatangan?, judul?, nama_penerima?, alasan?} */
    public function terbitUlang(Request $request, int $id): JsonResponse
    {
        $c = Certificate::findOrFail($id);
        $d = $request->validate($this->metadata() + ['nama_penerima' => ['nullable', 'string', 'max:255'], 'alasan' => ['nullable', 'string', 'max:500']], self::PESAN, self::LABEL);
        $baru = $this->sertifikat->terbitUlang($c, array_filter($d, fn ($v) => $v !== null), $request->user()->id);

        return response()->json(['ok' => true, 'message' => "Sertifikat baru {$baru->kode_sertifikat} menggantikan {$c->kode_sertifikat}.", 'row' => $this->row($baru)], 201);
    }

    /** GET /admin/sertifikat/{id}/file[?download=1]: PDF of a certificate made by the system */
    public function file(Request $request, int $id)
    {
        $c = Certificate::with('user:id,name')->findOrFail($id);
        if ($c->sumber !== 'sistem') {
            return response()->json(['message' => 'Sertifikat ini memakai file unggahan, bukan PDF sistem.'], 422);
        }

        return self::pdf($this->sertifikat->pdf($c), SertifikatService::namaFile($c), $request->boolean('download'));
    }

    /** GET /admin/sertifikat/contoh?nama&judul&... : sample PDF before anything is issued */
    public function contoh(Request $request)
    {
        $d = $request->validate(['course_id' => 'nullable|integer', 'nama_penerima' => 'nullable|string|max:255', 'kode_sertifikat' => 'nullable|string|max:100'] + $this->metadata(), self::PESAN, self::LABEL);
        $judul = ($d['judul'] ?? null) ?: Course::find($d['course_id'] ?? 0)?->nama_kelas;
        $c = (new Certificate)->forceFill(['nama_penerima' => 'Nama Peserta', 'kode_sertifikat' => 'CONTOH', 'verify_token' => null, 'course_id' => null]);
        $c->forceFill(array_filter($d) + ['judul' => $judul]);

        return self::pdf($this->sertifikat->pdf($c), 'contoh-sertifikat.pdf', false);
    }

    public static function pdf(string $bytes, string $name, bool $download)
    {
        return response($bytes, 200, ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store',
            'Content-Disposition' => ($download ? 'attachment' : 'inline').'; filename="'.$name.'"']);
    }
}
