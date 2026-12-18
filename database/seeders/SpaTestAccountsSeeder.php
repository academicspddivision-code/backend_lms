<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Three dummy accounts for testing the React dashboard (/app) locally.
 *
 *   php artisan db:seed --class=SpaTestAccountsSeeder
 *
 * Idempotent (updateOrCreate by email). Only creates/updates these three `users`
 * rows: no enrollments, course assignments or other data are touched, because the
 * local database holds real LMS data.
 *
 * Remove them again with:
 *   php artisan tinker --execute="App\Models\User::withTrashed()->where('email','like','%@spa-test.local')->forceDelete();"
 *
 * Do not run this on production.
 */
class SpaTestAccountsSeeder extends Seeder
{
    public const PASSWORD = 'SpaTest123!';

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('Refusing to create test accounts in production.');

            return;
        }

        // Link the school account and the student to an existing school, so the
        // PIC Sekolah dashboard shows that school's (read-only) data.
        $sekolahId = User::where('role_id', 6)->whereNotNull('sekolah_id')->value('sekolah_id');
        $jenjangId = User::where('role_id', 3)->where('sekolah_id', $sekolahId)->value('jenjang_id');

        $accounts = [
            ['email' => 'siswa@spa-test.local', 'name' => 'Siswa Uji SPA', 'role_id' => 3, 'sekolah_id' => $sekolahId, 'jenjang_id' => $jenjangId],
            ['email' => 'mentor@spa-test.local', 'name' => 'Mentor Uji SPA', 'role_id' => 2, 'sekolah_id' => null, 'jenjang_id' => null],
            ['email' => 'sekolah@spa-test.local', 'name' => 'PIC Sekolah Uji SPA', 'role_id' => 6, 'sekolah_id' => $sekolahId, 'jenjang_id' => null],
        ];

        foreach ($accounts as $a) {
            $user = User::withTrashed()->updateOrCreate(
                ['email' => $a['email']],
                $a + [
                    'password' => self::PASSWORD,          // hashed by the model cast
                    'email_verified_at' => now(),
                    'verified_by_admin_at' => now(),
                    'email_is_placeholder' => false,
                ]
            );
            if ($user->trashed()) {
                $user->restore();
            }
            $this->command?->info("{$a['email']}  (role {$a['role_id']})");
        }
        $this->command?->info('Password for all: '.self::PASSWORD);
    }
}
