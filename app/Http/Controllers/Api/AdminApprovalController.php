<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sekolah;
use App\Models\User;
use App\Support\Tabel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Admin (role 1) review of self-registered accounts: list with filters, approve (ACC), reject.
 *
 * Only Siswa (3), Mentor (2) and Sekolah (6) accounts are handled here. Reject is limited to
 * pending accounts, so this page can never lock out an existing, already approved user.
 */
class AdminApprovalController extends Controller
{
    private const ROLE_IDS = ['siswa' => 3, 'guru' => 2, 'sekolah' => 6];
    private const ROLE_LABELS = [3 => 'Siswa', 2 => 'Guru / Mentor', 6 => 'Sekolah'];

    /** GET /api/v1/admin/pendaftar?status=pending|approved|rejected|all&role=siswa|guru|sekolah|all&q=&page= */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'approved', 'rejected', 'all'])],
            'role' => ['nullable', Rule::in(['siswa', 'guru', 'sekolah', 'all'])],
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $status = $filters['status'] ?? 'pending';
        $role = $filters['role'] ?? 'all';
        $q = trim($filters['q'] ?? '');

        $base = User::query()
            ->when($role !== 'all', fn ($w) => $w->where('role_id', self::ROLE_IDS[$role]),
                fn ($w) => $w->whereIn('role_id', array_values(self::ROLE_IDS)))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")->orWhere('instansi', 'like', "%{$q}%")));

        $counts = (clone $base)->selectRaw('approval_status s, COUNT(*) n')->groupBy('approval_status')->pluck('n', 's');

        $page = (clone $base)
            ->when($status !== 'all', fn ($w) => $w->where('approval_status', $status))
            ->with(['sekolah:id,nama_sekolah', 'jenjang:id,nama_jenjang', 'kelas:id,nama'])
            // Pending first (oldest request on top = first come, first served), then newest.
            ->orderByRaw("approval_status = 'pending' DESC")
            ->orderByRaw("CASE WHEN approval_status = 'pending' THEN created_at END ASC")
            ->orderByDesc('created_at')
            ->paginate(Tabel::PER_HALAMAN);

        $reviewers = User::whereIn('id', collect($page->items())->pluck('approved_by')->filter()->unique())->pluck('name', 'id');
        $requested = Sekolah::whereIn('id', collect($page->items())->map(fn ($u) => $u->registration_data['sekolahId'] ?? null)->filter()->unique())
            ->pluck('nama_sekolah', 'id');

        return response()->json([
            'data' => collect($page->items())->map(fn (User $u) => $this->present($u, $reviewers, $requested)),
            'meta' => [
                'page' => $page->currentPage(),
                'lastPage' => $page->lastPage(),
                'total' => $page->total(),
                'perPage' => $page->perPage(),
            ],
            'counts' => [
                'pending' => (int) ($counts['pending'] ?? 0),
                'approved' => (int) ($counts['approved'] ?? 0),
                'rejected' => (int) ($counts['rejected'] ?? 0),
            ],
            'filters' => ['status' => $status, 'role' => $role, 'q' => $q],
            'sekolahOptions' => Sekolah::orderBy('nama_sekolah')->get(['id', 'nama_sekolah'])
                ->map(fn ($s) => ['id' => $s->id, 'nama' => $s->nama_sekolah]),
        ]);
    }

    /** POST /api/v1/admin/pendaftar/{user}/approve  { sekolahId?, buatSekolah? } */
    public function approve(Request $request, User $user): JsonResponse
    {
        $this->ensureReviewable($user);
        abort_if($user->approval_status === 'approved', 422, 'Akun ini sudah disetujui.');

        $data = $request->validate([
            'sekolahId' => ['nullable', 'integer', Rule::exists('sekolah', 'id')],
            'buatSekolah' => ['nullable', 'boolean'],
        ]);

        $admin = $request->user();

        DB::transaction(function () use ($user, $data, $admin) {
            $sekolahId = $data['sekolahId'] ?? null;

            if (! $sekolahId && (int) $user->role_id === 3) {
                $sekolahId = $user->registration_data['sekolahId'] ?? null;
            }
            if (! $sekolahId && (int) $user->role_id === 6 && ! empty($data['buatSekolah'])) {
                $nama = trim((string) ($user->registration_data['namaSekolah'] ?? $user->instansi));
                abort_if($nama === '', 422, 'Nama sekolah pendaftar kosong; pilih sekolah yang sudah ada.');
                $reg = $user->registration_data ?? [];
                abort_if(empty($reg['jenjangId']), 422, 'Jenjang sekolah pendaftar tidak diketahui; pilih sekolah yang sudah ada.');
                // sekolah.alamat and sekolah.jenjang_id are NOT NULL in this database.
                $sekolahId = Sekolah::firstOrCreate(
                    ['nama_sekolah' => $nama],
                    ['jenjang_id' => (int) $reg['jenjangId'], 'alamat' => trim((string) ($reg['alamatSekolah'] ?? '')) ?: '-']
                )->id;
            }

            $user->forceFill([
                'approval_status' => 'approved',
                'approval_note' => null,
                'approved_by' => $admin->id,
                'approved_at' => now(),
                // ACC by an admin also counts as verification (no verification email for SPA sign-ups).
                'verified_by_admin_at' => $user->verified_by_admin_at ?? now(),
                'verified_by_admin_id' => $user->verified_by_admin_id ?? $admin->id,
                'tanggal_bergabung' => $user->tanggal_bergabung ?? now()->toDateString(),
                'updated_by' => $admin->id,
            ]);
            // Siswa and Sekolah PIC are linked to a school; mentors are not.
            if ($sekolahId && in_array((int) $user->role_id, [3, 6], true)) {
                $user->sekolah_id = (int) $sekolahId;
            }
            $user->save();
        });

        return response()->json([
            'ok' => true,
            'message' => "Akun {$user->name} disetujui dan sudah bisa login.",
            'user' => $this->present($user->fresh(['sekolah', 'jenjang', 'kelas'])),
        ]);
    }

    /** POST /api/v1/admin/pendaftar/{user}/reject  { alasan? } */
    public function reject(Request $request, User $user): JsonResponse
    {
        $this->ensureReviewable($user);
        abort_unless($user->approval_status === 'pending', 422, 'Hanya pendaftar dengan status menunggu yang bisa ditolak.');

        $data = $request->validate(['alasan' => ['nullable', 'string', 'max:500']]);

        $user->forceFill([
            'approval_status' => 'rejected',
            'approval_note' => trim((string) ($data['alasan'] ?? '')) ?: null,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'updated_by' => $request->user()->id,
        ])->save();

        return response()->json([
            'ok' => true,
            'message' => "Pendaftaran {$user->name} ditolak.",
            'user' => $this->present($user->fresh(['sekolah', 'jenjang', 'kelas'])),
        ]);
    }

    private function ensureReviewable(User $user): void
    {
        abort_unless(in_array((int) $user->role_id, array_values(self::ROLE_IDS), true), 403, 'Akun ini tidak dikelola dari halaman persetujuan.');
    }

    private function present(User $u, $reviewers = null, $requested = null): array
    {
        $reg = $u->registration_data ?? [];
        $reqSekolahId = $reg['sekolahId'] ?? null;
        $reqSekolahNama = $reqSekolahId
            ? ($requested[$reqSekolahId] ?? Sekolah::whereKey($reqSekolahId)->value('nama_sekolah'))
            : null;

        return [
            'id' => $u->id,
            'nama' => $u->name,
            'email' => $u->email,
            'noWhatsapp' => $u->no_telepon,
            'roleId' => (int) $u->role_id,
            'role' => array_search((int) $u->role_id, self::ROLE_IDS, true) ?: null,
            'roleLabel' => self::ROLE_LABELS[(int) $u->role_id] ?? 'Pengguna',
            'status' => $u->approval_status ?? 'approved',
            'tanggalDaftar' => $u->created_at?->locale('id')->translatedFormat('d M Y, H:i'),
            'instansi' => $u->instansi,
            'jenjang' => $u->jenjang?->nama_jenjang,
            'kelas' => $u->kelas?->nama,
            'bidangPengajaran' => $u->bidang_pengajaran,
            'jabatan' => $u->jabatan,
            'sekolahDiminta' => $reqSekolahId ? ['id' => (int) $reqSekolahId, 'nama' => $reqSekolahNama] : null,
            'namaSekolahBaru' => $reg['namaSekolah'] ?? null,
            'alamatSekolahBaru' => $reg['alamatSekolah'] ?? null,
            'jenjangSekolahBaru' => ! empty($reg['jenjangId']) ? \App\Models\Jenjang::whereKey($reg['jenjangId'])->value('nama_jenjang') : null,
            'sekolahTerhubung' => $u->sekolah ? ['id' => $u->sekolah->id, 'nama' => $u->sekolah->nama_sekolah] : null,
            'catatan' => $u->approval_note,
            'diprosesOleh' => $u->approved_by ? ($reviewers[$u->approved_by] ?? User::whereKey($u->approved_by)->value('name')) : null,
            'diprosesPada' => $u->approved_at?->locale('id')->translatedFormat('d M Y, H:i'),
            'sumber' => ($reg['source'] ?? null) === 'spa-signup' ? 'Daftar mandiri (SPA)' : 'Akun lama / dibuat admin',
        ];
    }
}
