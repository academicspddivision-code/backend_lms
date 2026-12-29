<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Meeting;
use App\Models\User;
use App\Services\KelayakanService;
use App\Services\RekapAbsensiService;
use App\Support\CsvExport;
use App\Support\Tabel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Admin: rekap absensi gabungan mentor + siswa, and its CSV export (same filters). */
class RekapAbsensiController extends Controller
{
    public function __construct(private RekapAbsensiService $rekap) {}

    private function filters(Request $request): array
    {
        return $request->validate(RekapAbsensiService::rules(), [
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            'date_format' => 'Format tanggal tidak valid.',
            'in' => 'Filter :attribute tidak valid.',
        ]);
    }

    /** GET /admin/rekap-absensi?course_id&meeting_id&dari&sampai&status&peran&jenis&sekolah_id&q&page */
    public function index(Request $request): JsonResponse
    {
        $f = $this->filters($request);
        $p = $this->rekap->rows($f)->paginate(Tabel::PER_HALAMAN);
        $course = (int) ($f['course_id'] ?? 0);

        return response()->json([
            'data' => collect($p->items())->map(fn ($a) => $this->rekap->row($a))->values(),
            'meta' => ['page' => $p->currentPage(), 'lastPage' => $p->lastPage(), 'total' => $p->total()],
            'ringkasan' => $this->rekap->ringkasan($f),
            'pertemuan' => $course ? Meeting::where('course_id', $course)->orderBy('pertemuan')->get(['id', 'pertemuan', 'judul'])
                ->map(fn ($m) => ['value' => $m->id, 'label' => "P{$m->pertemuan} · {$m->judul}"]) : [],
            'perPertemuan' => $course ? $this->rekap->perPertemuan($course, $f['dari'] ?? null, $f['sampai'] ?? null) : null,
        ]);
    }

    /** GET /admin/absensi/{id}: one record, its meeting, and the recap of the person */
    public function show(int $id): JsonResponse
    {
        return response()->json($this->rekap->detail($id));
    }

    /** GET /admin/rekap-absensi/orang?peran=siswa|mentor&q&sekolah_id&course_id&dari&sampai&status&jenis&page: one row per person */
    public function perOrang(Request $request): JsonResponse
    {
        $p = $this->rekap->perOrang($this->filters($request))->paginate(Tabel::PER_HALAMAN);

        return response()->json([
            'data' => collect($p->items())->map(fn ($u) => $this->rekap->orangRow($u))->values(),
            'meta' => ['page' => $p->currentPage(), 'lastPage' => $p->lastPage(), 'total' => $p->total()],
        ]);
    }

    /** GET /admin/rekap-absensi/orang/{user}: recap of one student or facilitator */
    public function orang(int $user): JsonResponse
    {
        return response()->json($this->rekap->orang($user));
    }

    /** GET /admin/rekap-absensi/orang/{user}/riwayat?course_id&status&jenis&dari&sampai&page: their records, newest first */
    public function riwayat(Request $request, int $user): JsonResponse
    {
        $p = $this->rekap->rows(['user_id' => $user] + $this->filters($request))->paginate(Tabel::PER_HALAMAN);

        return response()->json([
            'data' => collect($p->items())->map(fn ($a) => $this->rekap->row($a))->values(),
            'meta' => ['page' => $p->currentPage(), 'lastPage' => $p->lastPage(), 'total' => $p->total()],
        ]);
    }

    /** GET /admin/rekap-absensi/opsi: choices of the course and school filters */
    public function opsi(): JsonResponse
    {
        return response()->json($this->rekap->options());
    }

    /** GET /admin/rekap-absensi/kelayakan?course_id= : per student, how attendance feeds the rapor and certificate */
    public function kelayakan(Request $request, KelayakanService $kelayakan): JsonResponse
    {
        $course = (int) $request->validate(['course_id' => 'required|integer|exists:courses,id'])['course_id'];
        $data = $kelayakan->kursus($course);
        $rapor = DB::table('eraport_entries as e')->join('eraport_batches as b', 'b.id', '=', 'e.batch_id')->where('b.course_id', $course)
            ->orderBy('b.id')->get(['e.user_id', 'b.id', 'b.status'])->keyBy('user_id'); // newest batch wins
        $sertifikat = Certificate::berlaku()->where('course_id', $course)->pluck('kode_sertifikat', 'user_id');

        return response()->json([
            'batas' => KelayakanService::batas(),
            'siswa' => User::whereIn('id', $data->keys())->orderBy('name')->get(['id', 'name'])->map(fn ($u) => [
                'id' => $u->id, 'nama' => $u->name, 'kelayakan' => $data[$u->id],
                'rapor' => isset($rapor[$u->id]) ? ['batchId' => $rapor[$u->id]->id, 'terbit' => $rapor[$u->id]->status === 'PUBLISHED'] : null,
                'sertifikat' => $sertifikat[$u->id] ?? null,
            ]),
        ]);
    }

    /** GET /admin/rekap-absensi/export: text/csv with exactly the rows of the active filter */
    public function export(Request $request)
    {
        $q = $this->rekap->rows($this->filters($request));

        return CsvExport::download('rekap-absensi-'.now()->format('Ymd-His').'.csv', [
            'ID Pengguna', 'Nama', 'Email', 'Role', 'Sekolah', 'Jenis', 'Kursus/Kegiatan', 'Pertemuan Ke',
            'Judul Pertemuan', 'Tanggal', 'Status', 'Waktu Check-in', 'Catatan', 'Dicatat Oleh',
        ], $q->lazy(500)->map(function ($a) {
            $r = $this->rekap->row($a);

            return [$r['userId'], $r['nama'], $r['email'], $r['peran'], $r['sekolah'], $r['jenis'], $r['untuk'], $r['pertemuan'],
                $r['pertemuanJudul'], $r['tanggal'], $r['status'], $r['checkIn'], $r['catatan'], $r['dicatatOleh']];
        }));
    }
}
