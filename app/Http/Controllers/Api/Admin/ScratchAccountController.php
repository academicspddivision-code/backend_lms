<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\StudentScratchCredentials as Akun;
use App\Models\User;
use App\Services\AkunScratchService;
use App\Support\Tabel;
use App\Support\TabelImpor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Admin: Scratch accounts (stock and assigned). Lists never contain a password; /{id}/password shows one. */
class ScratchAccountController extends Controller
{
    public function __construct(private AkunScratchService $akun) {}

    /** GET /admin/scratch-akun?status=stok|terpakai&q&page */
    public function index(Request $request): JsonResponse
    {
        $f = $request->validate(['status' => 'nullable|in:stok,terpakai', 'q' => 'nullable|string|max:100']);
        $like = '%'.addcslashes(trim($f['q'] ?? ''), '%_\\').'%';
        $p = Akun::with('user:id,name,sekolah_id', 'user.sekolah:id,nama_sekolah')->whereNotNull('scratch_username')
            ->when($f['status'] ?? null, fn ($q, $s) => $s === 'stok' ? $q->stok() : $q->whereNotNull('user_id'))
            ->when($like !== '%%', fn ($q) => $q->where(fn ($w) => $w->where('scratch_username', 'like', $like)->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like))))
            ->orderBy('scratch_username')->paginate(Tabel::PER_HALAMAN);

        return response()->json([
            'data' => collect($p->items())->map(fn ($a) => AkunScratchService::row($a) + ['siswaId' => $a->user_id, 'siswa' => $a->user?->name, 'sekolah' => $a->user?->sekolah?->nama_sekolah]),
            'meta' => ['page' => $p->currentPage(), 'lastPage' => $p->lastPage(), 'total' => $p->total()],
            'ringkasan' => ['stok' => Akun::stok()->count(), 'terpakai' => Akun::whereNotNull('user_id')->count()],
        ]);
    }

    /** POST /admin/scratch-akun {username, password} : one account into the stock */
    public function store(Request $request): JsonResponse
    {
        $d = $request->validate(['username' => ['required', ...AkunScratchService::USERNAME, 'unique:student_scratch_credentials,scratch_username'], 'password' => ['required', 'string', 'max:100']],
            AkunScratchService::PESAN + ['unique' => 'Username ini sudah tercatat.', 'password.required' => 'Password wajib diisi.']);
        Akun::create(['scratch_username' => $d['username'], 'scratch_password' => $d['password']]);

        return response()->json(['ok' => true, 'message' => "Akun {$d['username']} masuk stok."], 201);
    }

    /**
     * POST /admin/scratch-akun/impor {file | teks} : columns username, password[, siswa (ID, NIS or email)].
     * Good rows are stored, the others come back with the reason.
     */
    public function impor(Request $request): JsonResponse
    {
        $request->validate(['teks' => 'nullable|required_without:file|string|max:200000', 'file' => 'nullable|file|max:2048|extensions:csv,txt,xlsx,xls'],
            ['teks.required_without' => 'Tempel data atau pilih file.', 'file.max' => 'File maksimal 2 MB.', 'file.extensions' => 'Gunakan file CSV atau Excel.']);
        $rows = $request->hasFile('file') ? TabelImpor::file($request->file('file')) : TabelImpor::teks((string) $request->input('teks'));
        $k = array_map([TabelImpor::class, 'kunci'], $rows[0] ?? []);
        if (! array_intersect($k, ['username', 'usernamescratch', 'scratchusername'])) {
            array_unshift($rows, ['username', 'password', 'siswa']); // no header row: fixed order
        }
        $data = TabelImpor::bernama($rows, ['username' => ['username', 'usernamescratch', 'scratchusername'], 'password' => ['password', 'passwordscratch', 'scratchpassword', 'katasandi'],
            'siswa' => ['siswa', 'idsiswa', 'idpeserta', 'nis', 'email', 'userid']]);
        $geser = $k === array_map([TabelImpor::class, 'kunci'], $rows[0]) ? 0 : 1;
        $gagal = [];
        $n = 0;
        foreach ($data as $baris => $r) {
            try {
                $n += $this->imporBaris($r) ? 1 : 0;
            } catch (\DomainException $e) {
                $gagal[] = ['baris' => $baris - $geser, 'username' => $r['username'] ?? '', 'alasan' => $e->getMessage()];
            }
        }
        if (! $data) {
            TabelImpor::gagal('Tidak ada baris data.');
        }

        return response()->json(['ok' => $n > 0, 'message' => "{$n} akun diimpor".($gagal ? ', '.count($gagal).' baris dilewati.' : '.'), 'diimpor' => $n, 'gagal' => $gagal]);
    }

    private function imporBaris(array $r): bool
    {
        [$u, $p, $s] = [$r['username'] ?? '', $r['password'] ?? '', $r['siswa'] ?? ''];
        if (! preg_match('/^[A-Za-z0-9_-]{3,20}$/', $u)) {
            throw new \DomainException('Username tidak valid (3–20 huruf, angka, "_" atau "-").');
        }
        if ($p === '' || mb_strlen($p) > 100) {
            throw new \DomainException('Password kosong atau terlalu panjang.');
        }
        $siswa = null;
        if ($s !== '') {
            $cocok = User::where('role_id', 3)->where(fn ($q) => $q->where('nis', $s)->orWhere('email', $s)->when(ctype_digit($s), fn ($x) => $x->orWhere('id', (int) $s)))->limit(2)->pluck('id');
            if ($cocok->count() !== 1) {
                throw new \DomainException($cocok->isEmpty() ? "Siswa \"{$s}\" tidak ditemukan." : "\"{$s}\" cocok dengan lebih dari satu siswa. Gunakan email.");
            }
            $siswa = $cocok[0];
            if (Akun::where('user_id', $siswa)->exists()) {
                throw new \DomainException('Siswa ini sudah punya akun Scratch.');
            }
        }
        if (Akun::where('scratch_username', $u)->exists()) {
            throw new \DomainException('Username sudah tercatat.');
        }
        Akun::create(['scratch_username' => $u, 'scratch_password' => $p, 'user_id' => $siswa]);

        return true;
    }

    /** GET /admin/scratch-akun/{id}/password */
    public function password(int $id): JsonResponse
    {
        return response()->json(['password' => Akun::findOrFail($id)->scratch_password])->header('Cache-Control', 'no-store');
    }

    /** DELETE /admin/scratch-akun/{id} : only from stock */
    public function destroy(int $id): JsonResponse
    {
        DB::transaction(function () use ($id) {
            $a = Akun::lockForUpdate()->findOrFail($id);
            abort_if($a->user_id, 409, 'Akun ini sedang dipakai siswa. Lepaskan dulu dari siswanya.');
            $a->delete();
        });

        return response()->json(['ok' => true, 'message' => 'Akun dihapus dari stok.']);
    }

    /** PUT /admin/siswa/{user}/scratch {mode: manual|stok|lepas, username?, password?, akun_id?} */
    public function pasang(Request $request, int $user): JsonResponse
    {
        User::where('role_id', 3)->findOrFail($user);
        $d = $request->validate(['mode' => 'required|in:manual,stok,lepas', 'username' => ['nullable', 'required_if:mode,manual', ...AkunScratchService::USERNAME],
            'password' => ['nullable', 'string', 'max:100'], 'akun_id' => ['nullable', 'required_if:mode,stok', 'integer']],
            AkunScratchService::PESAN + ['username.required_if' => 'Username Scratch wajib diisi.', 'akun_id.required_if' => 'Pilih akun dari stok.']);
        if ($d['mode'] === 'lepas') {
            $this->akun->lepas($user);

            return response()->json(['ok' => true, 'message' => 'Akun Scratch dikembalikan ke stok.', 'scratch' => null]);
        }
        $a = $d['mode'] === 'stok' ? $this->akun->dariStok($user, $d['akun_id']) : $this->akun->isi($user, $d['username'], $d['password'] ?? null);

        return response()->json(['ok' => true, 'message' => "Akun Scratch {$a->scratch_username} dipasang.", 'scratch' => AkunScratchService::row($a)]);
    }
}
