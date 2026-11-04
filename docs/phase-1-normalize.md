# Phase 1: Foundation - Implementasi Normalisasi Database LMS Anagata

Dokumen ini merinci langkah-langkah implementasi lengkap untuk **Fase 1: Foundation** dari proses normalisasi database LMS Anagata, yang berfokus pada persiapan struktur database baru dan migrasi data awal. Implementasi ini mencakup pembuatan migrasi baru, seeder, dan script migrasi data, sesuai dengan panduan di `analyze-changes.md`.

---

## Tujuan Fase 1: Foundation

**Tujuan**: Memastikan semua tabel baru yang dibutuhkan telah dibuat, seeder dasar terisi, dan script migrasi data dari struktur lama ke struktur baru telah disiapkan. Ini adalah fondasi untuk semua perubahan selanjutnya pada model, controller, dan view.

**Item yang harus diselesaikan:**
1.  Buat semua migration baru (11 file)
2.  Buat seeder untuk `payment_methods`
3.  Buat script migrasi data dari `biodata` → `user_profiles` + `user_documents` + `user_bank_accounts`
4.  Buat script migrasi data `role_id` → `user_roles`
5.  Buat script migrasi data mentor → `course_mentors`
6.  Buat script migrasi data lesson media → `lesson_media`

---

## 1. Implementasi Migrasi Tabel Baru (11 File)

Langkah pertama adalah membuat file-file migrasi untuk 11 tabel baru. Setiap file migrasi akan berisi skema tabel sesuai dengan definisi di `analyze-changes.md` dan `db_lms_anagata_normalized.md`.

Untuk membuat file migrasi, jalankan perintah `php artisan make:migration <nama_migrasi>` di terminal.

### 1.1 `create_user_profiles_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('nip', 20)->unique()->nullable();
            $table->string('nik', 20)->unique()->nullable();
            $table->string('nama_lengkap')->nullable();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->enum('jenis_kelamin', ['laki_laki', 'perempuan'])->nullable();
            $table->string('no_telepon', 20)->nullable();
            $table->text('alamat')->nullable();
            $table->string('pendidikan_terakhir', 100)->nullable();
            $table->string('pekerjaan', 100)->nullable();
            $table->string('instansi')->nullable();
            $table->string('jabatan')->nullable();
            $table->string('divisi')->nullable();
            $table->text('bidang_pengajaran')->nullable();
            $table->string('media_sosial')->nullable();
            $table->date('tanggal_bergabung')->nullable();
            $table->enum('status', ['aktif', 'tidak_aktif', 'cuti'])->default('aktif');
            $table->timestamp('verified_by_admin_at')->nullable();
            $table->foreignId('verified_by_admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_profiles');
    }
};
```

### 1.2 `create_user_documents_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database->Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('user_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('document_type', ['ktp','foto_profil','foto_3x4','ttd','ijazah','sertifikat','surat_tugas','transkrip','lainnya']);
            $table->string('file_path');
            $table->string('file_name')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->integer('file_size')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'document_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_documents');
    }
};
```

### 1.3 `create_user_bank_accounts_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate->Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('user_bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('nama_bank');
            $table->string('nama_pemilik');
            $table->string('no_rekening');
            $table->string('cabang')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['user_id', 'is_primary']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_bank_accounts');
    }
};
```

### 1.4 `create_course_mentors_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate->Database\Schema\Blueprint;
use Illuminate->Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('course_mentors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 50)->default('mentor'); // mentor, co_mentor, assistant
            $table->boolean('is_primary')->default(false);
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamps();
            $table->unique(['course_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_mentors');
    }
};
```

### 1.5 `create_lesson_media_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate->Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('lesson_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();
            $table->enum('media_type', ['video', 'file_materi', 'attachment', 'gambar']);
            $table->string('url');
            $table->string('file_name')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->integer('file_size')->nullable();
            $table->string('description')->nullable();
            $table->integer('urutan')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->index(['lesson_id', 'media_type', 'urutan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lesson_media');
    }
};
```

### 1.6 `create_payment_methods_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate->Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
```

### 1.7 `create_payment_logs_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate->Database->Schema\Blueprint;
use Illuminate->Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payment_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_logs');
    }
};
```

### 1.8 `create_course_summaries_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate->Database->Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('course_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained('semesters');
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->longText('summary_text');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->datetime('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['semester_id', 'course_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_summaries');
    }
};
```

### 1.9 `create_user_roles_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate->Database->Schema\Blueprint;
use Illuminate->Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('user_roles', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamps();
            $table->unique(['user_id', 'role_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_roles');
    }
};
```

### 1.10 `create_kelas_promotion_map_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate->Database->Schema\Blueprint;
use Illuminate->Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('kelas_promotion_map', function (Blueprint $table) {
            $table->foreignId('from_kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('to_kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->timestamps();
            $table->primary('from_kelas_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kelas_promotion_map');
    }
};
```

### 1.11 `create_student_semesters_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate->Database->Schema\Blueprint;
use Illuminate->Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('student_semesters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->foreignId('sekolah_id')->nullable()->constrained('sekolah')->nullOnDelete();
            $table->foreignId('jenjang_id')->nullable()->constrained('jenjang')->nullOnDelete();
            $table->enum('status', ['aktif', 'tinggal_kelas', 'lulus', 'pindah'])->default('aktif');
            $table->text('note')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'semester_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_semesters');
    }
};
```

Setelah semua file migrasi ini dibuat, jalankan `php artisan migrate` untuk menerapkan perubahan skema database.

---

## 2. Implementasi Seeder untuk `payment_methods`

Buat file seeder baru `PaymentMethodSeeder.php` menggunakan `php artisan make:seeder PaymentMethodSeeder`.

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PaymentMethodSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('payment_methods')->insert([
            ['name' => 'Credit Card', 'description' => 'Pembayaran via Kartu Kredit/Debit', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Bank Transfer', 'description' => 'Pembayaran via Transfer Bank', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Digital Wallet', 'description' => 'Pembayaran via Dompet Digital', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
```

