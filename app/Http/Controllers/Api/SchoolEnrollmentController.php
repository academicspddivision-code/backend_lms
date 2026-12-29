<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Admin\CourseParticipantController;
use App\Http\Controllers\Api\Concerns\FormatsLms;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\EnrollmentRequest;
use App\Models\User;
use App\Services\AkunScratchService;
use App\Services\PesertaKursusService;
use App\Support\Tabel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** PIC Sekolah: students of the own school in courses. Everything is limited to users.sekolah_id of the PIC. */
class SchoolEnrollmentController extends Controller
{
    use FormatsLms;

    private function sekolah(Request $request): int
    {
        return (int) $request->user()->sekolah_id ?: -1;
    }

    /** Courses of the school, or courses its students already follow. */
    private function kursusQuery(int $sid)
    {
        return Course::where(fn ($q) => $q->where('sekolah_id', $sid)->orWhereIn('id', fn ($s) => $s->select('e.course_id')->from('enrollments as e')
            ->join('users as u', 'u.id', '=', 'e.user_id')->where('u.sekolah_id', $sid)->where('u.role_id', 3)));
    }

    private function siswa(int $sid)
    {
        return User::where('role_id', 3)->where('sekolah_id', $sid);
    }

    /** GET /sekolah/kursus */
    public function kursus(Request $request): JsonResponse
    {
        $sid = $this->sekolah($request);
        $mine = fn ($q) => $q->whereIn('user_id', $this->siswa($sid)->select('id'));

        return response()->json([
            'langsung' => (bool) config('lms.pic_auto_enroll'),
            'data' => $this->kursusQuery($sid)->with(['mentor:id,name', 'kelas:id,nama', 'jenjang:id,nama_jenjang'])->withCount(['enrollments as milik' => $mine])
                ->orderByRaw("status = 'Aktif' desc")->orderByDesc('waktu_mulai')->get()->map(fn ($c) => [
                    'id' => $c->id, 'nama' => $c->nama_kelas, 'mentor' => $c->mentor?->name, 'kelas' => trim(($c->jenjang?->nama_jenjang ?? '').' '.($c->kelas?->nama ?? '')),
                    'status' => $c->status, 'periode' => $this->tgl($c->waktu_mulai, 'd M Y').' – '.$this->tgl($c->waktu_akhir, 'd M Y'),
                    'kapasitas' => PesertaKursusService::kapasitas($c), 'siswa' => $c->milik,
                    'pending' => EnrollmentRequest::pending()->where('course_id', $c->id)->where('sekolah_id', $sid)->count(),
                ]),
        ]);
    }

    /** GET /sekolah/kursus/{course}/peserta : own students only */
    public function peserta(Request $request, int $course): JsonResponse
    {
        $sid = $this->sekolah($request);
        $c = $this->kursusQuery($sid)->findOrFail($course);
        $rows = Enrollment::where('course_id', $c->id)->whereIn('user_id', $this->siswa($sid)->select('id'))->with(['user:id,name,nis,kelas_id', 'user.kelas:id,nama', 'user.scratchCredentials'])->get();

        return response()->json([
            'kursus' => ['id' => $c->id, 'nama' => $c->nama_kelas, 'status' => $c->status, 'kapasitas' => PesertaKursusService::kapasitas($c)],
            'peserta' => $rows->sortBy(fn ($e) => mb_strtolower($e->user->name))->values()->map(fn ($e) => [
                'id' => $e->user_id, 'nama' => $e->user->name, 'nis' => $e->user->nis, 'kelas' => $e->user->kelas?->nama, 'status' => $e->status,
                'scratch' => AkunScratchService::row($e->user->scratchCredentials),
            ]),
            'pengajuan' => EnrollmentRequest::with('user:id,name')->where('course_id', $c->id)->where('sekolah_id', $sid)->whereIn('status', ['PENDING', 'REJECTED'])
                ->latest('id')->limit(100)->get()->map(fn ($r) => ['id' => $r->id, 'nama' => $r->user?->name, 'status' => $r->status, 'alasan' => $r->alasan, 'tanggal' => $this->tgl($r->created_at, 'd M Y')]),
        ]);
    }

