<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Jenjang;
use App\Models\Kelas;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Public self sign-up for the React SPA (/app/signup).
 *
 * New accounts are stored with approval_status = 'pending' and cannot log in until
 * an admin approves them (AdminApiController@approve). Approval also marks the
 * account as verified (verified_by_admin_at), so no verification email is needed.
 */
class RegisterApiController extends Controller
{
    /** role key from the form => users.role_id */
    public const ROLES = ['siswa' => 3, 'guru' => 2, 'sekolah' => 6];

    /** GET /api/v1/register/options: lists for the sign-up form. */
    public function options(): JsonResponse
    {
        return response()->json([
            'roles' => [
                ['value' => 'siswa', 'label' => 'Siswa'],
                ['value' => 'guru', 'label' => 'Guru / Mentor (Fasilitator)'],
                ['value' => 'sekolah', 'label' => 'Sekolah'],
            ],
            'sekolah' => Sekolah::orderBy('nama_sekolah')->get(['id', 'nama_sekolah', 'jenjang_id'])
                ->map(fn ($s) => ['id' => $s->id, 'nama' => $s->nama_sekolah, 'jenjangId' => $s->jenjang_id]),
            'jenjang' => Jenjang::orderBy('id')->get(['id', 'nama_jenjang'])
                ->map(fn ($j) => ['id' => $j->id, 'nama' => $j->nama_jenjang]),
            'kelas' => Kelas::orderBy('id')->get(['id', 'nama', 'id_jenjang'])
                ->map(fn ($k) => ['id' => $k->id, 'nama' => $k->nama, 'jenjangId' => $k->id_jenjang]),
        ]);
    }

    /** POST /api/v1/register */
    public function register(Request $request): JsonResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'noWhatsapp' => preg_replace('/[\s\-().]/', '', (string) $request->input('noWhatsapp')),
        ]);

        $role = $request->input('role');

        $data = $request->validate([
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'noWhatsapp' => ['required', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            // Siswa
            'sekolahId' => ['nullable', 'integer', Rule::exists('sekolah', 'id')],
            'asalSekolah' => [Rule::requiredIf($role === 'siswa' && ! $request->filled('sekolahId')), 'nullable', 'string', 'max:255'],
            'jenjangId' => [Rule::requiredIf(in_array($role, ['siswa', 'sekolah'], true)), 'nullable', 'integer', Rule::exists('jenjang', 'id')],
            'kelasId' => ['nullable', 'integer', Rule::exists('kelas', 'id')],
            // Guru / Mentor
            'instansi' => ['nullable', 'string', 'max:255'],
            'bidangPengajaran' => [Rule::requiredIf($role === 'guru'), 'nullable', 'string', 'max:255'],
            // Sekolah (PIC)
            'namaSekolah' => [Rule::requiredIf($role === 'sekolah'), 'nullable', 'string', 'max:255'],
            'jabatan' => ['nullable', 'string', 'max:255'],
            'alamatSekolah' => ['nullable', 'string', 'max:500'],
        ], [
            'role.required' => 'Pilih daftar sebagai Siswa, Guru/Mentor, atau Sekolah.',
            'role.in' => 'Pilihan peran tidak valid.',
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 3 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan login atau gunakan email lain.',
            'noWhatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'noWhatsapp.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'password.required' => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.letters' => 'Password harus mengandung huruf.',
            'password.numbers' => 'Password harus mengandung angka.',
            'asalSekolah.required' => 'Pilih sekolah dari daftar atau tulis nama asal sekolah.',
            'jenjangId.required' => 'Pilih jenjang.',
            'bidangPengajaran.required' => 'Bidang pengajaran wajib diisi.',
            'namaSekolah.required' => 'Nama sekolah wajib diisi.',
        ]);

        // A kelas must belong to the chosen jenjang.
        if (! empty($data['kelasId']) && ! empty($data['jenjangId'])
            && ! Kelas::whereKey($data['kelasId'])->where('id_jenjang', $data['jenjangId'])->exists()) {
            return response()->json(['message' => 'Kelas tidak sesuai jenjang.', 'errors' => ['kelasId' => ['Kelas tidak sesuai jenjang yang dipilih.']]], 422);
        }

        $attrs = [
            'name' => trim($data['name']),
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role_id' => self::ROLES[$data['role']],
            'no_telepon' => $data['noWhatsapp'],
            'email_is_placeholder' => 0,
            'approval_status' => 'pending',
        ];

        if ($data['role'] === 'siswa') {
            $sekolah = ! empty($data['sekolahId']) ? Sekolah::find($data['sekolahId']) : null;
            $attrs += [
                // The student is linked to the school only after approval (the admin may change it).
                'instansi' => $sekolah?->nama_sekolah ?? $data['asalSekolah'],
                'jenjang_id' => $data['jenjangId'] ?? null,
                'kelas_id' => $data['kelasId'] ?? null,
            ];
        } elseif ($data['role'] === 'guru') {
            $attrs += [
                'instansi' => $data['instansi'] ?? null,
                'bidang_pengajaran' => $data['bidangPengajaran'],
            ];
        } else {
            $attrs += [
                'instansi' => $data['namaSekolah'],
                'jabatan' => $data['jabatan'] ?? null,
            ];
        }

        // Kept for the admin's review; the live sekolah_id is only set on approval.
        $attrs['registration_data'] = array_filter([
            'role' => $data['role'],
            'sekolahId' => $data['sekolahId'] ?? null,
            'asalSekolah' => $data['asalSekolah'] ?? null,
            'namaSekolah' => $data['namaSekolah'] ?? null,
            'jenjangId' => $data['role'] === 'sekolah' ? ($data['jenjangId'] ?? null) : null,
            'alamatSekolah' => $data['alamatSekolah'] ?? null,
            'source' => 'spa-signup',
            'ip' => $request->ip(),
        ], fn ($v) => $v !== null && $v !== '');

        $user = DB::transaction(fn () => User::create($attrs));

        return response()->json([
            'ok' => true,
            'status' => 'pending',
            'message' => 'Pendaftaran berhasil. Akun Anda menunggu persetujuan (ACC) Admin sebelum bisa dipakai untuk login.',
            'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $data['role']],
        ], 201);
    }
}
