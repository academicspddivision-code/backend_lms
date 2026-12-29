<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Tabel;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * Admin (role 1) in the React SPA: a read-only summary of the whole LMS, plus
 * links to the Blade admin modules (CRUD stays in Blade: Data Pengguna, Kursus, ...).
 */
class AdminApiController extends Controller
{
    /** Blade admin modules, grouped as in the Blade sidebar: [label, route name] */
    private const MODULES = [
        'Data Manajemen' => [
            ['Data Pengguna', 'users.index'],
            ['Data Semester', 'semester.index'],
            ['Data Program', 'program.index'],
            ['Kenaikan Kelas/Semester', 'admin.semester_promote.index'],
            ['Pemindahan Semester Peserta', 'admin.semester_snapshot.index'],
            ['Data Kategori', 'kategori.index'],
            ['Data FAQ', 'admin.faq.index'],
            ['Data Kelas', 'admin.kelas.index'],
            ['Data Sekolah', 'admin.sekolah.index'],
            ['Dokumen Sekolah', 'admin.school_documents.index'],
            ['Infografis', 'admin.infografis'],
        ],
        'Kursus' => [
            ['Data Kursus', 'courses.index'],
            ['Data Projects', 'admin.projects.index'],
            ['Data Sertifikat', 'certificates.indexAdmin'],
        ],
        'Kegiatan & Absensi' => [
            ['Data Kegiatan', 'activities.index'],
            ['Mentor Notes', 'admin.notes.index'],
            ['Data Absensi', 'attendances.admin.index'],
        ],
        'Laporan & E-Raport' => [
            ['Data Laporan Nilai', 'admin.reports.nilai.index'],
            ['Template E-Raport', 'admin.eraport.templates.index'],
            ['Batch Penerbitan E-Raport', 'admin.eraport.batches.index'],
        ],
        'Helpdesk' => [
            ['Tiket Helpdesk', 'admin.helpdesk.tickets.index'],
        ],
    ];

    /** GET /api/v1/admin/dashboard */
    public function dashboard(): JsonResponse
    {
        $users = DB::table('users')->whereNull('deleted_at');
        $byRole = (clone $users)->selectRaw('role_id, COUNT(*) n')->groupBy('role_id')->pluck('n', 'role_id');

        $today = DB::table('attendances')->whereNull('deleted_at')->whereDate('tanggal', today())
            ->selectRaw("COUNT(*) t, SUM(status = 'Hadir') h")->first();

        // New accounts per month, last 6 months (months without sign-ups show 0)
        $from = now()->subMonths(5)->startOfMonth();
        $perMonth = (clone $users)->where('created_at', '>=', $from)
            ->selectRaw("DATE_FORMAT(created_at,'%Y-%m') m, COUNT(*) n")->groupBy('m')->pluck('n', 'm');
        $pendaftaran = collect(range(5, 0))->map(function ($i) use ($perMonth) {
            $d = now()->subMonths($i);

            return ['bulan' => $d->locale('id')->translatedFormat('M'), 'jumlah' => (int) ($perMonth[$d->format('Y-m')] ?? 0)];
        })->values();

        $roleLabel = [1 => 'Admin', 2 => 'Fasilitator', 3 => 'Peserta', 4 => 'Karyawan', 6 => 'Sekolah'];
        $terbaru = DB::table('users')->leftJoin('sekolah', 'sekolah.id', '=', 'users.sekolah_id')
            ->whereNull('users.deleted_at')->orderByDesc('users.created_at')->limit(6)
            ->get(['users.id', 'users.name', 'users.role_id', 'users.created_at', 'sekolah.nama_sekolah'])
            ->map(fn ($u) => [
                'id' => $u->id,
                'nama' => $u->name,
                'role' => $roleLabel[$u->role_id] ?? 'Pengguna',
                'sekolah' => $u->nama_sekolah,
                'tanggal' => $u->created_at ? Carbon::parse($u->created_at)->locale('id')->translatedFormat('j M Y') : '-',
            ]);

        return response()->json([
            'kpi' => [
                'peserta' => (int) ($byRole[3] ?? 0),
                'mentor' => (int) ($byRole[2] ?? 0),
                'sekolah' => (int) ($byRole[6] ?? 0),
                'karyawan' => (int) ($byRole[4] ?? 0),
                'pendaftarPending' => (clone $users)->whereIn('role_id', [2, 3, 6])->where('approval_status', 'pending')->count(),
                'pesertaBelumVerifikasi' => (clone $users)->where('role_id', 3)->whereNull('email_verified_at')->count(),
                'kursusAktif' => DB::table('courses')->whereNull('deleted_at')->where('status', 'Aktif')->count(),
                'kursusTotal' => DB::table('courses')->whereNull('deleted_at')->count(),
                'enrollment' => DB::table('enrollments')->count(),
                'kegiatanAktif' => DB::table('activities')->whereNull('deleted_at')->where('status', 'Aktif')->count(),
                'sertifikatTerbit' => DB::table('certificates')->where('status', 'Diterbitkan')->count(),
                'helpdeskOpen' => DB::table('helpdesk_tickets')->where('status', 'open')->count(),
                'absenHariIni' => (int) ($today->t ?? 0),
                'hadirHariIni' => (int) ($today->h ?? 0),
            ],
            'pendaftaran' => $pendaftaran,
            'penggunaTerbaru' => $terbaru,
            'modules' => $this->modules(),
            'bladeDashboard' => route('admin.dashboard', [], false),
        ]);
    }