Tambahkan `PaymentMethodSeeder::class` ke `DatabaseSeeder.php` agar dijalankan bersama.

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // ... existing seeders
        $this->call(PaymentMethodSeeder::class);
    }
}
```

Jalankan seeder: `php artisan db:seed --class=PaymentMethodSeeder` atau `php artisan db:seed` jika sudah ditambahkan ke `DatabaseSeeder`.

---

## 3. Script Migrasi Data `biodata` ke `user_profiles`, `user_documents`, dan `user_bank_accounts`

Untuk migrasi data ini, cara terbaik adalah membuat file migrasi terpisah yang hanya menangani transfer data, bukan perubahan skema. Ini memastikan bahwa tabel baru sudah ada saat script ini dijalankan.

Buat migrasi: `php artisan make:migration migrate_biodata_to_user_related_tables`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate->Database\Schema\Blueprint;
use Illuminate->Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Migrate data from 'biodata' and 'users' to 'user_profiles'
        DB::statement("
            INSERT INTO user_profiles (
                user_id, nip, nik, nama_lengkap, tempat_lahir, tanggal_lahir, jenis_kelamin,
                no_telepon, alamat, pendidikan_terakhir, pekerjaan, instansi, jabatan,
                divisi, bidang_pengajaran, media_sosial, tanggal_bergabung, status,
                verified_by_admin_at, verified_by_admin_id, created_at, updated_at
            )
            SELECT
                u.id, b.nip, b.nik, b.nama_lengkap, b.tempat_lahir, b.tanggal_lahir, u.jenis_kelamin,
                b.no_hp AS no_telepon, b.alamat, u.pendidikan_terakhir, u.pekerjaan, b.instansi, b.jabatan,
                b.divisi, u.bidang_pengajaran, u.media_sosial, b.tanggal_bergabung,
                REPLACE(b.status, ' ', '_') AS status, -- Convert 'tidak aktif' to 'tidak_aktif'
                u.verified_by_admin_at, u.verified_by_admin_id, b.created_at, b.updated_at
            FROM users AS u
            LEFT JOIN biodata AS b ON u.id = b.id_user
            ON DUPLICATE KEY UPDATE
                nip = VALUES(nip), nik = VALUES(nik), nama_lengkap = VALUES(nama_lengkap),
                tempat_lahir = VALUES(tempat_lahir), tanggal_lahir = VALUES(tanggal_lahir),
                jenis_kelamin = VALUES(jenis_kelamin), no_telepon = VALUES(no_telepon),
                alamat = VALUES(alamat), pendidikan_terakhir = VALUES(pendidikan_terakhir),
                pekerjaan = VALUES(pekerjaan), instansi = VALUES(instansi),
                jabatan = VALUES(jabatan), divisi = VALUES(divisi),
                bidang_pengajaran = VALUES(bidang_pengajaran), media_sosial = VALUES(media_sosial),
                tanggal_bergabung = VALUES(tanggal_bergabung), status = VALUES(status),
                verified_by_admin_at = VALUES(verified_by_admin_at), verified_by_admin_id = VALUES(verified_by_admin_id),
                updated_at = VALUES(updated_at);
        ");

        // Migrate data from 'users' and 'biodata' to 'user_documents'
        // This will require multiple inserts for each document type
        $documentsToMigrate = [
            'foto_diri' => 'foto_profil',   // from users
            'foto' => 'foto_profil',        // from biodata
            'data_ktp' => 'ktp',            // from biodata
            'foto_ktp' => 'ktp',            // from biodata (assuming foto_ktp is also ktp)
            'ijazah' => 'ijazah',           // from biodata
            'sertifikat' => 'sertifikat',   // from biodata
            'data_ttd' => 'ttd',            // from biodata
            'surat_tugas' => 'surat_tugas'  // from users
        ];

        foreach ($documentsToMigrate as $oldColumn => $newType) {
            $sourceTable = (in_array($oldColumn, ['foto_diri', 'surat_tugas'])) ? 'users' : 'biodata';
            $joinColumn = ($sourceTable == 'users') ? 'u.id' : 'b.id_user';

            // Laravel's Query Builder might be safer for complex data migration
            // This is a simplified example, a more robust solution would iterate through users/biodata
            // and insert documents one by one using a temporary script or artisan command.
            // For a migration, we might just insert existing paths if not null.
            DB::table($sourceTable)
                ->select(DB::raw("id AS user_id, '$newType' AS document_type, $oldColumn AS file_path, NOW() AS created_at, NOW() AS updated_at"))
                ->whereNotNull($oldColumn)
                ->chunkById(1000, function ($records) use ($newType) {
                    $documents = [];
                    foreach ($records as $record) {
                        // Avoid duplicates if a user has multiple document columns mapping to the same newType
                        // This logic is simplified; a real scenario might need more checks
                        if ($record->file_path && !DB::table('user_documents')->where('user_id', $record->user_id)->where('document_type', $newType)->where('file_path', $record->file_path)->exists()) {
                            $documents[] = [
                                'user_id' => $record->user_id,
                                'document_type' => $newType,
                                'file_path' => $record->file_path,
                                'file_name' => basename($record->file_path), // Simple filename extraction
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        }
                    }
                    if (!empty($documents)) {
                        DB::table('user_documents')->insert($documents);
                    }
                });
        }


        // Migrate data from 'biodata' to 'user_bank_accounts'
        DB::statement("
            INSERT INTO user_bank_accounts (
                user_id, nama_bank, nama_pemilik, no_rekening, is_primary, is_active, created_at, updated_at
            )
            SELECT
                id_user, nama_bank, nama_pemilik_bank, no_rekening, true, true, created_at, updated_at
            FROM biodata
            WHERE nama_bank IS NOT NULL AND nama_pemilik_bank IS NOT NULL AND no_rekening IS NOT NULL
            ON DUPLICATE KEY UPDATE
                nama_bank = VALUES(nama_bank), nama_pemilik = VALUES(nama_pemilik),
                no_rekening = VALUES(no_rekening), updated_at = VALUES(updated_at);
        ");

        // Optionally, remove the old 'biodata' table after successful migration
        // Schema::dropIfExists('biodata');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert actions here if necessary, though data rollbacks are complex
        // For production, a full backup before migration is advised.
        // This is a placeholder for rollback logic, likely involving deleting data
        // from new tables if old tables are to be restored.
        // DB::table('user_profiles')->truncate();
        // DB::table('user_documents')->truncate();
        // DB::table('user_bank_accounts')->truncate();
    }
};
```