    /** GET /sekolah/kursus/{course}/kandidat?q&page */
    public function kandidat(Request $request, int $course): JsonResponse
    {
        $sid = $this->sekolah($request);
        $c = $this->kursusQuery($sid)->findOrFail($course);
        $q = (string) ($request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '');
        $p = CourseParticipantController::kandidatQuery($c->id, $q)->where('sekolah_id', $sid)
            ->whereNotIn('id', EnrollmentRequest::pending()->where('course_id', $c->id)->select('user_id'))->paginate(Tabel::PER_HALAMAN);

        return response()->json(['kapasitas' => PesertaKursusService::kapasitas($c), 'data' => collect($p->items())->map(fn ($u) => CourseParticipantController::kandidatRow($u)),
            'meta' => ['page' => $p->currentPage(), 'lastPage' => $p->lastPage(), 'total' => $p->total()]]);
    }

    /** POST /sekolah/kursus/{course}/pengajuan {user_ids[], catatan?} */
    public function ajukan(Request $request, int $course, PesertaKursusService $layanan): JsonResponse
    {
        $sid = $this->sekolah($request);
        $c = $this->kursusQuery($sid)->findOrFail($course);
        $d = $request->validate(['user_ids' => 'required|array|min:1|max:200', 'user_ids.*' => 'integer', 'catatan' => 'nullable|string|max:500'],
            ['user_ids.required' => 'Pilih minimal satu siswa.', 'catatan.max' => 'Catatan maksimal 500 karakter.']);
        $ids = array_values(array_unique(array_map('intval', $d['user_ids'])));
        abort_if($this->siswa($sid)->whereIn('id', $ids)->count() !== count($ids), 403, 'Ada siswa yang bukan dari sekolah Anda.');
        abort_if($c->status !== 'Aktif', 409, 'Kursus ini tidak aktif.');

        if (config('lms.pic_auto_enroll')) {
            $r = $layanan->tambah($c->id, $ids, $request->user()->id);

            return response()->json(['ok' => true, 'message' => "{$r['ditambah']} siswa didaftarkan."], 201);
        }
        $n = DB::transaction(function () use ($c, $ids, $sid, $d, $request) {
            Course::lockForUpdate()->findOrFail($c->id);
            $lewat = Enrollment::where('course_id', $c->id)->whereIn('user_id', $ids)->pluck('user_id')
                ->merge(EnrollmentRequest::pending()->where('course_id', $c->id)->whereIn('user_id', $ids)->pluck('user_id'));
            $baru = array_diff($ids, $lewat->map(fn ($v) => (int) $v)->all());
            abort_if(! $baru, 409, 'Siswa yang dipilih sudah terdaftar atau sudah diajukan.');
            foreach ($baru as $id) {
                EnrollmentRequest::create(['course_id' => $c->id, 'user_id' => $id, 'sekolah_id' => $sid, 'status' => 'PENDING', 'catatan' => $d['catatan'] ?? null, 'requested_by' => $request->user()->id]);
            }

            return count($baru);
        });

        return response()->json(['ok' => true, 'message' => "{$n} siswa diajukan. Menunggu persetujuan Admin."], 201);
    }

    /** DELETE /sekolah/pengajuan/{id} */
    public function batal(Request $request, int $id): JsonResponse
    {
        $n = EnrollmentRequest::pending()->where('sekolah_id', $this->sekolah($request))->whereKey($id)->delete();
        abort_unless($n, 409, 'Pengajuan ini sudah diproses atau tidak ditemukan.');

        return response()->json(['ok' => true, 'message' => 'Pengajuan dibatalkan.']);
    }

    /** PUT /sekolah/peserta/{user}/scratch {username, password?} : the PIC can write a password, never read it */
    public function scratch(Request $request, int $user, AkunScratchService $akun): JsonResponse
    {
        $this->siswa($this->sekolah($request))->findOrFail($user);
        $d = $request->validate(['username' => ['required', ...AkunScratchService::USERNAME], 'password' => ['nullable', 'string', 'max:100']], AkunScratchService::PESAN);
        $a = $akun->isi($user, $d['username'], $d['password'] ?? null);

        return response()->json(['ok' => true, 'message' => "Akun Scratch {$a->scratch_username} disimpan.", 'scratch' => AkunScratchService::row($a)]);
    }
}