    /** Module links as relative URLs; a route that does not exist is left out. */
    private function modules(): array
    {
        $out = [];
        foreach (self::MODULES as $group => $items) {
            $links = [];
            foreach ($items as [$label, $name]) {
                if (Route::has($name)) {
                    $links[] = ['label' => $label, 'url' => route($name, [], false)];
                }
            }
            if ($links) {
                $out[] = ['grup' => $group, 'items' => $links];
            }
        }

        return $out;
    }

    // ------------------------------------------------------------ kelola data (read-only, in the SPA)

    private const ROLE_NAMES = [1 => 'Admin', 2 => 'Mentor', 3 => 'Peserta', 4 => 'Karyawan', 6 => 'Sekolah'];

    private function pageMeta($p): array
    {
        return ['page' => $p->currentPage(), 'lastPage' => $p->lastPage(), 'total' => $p->total(), 'perPage' => $p->perPage()];
    }

    /** GET /api/v1/admin/kelola-data: counts per tab + the classic (Blade) modules not yet in the SPA. */
    public function kelolaData(): JsonResponse
    {
        return response()->json([
            'counts' => [
                'pengguna' => \App\Models\User::count(),
                'sekolah' => \App\Models\Sekolah::count(),
                'kursus' => \App\Models\Course::count(),
            ],
            'modules' => $this->modules(),
        ]);
    }