**Catatan**: Script migrasi data untuk `user_documents` adalah contoh sederhana. Dalam kasus nyata, Anda perlu menangani detail seperti ekstensi file, ukuran, dan nama asli file, yang mungkin tidak tersedia di kolom lama. Anda mungkin juga perlu memastikan tidak ada duplikasi jika satu user memiliki beberapa kolom dokumen yang kini digabung ke `user_documents`. `chunkById` digunakan untuk menangani dataset besar.

---

## 4. Script Migrasi Data `role_id` ke `user_roles`

Buat migrasi: `php artisan make:migration migrate_user_roles_from_users_table`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate->Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate->Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("
            INSERT IGNORE INTO user_roles (user_id, role_id, assigned_at, created_at, updated_at)
            SELECT
                id AS user_id,
                role_id,
                NOW(),
                NOW(),
                NOW()
            FROM users
            WHERE role_id IS NOT NULL;
        ");
        // Optionally, drop the old role_id column after successful migration
        // Schema::table('users', function (Blueprint $table) {
        //     $table->dropForeign(['role_id']);
        //     $table->dropColumn('role_id');
        // });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // If the role_id column was dropped, it needs to be re-added first
        // Schema::table('users', function (Blueprint $table) {
        //     $table->foreignId('role_id')->nullable()->constrained('roles')->nullOnDelete();
        // });
        DB::table('user_roles')->truncate();
    }
};
```

**Catatan**: `INSERT IGNORE` digunakan untuk menghindari kesalahan jika ada data duplikat yang aneh atau jika `user_roles` sudah ada sebelumnya. Jika kolom `role_id` ingin dihapus dari tabel `users`, ini harus dilakukan di file migrasi `alter_users_table_drop_fields.php` setelah migrasi data ini berhasil.

---

## 5. Script Migrasi Data Mentor ke `course_mentors`

Buat migrasi: `php artisan make:migration migrate_course_mentors_from_courses_table`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate->Database->Schema\Blueprint;
use Illuminate->Support\Facades\Schema;
use Illuminate->Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Migrate primary mentor_id
        DB::statement("
            INSERT IGNORE INTO course_mentors (course_id, user_id, role, is_primary, assigned_at, created_at, updated_at)
            SELECT
                id AS course_id,
                mentor_id AS user_id,
                'mentor' AS role,
                true AS is_primary,
                NOW(),
                NOW(),
                NOW()
            FROM courses
            WHERE mentor_id IS NOT NULL;
        ");

        // Migrate mentor_id_2 (co_mentor)
        DB::statement("
            INSERT IGNORE INTO course_mentors (course_id, user_id, role, is_primary, assigned_at, created_at, updated_at)
            SELECT
                id AS course_id,
                mentor_id_2 AS user_id,
                'co_mentor' AS role,
                false AS is_primary,
                NOW(),
                NOW(),
                NOW()
            FROM courses
            WHERE mentor_id_2 IS NOT NULL;
        ");

        // Migrate mentor_id_3 (assistant)
        DB::statement("
            INSERT IGNORE INTO course_mentors (course_id, user_id, role, is_primary, assigned_at, created_at, updated_at)
            SELECT
                id AS course_id,
                mentor_id_3 AS user_id,
                'assistant' AS role,
                false AS is_primary,
                NOW(),
                NOW(),
                NOW()
            FROM courses
            WHERE mentor_id_3 IS NOT NULL;
        ");

        // Optionally, drop the old mentor_id columns after successful migration
        // Schema::table('courses', function (Blueprint $table) {
        //     $table->dropForeign(['mentor_id']);
        //     $table->dropForeign(['mentor_id_2']);
        //     $table->dropForeign(['mentor_id_3']);
        //     $table->dropColumn(['mentor_id', 'mentor_id_2', 'mentor_id_3']);
        // });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert logic here
        DB::table('course_mentors')->truncate();
    }
};
```

