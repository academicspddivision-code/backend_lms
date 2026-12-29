<?php

namespace App\Http\Controllers\Api\Admin\Resources;

use App\Models\Jenjang;
use App\Models\Kelas;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/** Data Pengguna (users). Same rules as UserController, plus school/level fields. */
class PenggunaResource extends Resource
{
    protected string $model = User::class;

    protected array $search = ['name', 'email', 'nis', 'instansi', 'no_telepon'];

    protected array $with = ['sekolah:id,nama_sekolah', 'jenjang:id,nama_jenjang', 'kelas:id,nama'];

    protected string $orderBy = 'created_at';

    public bool $softDeletes = true;

    public const ROLES = [1 => 'Admin', 2 => 'Mentor', 3 => 'Peserta', 4 => 'Karyawan', 6 => 'Sekolah'];

    protected array $labels = [
        'name' => 'Nama', 'email' => 'Email', 'password' => 'Password', 'role_id' => 'Peran',
        'sekolah_id' => 'Sekolah', 'jenjang_id' => 'Jenjang', 'kelas_id' => 'Kelas',
        'nis' => 'NIS', 'no_telepon' => 'No. WhatsApp', 'instansi' => 'Instansi', 'jenis_kelamin' => 'Jenis kelamin',
    ];

    protected function filter(Builder $q, Request $request): void
    {
        if ($request->filled('role_id')) {
            $q->where('role_id', (int) $request->role_id);
        }
        if ($request->filled('sekolah_id')) {
            $q->where('sekolah_id', (int) $request->sekolah_id);
        }
        if ($request->filled('status')) {
            match ($request->status) {
                'belum_verifikasi' => $q->whereNull('email_verified_at')->whereNull('verified_by_admin_at'),
                'terverifikasi' => $q->where(fn ($w) => $w->whereNotNull('email_verified_at')->orWhereNotNull('verified_by_admin_at')),
                'pending', 'rejected' => $q->where('approval_status', $request->status),
                default => null,
            };
        }
    }

    public function row(Model $u): array
    {
        return [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email_is_placeholder ? '' : $u->email,
            'role_id' => (int) $u->role_id,
            'role' => self::ROLES[(int) $u->role_id] ?? 'Lainnya',
            'sekolah_id' => $u->sekolah_id,
            'sekolah' => $u->sekolah?->nama_sekolah,
            'jenjang_id' => $u->jenjang_id,
            'jenjang' => $u->jenjang?->nama_jenjang,
            'kelas_id' => $u->kelas_id,
            'kelas' => $u->kelas?->nama,
            'nis' => $u->nis,
            'no_telepon' => $u->no_telepon,
            'instansi' => $u->instansi,
            'jenis_kelamin' => $u->jenis_kelamin,
            'terverifikasi' => $u->isVerified(),
            'approval_status' => $u->approval_status ?? 'approved',
            'dibuat' => $this->date($u->created_at),
            'deleted' => (bool) $u->deleted_at,
        ];
    }

    public function rules(?Model $m): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($m?->id)],
            'password' => [$m ? 'nullable' : 'required', 'string', 'min:8'],
            'role_id' => ['required', Rule::in(array_keys(self::ROLES))],
            'sekolah_id' => ['nullable', 'integer', 'exists:sekolah,id'],
            'jenjang_id' => ['nullable', 'integer', 'exists:jenjang,id'],
            'kelas_id' => ['nullable', 'integer', 'exists:kelas,id'],
            'nis' => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9.\/-]+$/'],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'instansi' => ['nullable', 'string', 'max:255'],
            'jenis_kelamin' => ['nullable', Rule::in(['Laki-laki', 'Perempuan'])],
            'terverifikasi' => ['nullable', 'boolean'],
        ];
    }

    public function save(Model $u, array $data, Request $request): void
    {
        $admin = $request->user();
        $creating = ! $u->exists;

        // No email: placeholder address, same convention as UserController@store.
        $email = trim((string) ($data['email'] ?? ''));
        if ($email === '') {
            if ($creating || ! $u->email_is_placeholder) {
                $u->email = 'placeholder_'.uniqid().'@placeholder.local';
            }
            $u->email_is_placeholder = 1;
        } else {
            $u->email = strtolower($email);
            $u->email_is_placeholder = 0;
        }

        foreach (['name', 'role_id', 'sekolah_id', 'jenjang_id', 'kelas_id', 'no_telepon', 'instansi', 'jenis_kelamin'] as $k) {
            $u->{$k} = $data[$k] ?? null;
        }
        if (array_key_exists('nis', $data)) {
            $u->nis = $data['nis'];
        }
        if (! empty($data['password'])) {
            $u->password = Hash::make($data['password']);
        }
        if (! empty($data['terverifikasi']) && ! $u->isVerified()) {
            $u->verified_by_admin_at = now();
            $u->verified_by_admin_id = $admin->id;
        }
        if ($creating) {
            $u->created_by = $admin->id;
            $u->approval_status = 'approved'; // created by an admin
        }
        $u->updated_by = $admin->id;
        $u->save();
    }

    public function deleteBlocker(Model $u): ?string
    {
        if ($u->id === auth()->id()) {
            return 'Anda tidak bisa menghapus akun Anda sendiri.';
        }
        if ((int) $u->role_id === 1 && User::where('role_id', 1)->count() <= 1) {
            return 'Ini satu-satunya akun Admin.';
        }

        return null;
    }

    public function meta(): array
    {
        return [
            'roles' => collect(self::ROLES)->map(fn ($l, $v) => ['value' => $v, 'label' => $l])->values(),
            'sekolah' => self::options(Sekolah::orderBy('nama_sekolah')->get(['id', 'nama_sekolah']), 'nama_sekolah'),
            'jenjang' => self::options(Jenjang::orderBy('id')->get(['id', 'nama_jenjang']), 'nama_jenjang'),
            'kelas' => Kelas::orderBy('id')->get(['id', 'nama', 'id_jenjang'])
                ->map(fn ($k) => ['value' => $k->id, 'label' => $k->nama, 'jenjang_id' => $k->id_jenjang]),
        ];
    }

    public function summary(Request $request): ?array
    {
        return User::selectRaw('role_id, COUNT(*) n')->groupBy('role_id')->pluck('n', 'role_id')
            ->mapWithKeys(fn ($n, $r) => [self::ROLES[$r] ?? "Role {$r}" => $n])->all();
    }
}
