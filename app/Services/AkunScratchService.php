<?php

namespace App\Services;

use App\Models\StudentScratchCredentials as Akun;
use Illuminate\Support\Facades\DB;

/** Scratch accounts: one per student, the rest is stock. Passwords are never part of a list. */
class AkunScratchService
{
    public const USERNAME = ['string', 'min:3', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/'];

    public const PESAN = [
        'username.required' => 'Username Scratch wajib diisi.', 'username.regex' => 'Username Scratch hanya huruf, angka, "_" dan "-".',
        'username.min' => 'Username Scratch minimal 3 karakter.', 'username.max' => 'Username Scratch maksimal 20 karakter.',
        'password.max' => 'Password maksimal 100 karakter.',
    ];

    public static function profil(?string $username): ?string
    {
        return $username ? 'https://scratch.mit.edu/users/'.rawurlencode($username).'/' : null;
    }

    public static function row(?Akun $a): ?array
    {
        return $a ? ['id' => $a->id, 'username' => $a->scratch_username, 'punyaPassword' => $a->scratch_password !== null, 'profil' => self::profil($a->scratch_username)] : null;
    }

    /** Gives a stock account to a student. The account the student had goes back to stock. */
    public function dariStok(int $userId, int $akunId): Akun
    {
        return DB::transaction(function () use ($userId, $akunId) {
            $a = Akun::lockForUpdate()->findOrFail($akunId);
            abort_if($a->user_id && $a->user_id !== $userId, 409, "Akun {$a->scratch_username} baru saja dipakai siswa lain. Pilih akun lain.");
            Akun::where('user_id', $userId)->where('id', '!=', $a->id)->update(['user_id' => null]);
            $a->update(['user_id' => $userId, 'credentials_updated_at' => now()]);

            return $a;
        });
    }

    /**
     * Sets the username (and password) of a student. A new username without a password clears the
     * old password, because that one belongs to another account.
     */
    public function isi(int $userId, string $username, ?string $password): Akun
    {
        return DB::transaction(function () use ($userId, $username, $password) {
            $lain = Akun::where('scratch_username', $username)->lockForUpdate()->first();
            abort_if($lain && $lain->user_id && $lain->user_id !== $userId, 409, "Username {$username} sudah dipakai siswa lain.");
            abort_if($lain && ! $lain->user_id, 409, "Username {$username} ada di stok akun. Admin dapat memasangkannya lewat pilihan stok.");
            $a = Akun::firstOrNew(['user_id' => $userId]);
            $ganti = $a->scratch_username !== $username;
            $a->fill(['scratch_username' => $username, 'credentials_updated_at' => now()]);
            if ($password || $ganti) {
                $a->scratch_password = $password;
            }
            $a->save();

            return $a;
        });
    }

    public function lepas(int $userId): void
    {
        Akun::where('user_id', $userId)->update(['user_id' => null, 'credentials_updated_at' => now()]);
    }
}