    /** GET /api/v1/admin/data/pengguna?role=&q=&page= */
    public function dataPengguna(Request $request): JsonResponse
    {
        $f = $request->validate([
            'role' => ['nullable', 'in:all,1,2,3,4,6'],
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $q = trim($f['q'] ?? '');

        $p = \App\Models\User::with('sekolah:id,nama_sekolah')
            ->when(($f['role'] ?? 'all') !== 'all', fn ($w) => $w->where('role_id', (int) $f['role']))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->orderByDesc('created_at')
            ->paginate(Tabel::PER_HALAMAN, ['id', 'name', 'email', 'email_is_placeholder', 'role_id', 'sekolah_id', 'no_telepon',
                'email_verified_at', 'verified_by_admin_at', 'approval_status', 'created_at']);

        return response()->json([
            'data' => collect($p->items())->map(fn ($u) => [
                'id' => $u->id,
                'nama' => $u->name,
                'email' => $u->email_is_placeholder ? null : $u->email,
                'role' => self::ROLE_NAMES[(int) $u->role_id] ?? 'Lainnya',
                'roleId' => (int) $u->role_id,
                'sekolah' => $u->sekolah?->nama_sekolah,
                'noWhatsapp' => $u->no_telepon,
                'terverifikasi' => $u->isVerified(),
                'status' => $u->approval_status ?? 'approved',
                'tanggal' => $u->created_at?->locale('id')->translatedFormat('d M Y'),
            ]),
            'meta' => $this->pageMeta($p),
            'roleCounts' => \App\Models\User::selectRaw('role_id, COUNT(*) n')->groupBy('role_id')->pluck('n', 'role_id'),
        ]);
    }

    /** GET /api/v1/admin/data/sekolah?q=&page= */
    public function dataSekolah(Request $request): JsonResponse
    {
        $f = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'page' => ['nullable', 'integer', 'min:1']]);
        $q = trim($f['q'] ?? '');

        $p = \App\Models\Sekolah::with('jenjang:id,nama_jenjang')
            ->withCount(['peserta', 'documents'])
            ->when($q !== '', fn ($w) => $w->where('nama_sekolah', 'like', "%{$q}%"))
            ->orderBy('nama_sekolah')
            ->paginate(Tabel::PER_HALAMAN);

        $ids = collect($p->items())->pluck('id');
        $pic = \App\Models\User::where('role_id', 6)->whereIn('sekolah_id', $ids)->get(['name', 'sekolah_id'])->groupBy('sekolah_id');
        $kursus = \App\Models\Course::whereIn('sekolah_id', $ids)->selectRaw('sekolah_id, COUNT(*) n')->groupBy('sekolah_id')->pluck('n', 'sekolah_id');

        return response()->json([
            'data' => collect($p->items())->map(fn ($s) => [
                'id' => $s->id,
                'nama' => $s->nama_sekolah,
                'jenjang' => $s->jenjang?->nama_jenjang,
                'alamat' => $s->alamat && $s->alamat !== '-' ? $s->alamat : null,
                'peserta' => (int) $s->peserta_count,
                'kursus' => (int) ($kursus[$s->id] ?? 0),
                'dokumen' => (int) $s->documents_count,
                'pic' => ($pic[$s->id] ?? collect())->pluck('name')->values(),
            ]),
            'meta' => $this->pageMeta($p),
        ]);
    }

    /** GET /api/v1/admin/data/kursus?status=&q=&page= */
    public function dataKursus(Request $request): JsonResponse
    {
        $f = $request->validate([
            'status' => ['nullable', 'string', 'max:30'],
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $q = trim($f['q'] ?? '');
        $status = $f['status'] ?? 'all';

        $p = \App\Models\Course::with(['mentor:id,name', 'sekolah:id,nama_sekolah', 'jenjang:id,nama_jenjang'])
            ->withCount(['enrollments', 'meetings'])
            ->when($status !== 'all', fn ($w) => $w->where('status', $status))
            ->when($q !== '', fn ($w) => $w->where('nama_kelas', 'like', "%{$q}%"))
            ->orderByDesc('waktu_mulai')
            ->paginate(Tabel::PER_HALAMAN);

        return response()->json([
            'data' => collect($p->items())->map(fn ($c) => [
                'id' => $c->id,
                'nama' => $c->nama_kelas,
                'status' => $c->status,
                'mentor' => $c->mentor?->name,
                'sekolah' => $c->sekolah?->nama_sekolah,
                'jenjang' => $c->jenjang?->nama_jenjang,
                'siswa' => (int) $c->enrollments_count,
                'pertemuan' => (int) $c->meetings_count,
                'mulai' => $c->waktu_mulai ? Carbon::parse($c->waktu_mulai)->locale('id')->translatedFormat('d M Y') : null,
            ]),
            'meta' => $this->pageMeta($p),
            'statuses' => \App\Models\Course::query()->distinct()->orderBy('status')->pluck('status')->filter()->values(),
        ]);
    }
}