**Catatan**: Sama seperti sebelumnya, penghapusan kolom `mentor_id`, `mentor_id_2`, `mentor_id_3` dari tabel `courses` harus dilakukan di file migrasi `alter_courses_table_for_normalization.php` setelah migrasi data ini.

---

## 6. Script Migrasi Data Lesson Media ke `lesson_media`

Buat migrasi: `php artisan make:migration migrate_lesson_media_from_lessons_table`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate->Database->Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $mediaColumns = [
            'video_url1' => ['type' => 'video', 'urutan' => 1],
            'video_url2' => ['type' => 'video', 'urutan' => 2],
            'video_url3' => ['type' => 'video', 'urutan' => 3],
            'file_materi1' => ['type' => 'file_materi', 'urutan' => 1],
            'file_materi2' => ['type' => 'file_materi', 'urutan' => 2],
            'file_materi3' => ['type' => 'file_materi', 'urutan' => 3],
            'file_materi4' => ['type' => 'file_materi', 'urutan' => 4],
            'file_materi5' => ['type' => 'file_materi', 'urutan' => 5],
            'attachment_url1' => ['type' => 'attachment', 'urutan' => 1],
            'attachment_url2' => ['type' => 'attachment', 'urutan' => 2],
            'attachment_url3' => ['type' => 'attachment', 'urutan' => 3],
        ];

        foreach ($mediaColumns as $oldColumn => $newAttributes) {
            DB::table('lessons')
                ->select(DB::raw("id AS lesson_id, '$newAttributes[type]' AS media_type, '$newAttributes[urutan]' AS urutan, $oldColumn AS url, NOW() AS created_at"))
                ->whereNotNull($oldColumn)
                ->where($oldColumn, '!=', '')
                ->chunkById(1000, function ($records) use ($newAttributes) { // Use $newAttributes here
                    $mediaEntries = [];
                    foreach ($records as $record) {
                        // Basic check to prevent immediate duplicates, more complex logic might be needed
                        if (!DB::table('lesson_media')->where('lesson_id', $record->lesson_id)->where('media_type', $newAttributes['type'])->where('urutan', $newAttributes['urutan'])->exists()) {
                            $mediaEntries[] = [
                                'lesson_id' => $record->lesson_id,
                                'media_type' => $newAttributes['type'],
                                'url' => $record->url,
                                'urutan' => $newAttributes['urutan'],
                                'file_name' => basename($record->url), // Simple filename extraction
                                'created_at' => now(),
                            ];
                        }
                    }
                    if (!empty($mediaEntries)) {
                        DB::table('lesson_media')->insert($mediaEntries);
                    }
                });
        }
        // Optionally, drop the old lesson media columns after successful migration
        // Schema::table('lessons', function (Blueprint $table) {
        //     $table->dropColumn([
        //         'video_url1', 'video_url2', 'video_url3',
        //         'file_materi1', 'file_materi2', 'file_materi3', 'file_materi4', 'file_materi5',
        //         'attachment_url1', 'attachment_url2', 'attachment_url3'
        //     ]);
        // });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('lesson_media')->truncate();
        // If old columns were dropped, you might need to re-add them here (complex rollback)
    }
};
```

**Catatan**: Penghapusan kolom media lama dari tabel `lessons` harus dilakukan di file migrasi `alter_lessons_table_drop_media_columns.php` setelah migrasi data ini. Ini juga merupakan implementasi dasar, pertimbangkan untuk menangani `mime_type` dan `file_size` jika data ini tersedia atau dapat diinferensi.

---

## Langkah Selanjutnya

Setelah semua migrasi tabel baru dibuat dan migrasi data awal disiapkan, Anda dapat menjalankan migrasi secara berurutan:

1.  Jalankan semua migrasi skema tabel baru: `php artisan migrate` (pastikan file migrasi `alter_users_table_drop_fields`, `alter_courses_table_for_normalization`, `alter_lessons_table_drop_media_columns`, `alter_payments_table_add_payment_method_fk`, `alter_scores_table_rename_peserta_id`, `alter_enrollments_table_add_fields`, `alter_attendances_table_add_fields`, `alter_eraport_entries_table_add_scores`, `alter_certificates_table_add_activity_id`, `alter_eraport_batches_table_add_reopen_fields` juga sudah dibuat dan akan dijalankan).
2.  Jalankan seeder untuk `payment_methods`: `php artisan db:seed --class=PaymentMethodSeeder`
3.  Jalankan migrasi data: `php artisan migrate` (ini akan menjalankan migrasi data yang baru dibuat)

Pastikan untuk membuat backup database lengkap sebelum menjalankan operasi migrasi data yang masif ini.