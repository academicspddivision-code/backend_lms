<?php

namespace App\Http\Controllers\Spa;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Serves the React SPA shell (frontend/) for every /app/* URL.
 * The SPA handles its own page switching; Laravel only provides
 * the session, CSRF token and the current user (window.__LMS__).
 */
class SpaController extends Controller
{
    /** role_id => role key used by the React app */
    public const ROLE_KEYS = [
        1 => 'admin',    // Admin: SPA summary dashboard + links to the Blade admin modules
        2 => 'guru',     // Mentor / Fasilitator
        3 => 'siswa',    // Peserta
        6 => 'sekolah',  // PIC Sekolah
    ];

    public function __invoke(Request $request)
    {
        return view('spa', [
            'boot' => [
                'user' => self::present($request->user()),
                'blade' => [
                    // Roles without React screens keep using the Blade dashboards.
                    'admin' => route('admin.dashboard', [], false),
                    'karyawan' => route('karyawan.dashboard', [], false),
                ],
            ],
        ]);
    }

    /** Shape of the user object the React app works with. */
    public static function present(?User $user): ?array
    {
        if (! $user) {
            return null;
        }

        $user->loadMissing(['sekolah', 'jenjang', 'kelas']);
        $roleId = (int) $user->role_id;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role_id' => $roleId,
            'role' => self::ROLE_KEYS[$roleId] ?? null,
            'role_label' => match ($roleId) {
                1 => 'Admin',
                2 => 'Fasilitator',
                3 => 'Peserta',
                4 => 'Karyawan',
                6 => 'Sekolah',
                default => 'Pengguna',
            },
            'verified' => $user->isVerified(),
            'foto' => $user->foto_diri ? asset('storage/'.$user->foto_diri) : null,
            'sekolah' => $user->sekolah ? ['id' => $user->sekolah->id, 'nama' => $user->sekolah->nama_sekolah] : null,
            'jenjang' => $user->jenjang?->nama_jenjang,
            'kelas' => $user->kelas?->nama,
            // Where to send roles that have no React UI (karyawan). Relative paths:
            // an absolute URL would switch host (localhost vs 127.0.0.1) and lose the session cookie.
            'home' => match ($roleId) {
                4 => route('karyawan.dashboard', [], false),
                default => '/app/dashboard',
            },
        ];
    }
}
