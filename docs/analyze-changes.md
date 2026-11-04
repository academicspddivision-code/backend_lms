# Comprehensive Impact Analysis — Normalisasi Database LMS Anagata

## Daftar Isi
1. [Ringkasan Perubahan Database](#1-ringkasan-perubahan-database)
2. [Dampak pada Backend — Migration](#2-dampak-pada-backend--migration)
3. [Dampak pada Backend — Models](#3-dampak-pada-backend--models)
4. [Dampak pada Backend — Controllers](#4-dampak-pada-backend--controllers)
5. [Dampak pada Backend — Services / Helpers](#5-dampak-pada-backend--services--helpers)
6. [Dampak pada Frontend — Resource Views](#6-dampak-pada-frontend--resource-views)
7. [Dampak Lintas Modul (Cross-Cutting)](#7-dampak-lintas-modul-cross-cutting)
8. [Matrix Ketergantungan (Dependency Matrix)](#8-matrix-ketergantungan)
9. [Rekomendasi Prioritas Migrasi](#9-rekomendasi-prioritas-migrasi)

---

## 1. Ringkasan Perubahan Database

### 1.1 Tabel Baru (Harus Dibuat)
| No | Tabel Baru | Tujuan | Menggantikan |
|----|-----------|--------|-------------|
| 1 | `user_profiles` | Menyimpan data personal & profesional user | Tabel `biodata` + field personal di `users` |
| 2 | `user_documents` | Normalisasi seluruh dokumen user | `foto`, `foto_ktp`, `ijazah`, `sertifikat`, `surat_tugas`, `foto_diri`, `data_ktp`, `data_ttd` di `biodata`/`users` |
| 3 | `user_bank_accounts` | Menyimpan data rekening bank user | `nama_bank`, `nama_pemilik_bank`, `no_rekening` di `biodata` |
| 4 | `course_mentors` | Relasi many-to-many course ↔ mentor | `mentor_id`, `mentor_id_2`, `mentor_id_3` di `courses` |
| 5 | `lesson_media` | Normalisasi media pembelajaran | `video_url1-3`, `file_materi1-5`, `attachment_url1-3` di `lessons` |
| 6 | `payment_methods` | Reference table metode pembayaran | `payment_method` enum di `payments` |
| 7 | `payment_logs` | Audit trail pembayaran | Tidak ada di versi lama |
| 8 | `course_summaries` | Ringkasan course per semester | Tidak ada di versi lama |
| 9 | `kelas_promotion_map` | Mapping kenaikan kelas | Tidak ada di versi lama |
| 10 | `user_roles` | Relasi many-to-many user ↔ role | `role_id` di `users` |

### 1.2 Tabel yang Diubah (Alterasi)
| No | Tabel | Perubahan |
|----|-------|-----------|
| 1 | `users` | **Disederhanakan**: hapus `foto_diri`, `tanggal_lahir`, `tempat_lahir`, `alamat_tempat_tinggal`, `instansi`, `jenjang_id`, `jabatan`, `bidang_pengajaran`, `divisi`, `no_telepon`, `tanggal_bergabung`, `surat_tugas`, `role_id`, `jenis_kelamin`, `pendidikan_terakhir`, `pekerjaan`, `media_sosial`, `sekolah_id`, `kelas_id`, `created_by`, `updated_by`. Tambah: `email_is_placeholder`, `last_login_at`, `is_active`. |
| 2 | `courses` | **Hapus**: `mentor_id`, `mentor_id_2`, `mentor_id_3`, `jumlah_peserta`, `kode_kursus`, `created_by`, `updated_by`, `deleted_by`, `tanggal_mulai`, `tanggal_selesai`, `silabus`, `rpp`. **Tambah**: `jumlah_peserta_max`, `rpp_drive_link`, `silabus_pdf`, `semester_id`. **Ubah**: `kode_unik` (dari `kode_kursus`), `waktu_mulai`/`waktu_akhir` (menyerap `tanggal_mulai`/`tanggal_selesai`). |
| 3 | `enrollments` | **Tambah**: `mentor_id`, `notes`, `tanggal_selesai`. **Ubah status**: `tidak_aktif` + `lulus` + `drop_out`. Hapus relasi langsung ke `jenjang_id`, `sekolah_id`, `kelas_id` (pindah ke `student_semesters`). |
| 4 | `lessons` | **Hapus**: `video_url1`, `video_url2`, `video_url3`, `file_materi1-5`, `attachment_url1-3`. **Tambah**: `pertemuan_id`. |
| 5 | `payments` | **Tambah**: `payment_method_id` (FK ke `payment_methods`). **Ubah status**: tambah `refunded`. **Hapus**: `payment_method` enum. |
| 6 | `scores` | **Ubah foreign key**: `peserta_id` → `user_id`. Tambah index unique `(meeting_id, user_id)`. |
| 7 | `attendances` | **Tambah**: `enrollment_id`, `activity_id`, `recorded_by_user_id`, `longitude`, `latitude`, `ttd_digital`. |
| 8 | `eraport_entries` | **Tambah**: `avg_project_score`, `logic_score`, `logic_predicate`, `creativity_score`, `creativity_predicate`, `mentor_note`, `locked_by`, `locked_at`. Hapus kolom attendance count (computed). |
| 9 | `eraport_batches` | **Tambah**: `reopened_by`, `reopened_at`, `reopen_reason`. |
| 10 | `certificates` | **Tambah**: `activity_id` (FK ke activities). |

### 1.3 Tabel yang Dihapus (Deprecated)
| No | Tabel | Status | Digantikan Oleh |
|----|-------|--------|----------------|
| 1 | `biodata` | **HAPUS** | `user_profiles` + `user_documents` + `user_bank_accounts` |

### 1.4 Perubahan Enum
| Enum Lama | Enum Baru | Perubahan |
|-----------|-----------|-----------|
| `biodata_status_enum` → | `user_status` | Dipindah ke konteks user |
| `payments_payment_method_enum` → | Dihapus (jadi reference table) | Diganti `payment_methods` table |
| `payments_status_enum` | `payment_status` | + `refunded` |
| `enrollments_status_enum` | `enrollment_status` | + `lulus`, `drop_out` |
| `courses_level_enum` | `course_level` | Konsisten lowercase |
| `courses_status_enum` | `course_status` | Konsisten lowercase |
| Nilai enum: `Aktif`/`Nonaktif` | `aktif`/`nonaktif` | **Case change!** Semua nilai lowercase |
| `Hadir`/`Tidak Hadir` | `hadir`/`tidak_hadir` | **Case + underscore change!** |

---

## 2. Dampak pada Backend — Migration

### 2.1 Migration Baru yang Harus Dibuat (Wajib)

#### `create_user_profiles_table.php`
```php
// Pengganti tabel biodata
Schema::create('user_profiles', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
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
// Migrate data: INSERT INTO user_profiles SELECT ... FROM biodata LEFT JOIN users ...
```

#### `create_user_documents_table.php`
```php
// Semua dokumen user dalam satu tabel
Schema::create('user_documents', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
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
// Migrate data: foto_diri → document_type=foto_profil, foto_ktp → document_type=ktp, dll.
```

#### `create_user_bank_accounts_table.php`
```php
Schema::create('user_bank_accounts', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->string('nama_bank');
    $table->string('nama_pemilik');
    $table->string('no_rekening');
    $table->string('cabang')->nullable();
    $table->boolean('is_primary')->default(false);
    $table->boolean('is_active')->default(true);
    $table->timestamps();
    $table->index(['user_id', 'is_primary']);
});
// Migrate data: FROM biodata WHERE nama_bank IS NOT NULL
```

#### `create_course_mentors_table.php`
```php
Schema::create('course_mentors', function (Blueprint $table) {
    $table->id();
    $table->foreignId('course_id')->constrained()->cascadeOnDelete();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->string('role', 50)->default('mentor'); // mentor, co_mentor, assistant
    $table->boolean('is_primary')->default(false);
    $table->timestamp('assigned_at')->useCurrent();
    $table->timestamps();
    $table->unique(['course_id', 'user_id']);
});
// Migrate data: INSERT INTO course_mentors SELECT course_id, mentor_id, 'mentor', true FROM courses WHERE mentor_id IS NOT NULL;
// Kemudian untuk mentor_id_2: INSERT ... role='co_mentor', is_primary=false
// Kemudian untuk mentor_id_3: INSERT ... role='assistant', is_primary=false
```

#### `create_lesson_media_table.php`
```php
Schema::create('lesson_media', function (Blueprint $table) {
    $table->id();
    $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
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
// Migrate data: video_url1-3 → media_type='video', file_materi1-5 → 'file_materi', attachment_url1-3 → 'attachment'
```

#### `create_payment_methods_table.php`
```php
Schema::create('payment_methods', function (Blueprint $table) {
    $table->id();
    $table->string('name', 50)->unique();
    $table->text('description')->nullable();
    $table->boolean('is_active')->default(true);
    $table->timestamps();
});
// Seeder: Credit Card, Bank Transfer, Digital Wallet
```

#### `create_payment_logs_table.php`
```php
Schema::create('payment_logs', function (Blueprint $table) {
    $table->id();
    $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
    $table->string('from_status')->nullable();
    $table->string('to_status');
    $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
    $table->text('notes')->nullable();
    $table->timestamp('created_at')->useCurrent();
});
```

#### `create_course_summaries_table.php`
```php
Schema::create('course_summaries', function (Blueprint $table) {
    $table->id();
    $table->foreignId('semester_id')->constrained('semesters');
    $table->foreignId('course_id')->constrained()->cascadeOnDelete();
    $table->longText('summary_text');
    $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
    $table->datetime('approved_at')->nullable();
    $table->timestamps();
    $table->unique(['semester_id', 'course_id']);
});
```

#### `create_user_roles_table.php`
```php
Schema::create('user_roles', function (Blueprint $table) {
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->foreignId('role_id')->constrained()->cascadeOnDelete();
    $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamp('assigned_at')->useCurrent();
    $table->timestamps();
    $table->unique(['user_id', 'role_id']);
});
// Migrate data: INSERT INTO user_roles (user_id, role_id) SELECT id, role_id FROM users WHERE role_id IS NOT NULL;
```

#### `create_kelas_promotion_map_table.php`
```php
Schema::create('kelas_promotion_map', function (Blueprint $table) {
    $table->foreignId('from_kelas_id')->constrained('kelas')->cascadeOnDelete();
    $table->foreignId('to_kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
    $table->timestamps();
    $table->primary('from_kelas_id');
});
```

#### `create_student_semesters_table.php`
```php
// (Jika belum ada) — untuk tracking akademik historis
Schema::create('student_semesters', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
    $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
    $table->foreignId('sekolah_id')->nullable()->constrained('sekolah')->nullOnDelete();
    $table->foreignId('jenjang_id')->nullable()->constrained('jenjang')->nullOnDelete();
    $table->enum('status', ['aktif', 'tinggal_kelas', 'lulus', 'pindah'])->default('aktif');
    $table->text('note')->nullable();
    $table->timestamps();
    $table->unique(['user_id', 'semester_id']);
});
```

### 2.2 Migration yang Harus Diubah (Alterasi)

#### `users_table` (migration utama)
```php
// Migration: alter_users_table_drop_fields.php
Schema::table('users', function (Blueprint $table) {
    // Hapus field yang dipindah ke user_profiles
    $table->dropColumn([
        'foto_diri', 'tanggal_lahir', 'tempat_lahir', 'alamat_tempat_tinggal',
        'instansi', 'jenjang_id', 'jabatan', 'bidang_pengajaran', 'divisi',
        'no_telepon', 'tanggal_bergabung', 'surat_tugas', 'role_id',
        'jenis_kelamin', 'pendidikan_terakhir', 'pekerjaan', 'media_sosial',
        'sekolah_id', 'kelas_id', 'created_by', 'updated_by'
    ]);
    // Tambah field baru
    $table->boolean('email_is_placeholder')->default(false)->after('email');
    $table->boolean('is_active')->default(true)->after('remember_token');
    $table->timestamp('last_login_at')->nullable()->after('is_active');
});
```

#### `courses_table`
```php
// Migration: alter_courses_table_for_normalization.php
Schema::table('courses', function (Blueprint $table) {
    // Hapus mentor columns
    $table->dropColumn(['mentor_id', 'mentor_id_2', 'mentor_id_3',
                        'created_by', 'updated_by', 'deleted_by',
                        'kode_kursus', 'tanggal_mulai', 'tanggal_selesai',
                        'silabus', 'rpp', 'jumlah_peserta']);
    // Tambah kolom baru
    $table->renameColumn('kode_kursus', 'kode_unik'); // atau tetap gunakan kode_unik yang sudah ada
    $table->integer('jumlah_peserta_max')->default(0)->after('harga');
    $table->string('rpp_drive_link')->nullable()->after('jumlah_peserta_max');
    $table->string('silabus_pdf')->nullable()->after('rpp_drive_link');
    $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete()->after('sekolah_id');
});
```

#### `lessons_table`
```php
// Migration: alter_lessons_table_drop_media_columns.php
Schema::table('lessons', function (Blueprint $table) {
    $table->dropColumn([
        'video_url1', 'video_url2', 'video_url3',
        'file_materi1', 'file_materi2', 'file_materi3', 'file_materi4', 'file_materi5',
        'attachment_url1', 'attachment_url2', 'attachment_url3'
    ]);
    $table->foreignId('pertemuan_id')->nullable()->constrained('meetings')->nullOnDelete()->after('id');
});
```

#### `payments_table`
```php
// Migration: alter_payments_table_add_payment_method_fk.php
Schema::table('payments', function (Blueprint $table) {
    // Hapus kolom enum lama
    $table->dropColumn('payment_method');
    // Tambah FK
    $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete()->after('amount');
    // Tambah notes
    $table->text('notes')->nullable()->after('payment_proof');
});
```

#### `scores_table`
```php
// Migration: alter_scores_table_rename_peserta_id.php
Schema::table('scores', function (Blueprint $table) {
    $table->renameColumn('peserta_id', 'user_id');
    $table->unique(['meeting_id', 'user_id']);
});
```

#### `enrollments_table`
```php
// Migration: alter_enrollments_table_add_fields.php
Schema::table('enrollments', function (Blueprint $table) {
    $table->foreignId('mentor_id')->nullable()->constrained('users')->nullOnDelete()->after('user_id');
    $table->date('tanggal_selesai')->nullable()->after('tanggal_mulai');
    $table->text('notes')->nullable()->after('status');
    // Hapus kolom akademik (pindah ke student_semesters)
    $table->dropForeign(['jenjang_id']); // jika ada
    $table->dropForeign(['sekolah_id']); // jika ada
    $table->dropForeign(['kelas_id']);   // jika ada
    $table->dropColumn(['jenjang_id', 'sekolah_id', 'kelas_id']);
});
```

#### `attendances_table`
```php
// Migration: alter_attendances_table_add_fields.php
Schema::table('attendances', function (Blueprint $table) {
    $table->foreignId('enrollment_id')->nullable()->constrained()->nullOnDelete()->after('user_id');
    $table->foreignId('activity_id')->nullable()->constrained()->nullOnDelete()->after('enrollment_id');
    $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete()->after('activity_id');
    $table->decimal('longitude', 10, 7)->nullable()->after('status');
    $table->decimal('latitude', 10, 7)->nullable()->after('longitude');
    $table->string('ttd_digital')->nullable()->after('file_attache');
});
```

#### `eraport_entries_table`
```php
// Migration: alter_eraport_entries_table_add_scores.php
Schema::table('eraport_entries', function (Blueprint $table) {
    $table->string('platform', 80)->nullable()->after('locked_by');
    $table->string('category', 120)->nullable()->after('platform');
    $table->decimal('avg_project_score', 5, 2)->nullable()->after('category');
    $table->decimal('logic_score', 5, 2)->nullable()->after('avg_project_score');
    $table->string('logic_predicate', 30)->nullable()->after('logic_score');
    $table->decimal('creativity_score', 5, 2)->nullable()->after('logic_predicate');
    $table->string('creativity_predicate', 30)->nullable()->after('creativity_score');
    $table->text('mentor_note')->nullable()->after('creativity_predicate');
    $table->timestamp('locked_at')->nullable()->after('mentor_note');
    $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete()->after('mentor_id');
});
```

#### `certificates_table`
```php
// Migration: alter_certificates_table_add_activity_id.php
Schema::table('certificates', function (Blueprint $table) {
    $table->foreignId('activity_id')->nullable()->constrained()->nullOnDelete()->after('course_id');
});
```

#### `eraport_batches_table`
```php
// Migration: alter_eraport_batches_table_add_reopen_fields.php
Schema::table('eraport_batches', function (Blueprint $table) {
    $table->foreignId('reopened_by')->nullable()->constrained('users')->nullOnDelete()->after('published_by');
    $table->timestamp('reopened_at')->nullable()->after('reopened_by');
    $table->text('reopen_reason')->nullable()->after('reopened_at');
});
```

---

## 3. Dampak pada Backend — Models

### 3.1 Model Baru yang Harus Dibuat

| No | Nama Model | File | Relasi Kunci |
|----|-----------|------|-------------|
| 1 | `UserProfile` | `app/Models/UserProfile.php` | `belongsTo(User)`, `belongsTo(User:verified_by)` |
| 2 | `UserDocument` | `app/Models/UserDocument.php` | `belongsTo(User)`, `belongsTo(User:verified_by)` |
| 3 | `UserBankAccount` | `app/Models/UserBankAccount.php` | `belongsTo(User)` |
| 4 | `CourseMentor` | `app/Models/CourseMentor.php` | `belongsTo(Course)`, `belongsTo(User)` |
| 5 | `LessonMedia` | `app/Models/LessonMedia.php` | `belongsTo(Lesson)` |
| 6 | `PaymentMethod` | `app/Models/PaymentMethod.php` | `hasMany(Payment)` |
| 7 | `PaymentLog` | `app/Models/PaymentLog.php` | `belongsTo(Payment)`, `belongsTo(User:changed_by)` |
| 8 | `CourseSummary` | `app/Models/CourseSummary.php` | `belongsTo(Course)`, `belongsTo(Semester)`, `belongsTo(User:approved_by)` |
| 9 | `UserRole` | `app/Models/UserRole.php` | `belongsTo(User)`, `belongsTo(Role)`, `belongsTo(User:assigned_by)` |
| 10 | `KelasPromotionMap` | `app/Models/KelasPromotionMap.php` | `belongsTo(Kelas:from)`, `belongsTo(Kelas:to)` |
| 11 | `StudentSemester` | `app/Models/StudentSemester.php` | `belongsTo(User)`, `belongsTo(Semester)`, `belongsTo(Kelas)`, `belongsTo(Sekolah)`, `belongsTo(Jenjang)` |

### 3.2 Model yang Harus Diubah (Modifikasi)

#### `User.php` — Perubahan Signifikan
```php
// === YANG DIHAPUS ===

// Hapus fillable fields yang dipindah
protected $fillable = [
    // HAPUS: 'foto_diri', 'tanggal_lahir', 'tempat_lahir', 'alamat_tempat_tinggal',
    //        'instansi', 'jenjang_id', 'jabatan', 'bidang_pengajaran', 'divisi',
    //        'no_telepon', 'tanggal_bergabung', 'surat_tugas', 'role_id',
    //        'created_by', 'updated_by', 'jenis_kelamin', 'pendidikan_terakhir',
    //        'pekerjaan', 'media_sosial', 'sekolah_id', 'kelas_id'
    'name', 'email', 'password', 'email_is_placeholder',
    'email_verified_at', 'remember_token', 'is_active', 'last_login_at'
];

// Hapus relasi role() → ganti dengan roles()
public function role() // HAPUS — diganti many-to-many
{
    return $this->belongsTo(Role::class);
}

// Hapus relasi biodata()
public function biodata() // HAPUS — diganti profile()
{
    return $this->hasOne(Biodata::class, 'id_user');
}

// Hapus relasi jenjang(), kelas(), sekolah() — pindah ke student_semesters
public function jenjang() { ... }  // HAPUS
public function kelas() { ... }    // HAPUS
public function sekolah() { ... }  // HAPUS

// Hapus method getMentors() karena mentor sekarang via course_mentors
public static function getMentors() { ... } // HAPUS (atau refactor)

// === YANG DITAMBAHKAN ===

// Relasi ke profile (pengganti biodata)
public function profile()
{
    return $this->hasOne(UserProfile::class);
}

// Relasi many-to-many ke roles (pengganti role_id)
public function roles()
{
    return $this->belongsToMany(Role::class, 'user_roles')
                ->withPivot('assigned_by', 'assigned_at')
                ->withTimestamps();
}

// Cek role helper
public function hasRole($roleName): bool
{
    return $this->roles()->where('name', $roleName)->exists();
}

// Relasi ke dokumen
public function documents()
{
    return $this->hasMany(UserDocument::class);
}

// Relasi ke bank accounts
public function bankAccounts()
{
    return $this->hasMany(UserBankAccount::class);
}

// Relasi ke course sebagai mentor (via course_mentors)
public function mentorCourses()
{
    return $this->belongsToMany(Course::class, 'course_mentors')
                ->withPivot('role', 'is_primary', 'assigned_at');
}

// Relasi ke student_semesters (tracking akademik historis)
public function studentSemesters()
{
    return $this->hasMany(StudentSemester::class);
}

// Hapus method coursesTaught() → diganti mentorCourses()
public function coursesTaught() // DIREFACTOR
{
    return $this->belongsToMany(Course::class, 'course_mentors');
}

// Refactor mentorCourses() — hapus query manual
public function mentorCourses() // SEBELUMNYA: query manual dengan orWhere
{
    return Course::where(function($query) {
        $query->where('mentor_id', $this->id)
              ->orWhere('mentor_id_2', $this->id)
              ->orWhere('mentor_id_3', $this->id);
    });
}
// MENJADI:
public function mentorCourses()
{
    return $this->belongsToMany(Course::class, 'course_mentors');
}
```

#### `Course.php` — Perubahan Signifikan
```php
// === YANG DIHAPUS ===

// Hapus dari $fillable
protected $fillable = [
    // HAPUS: 'mentor_id', 'mentor_id_2', 'mentor_id_3',
    //        'created_by', 'updated_by', 'deleted_by',
    //        'tanggal_mulai', 'tanggal_selesai', 'silabus', 'rpp',
    //        'kode_kursus' (diganti kode_unik), 'jumlah_peserta' (diganti jumlah_peserta_max)
    'kode_unik', 'nama_kelas', 'deskripsi', 'kategori_id',
    'jenjang_id', 'kelas_id', 'program_id', 'sekolah_id', 'semester_id',
    'level', 'status', 'waktu_mulai', 'waktu_akhir', 'harga',
    'jumlah_peserta_max', 'rpp_drive_link', 'silabus_pdf'
];

// Hapus relasi mentor(), mentor2(), mentor3()
public function mentor() { ... }    // HAPUS
public function mentor2() { ... }   // HAPUS
public function mentor3() { ... }   // HAPUS

// === YANG DITAMBAHKAN ===

// Relasi ke mentors (many-to-many via course_mentors)
public function mentors()
{
    return $this->belongsToMany(User::class, 'course_mentors')
                ->withPivot('role', 'is_primary', 'assigned_at');
}

// Helper untuk mendapatkan primary mentor
public function primaryMentor()
{
    return $this->belongsToMany(User::class, 'course_mentors')
                ->wherePivot('is_primary', true)
                ->wherePivot('role', 'mentor');
}

// Relasi ke course summaries
public function summaries()
{
    return $this->hasMany(CourseSummary::class);
}
```

#### `Lesson.php` — Perubahan Signifikan
```php
// === YANG DIHAPUS ===
protected $fillable = [
    'course_id', 'judul', 'konten', 'pertemuan_ke', 'pertemuan_id',
    // HAPUS: 'video_url1','video_url2','video_url3',
    //        'file_materi1','file_materi2','file_materi3','file_materi4','file_materi5',
    //        'attachment_url1','attachment_url2','attachment_url3'
];

// === YANG DITAMBAHKAN ===
public function media()
{
    return $this->hasMany(LessonMedia::class);
}

// Helper untuk mendapatkan video
public function videos()
{
    return $this->media()->where('media_type', 'video')->orderBy('urutan');
}

// Helper untuk file materi
public function materialFiles()
{
    return $this->media()->where('media_type', 'file_materi')->orderBy('urutan');
}

// Helper untuk attachments
public function attachments()
{
    return $this->media()->where('media_type', 'attachment')->orderBy('urutan');
}
```

#### `Enrollment.php` — Perubahan
```php
// === YANG DITAMBAHKAN ===
protected $fillable = [
    'course_id', 'user_id', 'mentor_id',
    'tanggal_daftar', 'tanggal_mulai', 'tanggal_selesai',
    'status', 'notes'
];

public function mentor()
{
    return $this->belongsTo(User::class, 'mentor_id');
}

// HAPUS relasi ke jenjang, sekolah, kelas (pindah ke student_semesters)
public function jenjang() { ... }  // HAPUS
public function sekolah() { ... }  // HAPUS
public function kelas() { ... }    // HAPUS
```

#### `Score.php` — Perubahan
```php
// === YANG DIUBAH ===
// peserta_id → user_id
public function peserta() // SEBELUMNYA
{
    return $this->belongsTo(User::class, 'peserta_id');
}
// MENJADI:
public function user()
{
    return $this->belongsTo(User::class, 'user_id');
}
// ATAU tetap gunakan peserta() sebagai alias
public function peserta()
{
    return $this->belongsTo(User::class, 'user_id');
}
```

#### `Payment.php` — Perubahan
```php
// === YANG DITAMBAHKAN ===
public function paymentMethod()
{
    return $this->belongsTo(PaymentMethod::class);
}

public function logs()
{
    return $this->hasMany(PaymentLog::class);
}

// === YANG DIHAPUS ===
// Hapus casting/accessor untuk payment_method enum
```

#### `Attendance.php` — Perubahan
```php
// === YANG DITAMBAHKAN ===
public function enrollment()
{
    return $this->belongsTo(Enrollment::class);
}

public function activity()
{
    return $this->belongsTo(Activity::class);
}

public function recorder()
{
    return $this->belongsTo(User::class, 'recorded_by_user_id');
}
```

#### `EraportEntry.php` — Perubahan
```php
// === YANG DITAMBAHKAN ===
protected $fillable = [
    // ... existing fields ...
    'avg_project_score', 'logic_score', 'logic_predicate',
    'creativity_score', 'creativity_predicate', 'mentor_note',
    'locked_by', 'locked_at'
];

public function locker()
{
    return $this->belongsTo(User::class, 'locked_by');
}
```

### 3.3 Model yang Harus Dihapus

| Model | Alasan | Digantikan Oleh |
|-------|--------|----------------|
| `Biodata.php` | Tabel biodata dihapus | `UserProfile.php` + `UserDocument.php` + `UserBankAccount.php` |

---

## 4. Dampak pada Backend — Controllers

### 4.1 Controller yang Terdampak Berat (Overhaul)

#### `CourseController.php` — 21 titik perubahan
| Baris | Method | Perubahan |
|-------|--------|-----------|
| 29 | `index()` | `with(['mentor','mentor2','mentor3'])` → `with(['mentors'])` |
| 80 | `create()` | Data `$mentors` perlu disesuaikan (via `User::whereHas('roles', fn=>fn->where('name','mentor'))`) |
| 100-105 | `store()` | Validasi: `mentor_id` → gunakan `mentor_ids` array + simpan ke `course_mentors` |
| 148 | `edit()` | Sama seperti create |
| 167-204 | `update()` | Validasi `mentor_id_2`/`mentor_id_3` → sync `course_mentors` |
| 221 | `show()` | `with(['mentor','mentor2','mentor3'])` → `with(['mentors'])` |
| 332 | `indexpeserta()` | `with(['mentor'])` → `with(['mentors.primaryMentor']`) |
| 372 | `showPeserta()` | `with(['mentor'])` → `with(['mentors'])` |
| 398-419 | `showLesson()` | Akses lesson media → `$lesson->media` bukan `$lesson->video_url1` |
| 427-449 | `indexMentor()` | `with(['mentor','mentor2','mentor3'])` → `with(['mentors'])`. Filter `where mentor_id` → `whereHas('mentors', fn=>...)` |
| 454 | `showMentor()` | `with(['mentor','mentor2','mentor3'])` → `with(['mentors'])` |
| 457 | Auth check mentor | `$course->mentor_id !== Auth::id() && mentor_id_2 && mentor_id_3` → `!$course->mentors()->where('user_id', Auth::id())->exists()` |
| 511 | `joinWithCodePeserta()` | `$course->mentor_id` → `$course->primaryMentor->first()?->id` |
| 547 | `overview()` | `with(['mentor','mentor2','mentor3'])` → `with(['mentors'])` |
| 560-565 | `showSilabus()` | Auth check mentor → pakai `mentors()` |
| 575-580 | `previewSilabus()` | Auth check mentor → pakai `mentors()` |
| 654 | `listMeetingsForScoring()` | `with(['mentor','mentor2','mentor3'])` → `with(['mentors'])` |

#### `User.php` (Model) — Referensi 'role_id' di banyak tempat
Semua kode yang merefer `$user->role_id` atau `User::where('role_id', 2)` harus diubah:
```php
// SEBELUM:
$user->role_id === 1   // Admin
$user->role_id === 2   // Mentor
$user->role_id === 4   // Karyawan / Peserta? 
User::where('role_id', 2)->get()  // Ambil mentors

// SESUDAH:
$user->hasRole('admin')
$user->hasRole('mentor')
$user->hasRole('karyawan')
User::role('mentor')->get()  // Menggunakan scope role
```

#### `BiodataController.php` — HARUS DIREFACTOR TOTAL atau DIHAPUS
| Method | Perubahan |
|--------|-----------|
| `index()` | `Biodata::all()` → `UserProfile::with('user')->get()`. Field-field biodata → profile |
| `edit($id)` | Form fields: `$biodata->foto` → `$profile->documents()->where('document_type','foto_profil')`. `$biodata->nama_bank` → `$profile->user->bankAccounts` |
| `update(Request, $id)` | Simpan data: `Biodata::update(...)` → `UserProfile::updateOrCreate(...)`. Upload file: simpan ke `UserDocument`. Bank: `UserBankAccount::updateOrCreate(...)` |
| `getKelasByJenjang($jenjangId)` | Tidak berubah (masih relevan) |

#### `LessonController.php` — 6 titik perubahan
| Method | Perubahan |
|--------|-----------|
| `create($courseId)` | Form: hapus field `video_url1-3`, `file_materi1-5`, `attachment_url1-3`. Tambah: dynamic media inputs |
| `store(Request, $courseId)` | Simpan: `Lesson::create(...)` tanpa media → `$lesson->media()->createMany([...])` |
| `edit($courseId, $lessonId)` | Load: `$lesson->media` bukan field individual |
| `update(Request, $courseId, $lessonId)` | Update media: sync/delete existing + create new |
| `show($courseId, $lessonId)` | View: iterasi `$lesson->media` berdasarkan tipe |
| `destroy(...)` | Hapus media files dari storage sebelum hapus record (jika ada) |

#### `ProfileController.php` — Perubahan
| Method | Perubahan |
|--------|-----------|
| `show()` | `$user->biodata` → `$user->profile`. `$user->foto_diri` → `$user->documents()->where('document_type','foto_profil')` |
| `edit()` | Form fields menyesuaikan user_profiles + user_documents + user_bank_accounts |
| `update()` | Save ke user_profiles + user_documents + user_bank_accounts |

### 4.2 Controller yang Terdampak Sedang

#### `AttendanceController.php`
| Perubahan |
|-----------|
| `$request->enrollment_id` (baru) untuk konteks course |
| `$request->activity_id` (baru) untuk konteks non-course |
| `$request->longitude` / `latitude` (baru) |
| `$request->file_ttd` → simpan sebagai `ttd_digital` (baru) |

#### `PaymentController.php` / `InvoiceController.php` / `ReciptController.php`
| Perubahan |
|-----------|
| `payment_method` string → `payment_method_id` (FK ke payment_methods) |
| Tambah logs: `PaymentLog::create(...)` setiap status change |
| Filter by payment method: `$payments->where('payment_method_id', ...)` |

#### `ScoreController.php` / `ScoreReportController.php`
| Perubahan |
|-----------|
| `peserta_id` → `user_id` di query |
| `Score::where('peserta_id', $id)` → `Score::where('user_id', $id)` |
| Relasi score ke user: `score->peserta` → `score->user` |

#### `MentorController.php` / `MentorNoteController.php` / `MentorScoreReportController.php`
| Perubahan |
|-----------|
| Get courses: `Course::where('mentor_id', auth()->id())` → `auth()->user()->mentorCourses` |
| Dashboard metrics: count courses via `course_mentors` bukan `mentor_id` |

#### `PesertaController.php`
| Perubahan |
|-----------|
| Service `DashboardMetricsService` mungkin perlu update query |
| Akses `$user->jenjang_id` / `$user->sekolah_id` → `$user->studentSemesters()->latest()->first()` |

#### `AdminController.php` / `AdminMentorNoteController.php`
| Perubahan |
|-----------|
| Filter role: `$users->where('role_id', ...)` → `$users->whereHas('roles', fn=>...)` |
| Assign role: simpan ke `user_roles` bukan update `role_id` |

#### `KaryawanController.php`
| Perubahan |
|-----------|
| Sama: filter role_id → hasRole() |
| Data karyawan: dari `User` → `User::with('profile')` |

### 4.3 Controller yang Terdampak Ringan

| Controller | Perubahan |
|------------|-----------|
| `JenjangController.php` | Tidak ada perubahan (tabel jenjang tetap) |
| `KelasController.php` | Tidak ada perubahan (tabel kelas tetap) |
| `SekolahController.php` | Tidak ada perubahan (tabel sekolah tetap) |
| `KategoriController.php` | Tidak ada perubahan (tabel kategoris tetap) |
| `ProgramController.php` | Tidak ada perubahan (tabel programs tetap) |
| `MeetingController.php` | Tidak ada perubahan signifikan |
| `AssignmentController.php` | Tidak ada perubahan signifikan |
| `ProjectController.php` | Tidak ada perubahan signifikan |
| `CertificateController.php` | Mungkin tambah filter `activity_id` |
| `ActivityController.php` | Tidak ada perubahan signifikan |
| `FaqController.php` | Tidak ada perubahan |
| `FaqFeedbackController.php` | Tidak ada perubahan |
| `HelpdeskTicketController.php` | Tidak ada perubahan |
| `HelpdeskMessageController.php` | Tidak ada perubahan |
| `ChatLogController.php` | Tidak ada perubahan |
| `SchoolDocumentController.php` | Tidak ada perubahan |
| `EraportVerifyController.php` | Minimal |
| `CekPendaftaranController.php` | Mungkin refer `role_id` → perlu diubah |
| `CekPembayaranPaudController.php` | Mungkin refer payment_method → perlu diubah |
| `ParticipantController.php` | Mungkin refer role_id → perlu diubah |

### 4.4 Controller yang Harus Dibuat Baru

| Controller | Tujuan |
|------------|--------|
| `UserDocumentController.php` | CRUD dokumen user |
| `UserBankAccountController.php` | CRUD rekening bank user |
| `CourseMentorController.php` | Manage mentor assignment ke course |
| `CourseSummaryController.php` | Manage ringkasan course |

---

## 5. Dampak pada Backend — Services / Helpers

### `app/Services/DashboardMetricsService.php`
```php
// Perubahan query:
// SEBELUM:
$user->jenjang_id, $user->sekolah_id, $user->kelas_id
// SESUDAH:
$activeSemester = $user->studentSemesters()->where('status', 'aktif')->latest()->first();
$activeSemester->jenjang_id, $activeSemester->sekolah_id, $activeSemester->kelas_id

// SEBELUM:
Course::where('mentor_id', $userId)
// SESUDAH:
User::find($userId)->mentorCourses()
```

### `app/Helpers/` (custom helpers)
Cek semua helper function yang mungkin merefer:
- `getUserRole($userId)` → `User::find($userId)->roles->pluck('name')`
- `getMentorName($courseId)` → `Course::find($courseId)->primaryMentor->first()?->name`
- `formatPaymentMethod($method)` → `PaymentMethod::find($methodId)->name`
- `getUserDocuments($userId, $type)` → `UserDocument::where('user_id', $userId)->where('document_type', $type)->get()`

---

## 6. Dampak pada Frontend — Resource Views

### 6.1 Views yang Terdampak Berat

#### `resources/views/courses/` — ADMIN COURSE VIEWS
| File | Perubahan |
|------|-----------|
| `index.blade.php` | Loop mentors: `$course->mentor->name`, `$course->mentor2->name`, `$course->mentor3->name` → `@foreach($course->mentors as $mentor) {{ $mentor->name }} (@if($mentor->pivot->is_primary) Mentor Utama @endif)` |
| `create.blade.php` | **Form total diubah**: `select mentor_id`, `mentor_id_2`, `mentor_id_3` → multi-select atau dynamic add mentors. Hapus `tanggal_mulai`, `tanggal_selesai` (pindah ke enrollments). `jumlah_peserta` → `jumlah_peserta_max`. Tambah `semester_id`. `silabus` → `silabus_pdf` (link). `rpp` → `rpp_drive_link` (link). |
| `edit.blade.php` | Sama seperti create.blade.php |
| `form.blade.php` | Partial form: sesuaikan field-field |
| `show.blade.php` | Tampilan mentors: loop `$course->mentors`. Status enrollment: tambah `lulus`/`drop_out`. Tampilan score: `$score->peserta` → `$score->user` |
| `formlesson.blade.php` | **HAPUS** input `video_url1-3`, `file_materi1-5`, `attachment_url1-3`. **GANTI** dengan dynamic media repeater (add/remove media items dengan type selector) |
| `formmeetings.blade.php` | Tidak ada perubahan signifikan |

#### `resources/views/layouts/karyawan/kursus/` — KARYAWAN (APD) COURSE VIEWS
| File | Perubahan |
|------|-----------|
| `index.blade.php` | Sama: loop mentors via `$course->mentors` |
| `create.blade.php` | Sama: form total diubah |
| `edit.blade.php` | Sama |
| `show.blade.php` | Sama: mentors loop, enrollment status, score user |
| `formlesson.blade.php` | Sama: media repeater |

#### `resources/views/peserta/kursus/` — PESERTA COURSE VIEWS
| File | Perubahan |
|------|-----------|
| `index.blade.php` | `$course->mentor->name` → loop `$course->mentors` |
| `show.blade.php` | Akses lesson: `$lesson->video_url1` → `@foreach($lesson->videos as $video)` |
| `showLesson.blade.php` | Tampilan media: iterasi `$lesson->media` berdasarkan tipe. Video player, file download, dll. Link `$lesson->file_materi1` → loop `$lesson->materialFiles` |

#### `resources/views/mentor/kursus/` — MENTOR COURSE VIEWS
| File | Perubahan |
|------|-----------|
| `index.blade.php` | Filter: `$course->mentor_id === auth()->id()` → `auth()->user()->mentorCourses()->exists($course->id)` |
| `show.blade.php` | Loop mentors, akses lesson media |
| `showLesson.blade.php` | Tampilan media lesson |
| `overview.blade.php` | Mentor assignment display |
| `projects.blade.php` | Tidak ada perubahan signifikan |
| `silabus.blade.php` | Tidak ada perubahan signifikan |
| `peserta.blade.php` | Enrollment status: tambah `lulus`, `drop_out` |
| `assignment.blade.php` | Tidak ada perubahan signifikan |
| `score.blade.php` | `$score->peserta` → `$score->user` |

#### `resources/views/biodata/` — BIODATA VIEWS (HARUS DIREFACTOR)
| File | Perubahan |
|------|-----------|
| `index.blade.php` | **Semua field biodata diganti**: `$biodata->foto` → `$user->documents()->where('document_type','foto_profil')->first()?.file_path`. `$biodata->nama_bank` → `$user->bankAccounts->first()?.nama_bank`. `$biodata->data_ktp` → `$user->documents()->where('document_type','ktp')->first()?.file_path`. Dsb. |
| `edit.blade.php` | **Form total diubah**: Upload file → dropdown document_type + file input. Bank account → form bank account reusable. |
| Form fields tambahan: `nip`, `nik`, `tempat_lahir`, `tanggal_lahir`, `jenis_kelamin`, `pendidikan_terakhir`, `pekerjaan`, `media_sosial`, `instansi`, `jabatan`, `divisi`, `bidang_pengajaran` (semua pindah ke user_profiles) |

#### `resources/views/profile/` — PROFILE VIEWS
| File | Perubahan |
|------|-----------|
| `edit.blade.php` | Sama seperti biodata edit: refactor total |
| `show.blade.php` | Tampilan profile: `$user->biodata` → `$user->profile`. Dokumen: `$user->documents` |

### 6.2 Views yang Terdampak Sedang

#### `resources/views/admin/`
| File | Perubahan |
|------|-----------|
| `create.blade.php` | Assign role: `select role_id` → multi-select roles |
| `edit.blade.php` | Sama: role assignment |
| `index.blade.php` | Filter role: `$user->role_id` → `$user->roles->pluck('name')->join(', ')` |

#### `resources/views/payments/` (jika ada)
| Perubahan |
|-----------|
| Display: `$payment->payment_method` → `$payment->paymentMethod->name` |
| Form: select dari `PaymentMethod::all()` bukan hardcode enum |

#### `resources/views/attendance/` (jika ada)
| Perubahan |
|-----------|
| Tambah field: `enrollment_id`, `activity_id`, `longitude`, `latitude`, `ttd_digital` |
| Filter attendance: bisa berdasarkan enrollment atau activity |

#### `resources/views/scores/` (jika ada)
| Perubahan |
|-----------|
| `$score->peserta_id` → `$score->user_id` |
| `$score->peserta->name` → `$score->user->name` |

#### `resources/views/enrollments/` (jika ada)
| Perubahan |
|-----------|
| Form: tambah `mentor_id`, `tanggal_selesai`, `notes` |
| Tampilan: `lulus`, `drop_out` sebagai opsi status |
| Hapus: `jenjang_id`, `sekolah_id`, `kelas_id` |

#### `resources/views/layouts/peserta/`
| File | Perubahan |
|------|-----------|
| `dashboard.blade.php` | Metrics: akses `$user->profile` bukan `$user->biodata` |

### 6.3 Views yang Terdampak Ringan

| View | Perubahan |
|------|-----------|
| `dashboard.blade.php` (root) | Mungkin refer role_id |
| `activities/*.blade.php` | Minimal |
| `certificates/*.blade.php` | Tambah filter activity_id |
| `faqs/*.blade.php` | Tidak ada perubahan |
| `helpdesk/*.blade.php` | Tidak ada perubahan |
| `chat/*.blade.php` | Tidak ada perubahan |
| `auth/*.blade.php` | Tidak ada perubahan |
| `components/*.blade.php` | Tidak ada perubahan |
| `layouts/*.blade.php` | Navigasi: filter role → hasRole() |
| `emails/*.blade.php` | Tidak ada perubahan |

---

## 7. Dampak Lintas Modul (Cross-Cutting)

### 7.1 Perubahan Case Enum (CRITICAL!)
Semua nilai enum berubah dari **Title Case / Mixed Case** menjadi **lowercase_with_underscore**:
```php
// SEBELUM (di kode):
$course->status === 'Aktif'         // courses_status_enum
$attendance->status === 'Hadir'     // attendances_status_enum
$enrollment->status === 'tidak_aktif' // enrollments_status_enum
$payment->status === 'Pending'      // payments_status_enum
$course->level === 'Beginner'       // courses_level_enum

// SESUDAH (di kode):
$course->status === 'aktif'
$attendance->status === 'hadir'
$enrollment->status === 'tidak_aktif'
$payment->status === 'pending'
$course->level === 'beginner'
```
**Ini berdampak pada**:
- Semua validation rules (`in:Aktif,Nonaktif` → `in:aktif,nonaktif`)
- Semua query filter (`where('status', 'Aktif')` → `where('status', 'aktif')`)
- Semua conditional di view (`@if($course->status === 'Aktif')` → `@if($course->status === 'aktif')`)
- Semua enum casts di model

### 7.2 Perubahan Foreign Key `peserta_id` → `user_id`
```php
// SEMUA query yang menggunakan 'peserta_id' harus diubah:
Score::where('peserta_id', $userId)  →  Score::where('user_id', $userId)
$score->peserta                      →  $score->user   (atau $score->peserta sebagai alias)
```
**Berdampak pada**: ScoreController, ScoreReportController, MentorScoreReportController, views score.

### 7.3 Auth & Role Checking
```php
// SEBELUM (tersebar di ~40+ file):
if ($user->role_id === 1) { ... }           // Admin
elseif ($user->role_id === 2) { ... }       // Mentor
elseif ($user->role_id === 4) { ... }       // Karyawan/Peserta

User::where('role_id', 2)->get()            // Get mentors
$user->role->name                           // Get role name

// SESUDAH:
if ($user->hasRole('admin')) { ... }
elseif ($user->hasRole('mentor')) { ... }
elseif ($user->hasRole('karyawan')) { ... }

User::role('mentor')->get()                 // Menggunakan scope
$user->roles->pluck('name')                 // Get all role names
```
**Berdampak pada**: Semua controller (ADMIN, MENTOR, KARYAWAN routing), middleware, policy, views layout.

### 7.4 Lesson Media Access Pattern
```php
// SEBELUM:
$lesson->video_url1, $lesson->video_url2, $lesson->video_url3
$lesson->file_materi1 ... $lesson->file_materi5
$lesson->attachment_url1, $lesson->attachment_url2, $lesson->attachment_url3

// SESUDAH:
$lesson->videos       // Collection of LessonMedia where media_type='video'
$lesson->materialFiles // Collection of LessonMedia where media_type='file_materi'
$lesson->attachments  // Collection of LessonMedia where media_type='attachment'
```
**Berdampak pada**: CourseController (showPeserta, showLesson, showLessonMentor), LessonController, semua view lesson.

### 7.5 Mentor Assignment Pattern
```php
// SEBELUM:
$course->mentor_id      // Primary mentor (single)
$course->mentor_id_2    // Backup mentor 1
$course->mentor_id_3    // Backup mentor 2

// Auth check:
$course->mentor_id === Auth::id() || $course->mentor_id_2 === Auth::id() || $course->mentor_id_3 === Auth::id()

// Get courses for mentor:
Course::where('mentor_id', $userId)->orWhere('mentor_id_2', $userId)->orWhere('mentor_id_3', $userId)

// SESUDAH:
$course->mentors  // Collection of all mentors via course_mentors
$course->primaryMentor  // Single mentor where is_primary=true

// Auth check:
$course->mentors()->where('user_id', Auth::id())->exists()

// Get courses for mentor:
User::find($userId)->mentorCourses()
```
**Berdampak pada**: CourseController (index, show, indexMentor, showMentor, showLessonMentor, overview, listMeetingsForScoring, showSilabus, previewSilabus, joinWithCodePeserta), User model, view course.

### 7.6 User Data Access Pattern
```php
// SEBELUM:
$user->foto_diri
$user->tanggal_lahir
$user->tempat_lahir
$user->alamat_tempat_tinggal
$user->instansi
$user->jenjang_id
$user->sekolah_id
$user->kelas_id
$user->jabatan
$user->divisi
$user->bidang_pengajaran
$user->no_telepon
$user->tanggal_bergabung
$user->surat_tugas
$user->role_id
$user->jenis_kelamin
$user->pendidikan_terakhir
$user->pekerjaan
$user->media_sosial

// SESUDAH:
$user->profile->tempat_lahir
$user->profile->tanggal_lahir
$user->profile->jenis_kelamin
$user->profile->no_telepon
$user->profile->alamat
$user->profile->pendidikan_terakhir
$user->profile->pekerjaan
$user->profile->instansi
$user->profile->jabatan
$user->profile->divisi
$user->profile->bidang_pengajaran
$user->profile->media_sosial
$user->profile->tanggal_bergabung
$user->profile->status  // user_status
$user->profile->nip
$user->profile->nik

// Dokumen:
$user->documents()->where('document_type', 'foto_profil')->first()
$user->documents()->where('document_type', 'ktp')->first()
$user->documents()->where('document_type', 'ijazah')->first()
$user->documents()->where('document_type', 'sertifikat')->first()
$user->documents()->where('document_type', 'ttd')->first()

// Bank accounts:
$user->bankAccounts()->where('is_primary', true)->first()

// Akademik (jenjang, kelas, sekolah):
$user->studentSemesters()->where('status', 'aktif')->latest()->first()
```
**Berdampak pada**: ProfileController, BiodataController, AdminController (create/edit user), semua view profile/biodata/admin.

---

## 8. Matrix Ketergantungan (Dependency Matrix)

### 8.1 Tabel → File yang Terdampak

| Perubahan Tabel | Migration | Model | Controller | View |
|----------------|-----------|-------|------------|------|
| **biodata** → **user_profiles** | `create_user_profiles` | **HAPUS** Biodata, **BUAT** UserProfile, **UBAH** User | **UBAH** ProfileController, BiodataController, AdminController | biodata/index, biodata/edit, profile/index, profile/edit, admin/create, admin/edit |
| **users** (role_id hapus) | `alter_users`, `create_user_roles` | **UBAH** User (roles relasi, hasRole) | **UBAH** Semua controller (role check) | Semua layout (navigasi), admin/index |
| **courses** (mentor hapus) | `create_course_mentors`, `alter_courses` | **UBAH** Course (mentors relasi), **UBAH** User (mentorCourses) | **UBAH** CourseController (10+ method) | courses/*, layouts/karyawan/kursus/*, peserta/kursus/*, mentor/kursus/* |
| **lessons** (media hapus) | `create_lesson_media`, `alter_lessons` | **UBAH** Lesson (media relasi), **BUAT** LessonMedia | **UBAH** LessonController (6 method), CourseController (showLesson) | courses/formlesson, peserta/kursus/showLesson, mentor/kursus/showLesson |
| **payments** (method → FK) | `create_payment_methods`, `create_payment_logs`, `alter_payments` | **UBAH** Payment, **BUAT** PaymentMethod, PaymentLog | **UBAH** PaymentController, InvoiceController, ReciptController | payments/* |
| **scores** (peserta_id → user_id) | `alter_scores` | **UBAH** Score | **UBAH** ScoreController, ScoreReportController, MentorScoreReportController | scores/*, mentor/kursus/score |
| **enrollments** (akademik hapus) | `create_student_semesters`, `alter_enrollments` | **UBAH** Enrollment, **BUAT** StudentSemester | **UBAH** CourseController (addParticipant) | enrollments/* |
| **attendances** (+ fields) | `alter_attendances` | **UBAH** Attendance | **UBAH** AttendanceController, SekolahAttendanceController | attendances/* |
| **eraport_entries** (+ scores) | `alter_eraport_entries` | **UBAH** EraportEntry | **UBAH** EraportController | eraport/* |
| **certificates** (+ activity_id) | `alter_certificates` | **UBAH** Certificate | **UBAH** CertificateController | certificates/* |

### 8.2 Jumlah Perkiraan File yang Terdampak

| Kategori | Jumlah File |
|----------|-------------|
| Migration baru | ~11 file |
| Migration alterasi | ~12 file |
| Model baru | ~11 file |
| Model diubah | ~8 file |
| Model dihapus | ~1 file |
| Controller diubah berat | ~5 file |
| Controller diubah sedang | ~15 file |
| Controller diubah ringan | ~10 file |
| Controller baru | ~4 file |
| Views diubah berat | ~15 file |
| Views diubah sedang | ~10 file |
| Views diubah ringan | ~20+ file |
| Services / Helpers | ~2 file |
| **Total perkiraan** | **~124+ file** |

---

## 9. Rekomendasi Prioritas Migrasi

### Fase 1: Foundation (Minggu 1-2)
**Tujuan**: Semua tabel baru siap, data migrasi dari struktur lama.
1. Buat semua migration baru (11 file)
2. Buat seeder untuk `payment_methods`
3. Buat script migrasi data dari `biodata` → `user_profiles` + `user_documents` + `user_bank_accounts`
4. Buat script migrasi data `role_id` → `user_roles`
5. Buat script migrasi data mentor → `course_mentors`
6. Buat script migrasi data lesson media → `lesson_media`

### Fase 2: Core Models & User System (Minggu 2-3)
**Tujuan**: User system berfungsi dengan struktur baru.
1. Buat model baru (UserProfile, UserDocument, UserBankAccount, UserRole)
2. Hapus model Biodata, sesuaikan User model
3. Buat UserDocumentController, UserBankAccountController
4. Update ProfileController, BioadataController → redirect ke profile system baru
5. Update semua view profile/biodata

### Fase 3: Course Management (Minggu 3-4)
**Tujuan**: Course system dengan mentor many-to-many dan lesson media normal.
1. Buat CourseMentor model
2. Buat LessonMedia model
3. Update Course model, Lesson model
4. Overhaul CourseController (21 titik perubahan)
5. Overhaul LessonController
6. Update semua view course & lesson

### Fase 4: Enrollments, Scores, Payments (Minggu 4-5)
**Tujuan**: Transactional tables menyesuaikan.
1. Update Enrollment model/controller
2. Buat StudentSemester model
3. Update Score model/controller
4. Buat PaymentMethod model, PaymentLog model
5. Update Payment controller/views

### Fase 5: Role System Refactor (Minggu 5-6)
**Tujuan**: Semua role checking menggunakan `hasRole()`.
1. Update User model dengan roles many-to-many
2. Buat global scope/helper untuk role checking
3. Update semua controller (role_id → hasRole)
4. Update semua view layout (navigasi berdasarkan role)
5. Update middleware/ policies

### Fase 6: Polish & Testing (Minggu 6-7)
1. Testing semua fitur CRUD
2. Testing role-based access
3. Testing enum case changes
4. Data integrity validation
5. Performance testing (index optimization)
6. Rollback plan documentation

---

## Lampiran: Checklist Verifikasi Migrasi

### Database
- [ ] Semua tabel baru terbuat
- [ ] Semua foreign keys terdefinisi
- [ ] Semua index terbuat
- [ ] Data berhasil migrasi dari struktur lama
- [ ] Tidak ada data loss
- [ ] Enum values konsisten (lowercase)

### Backend
- [ ] Semua model baru berfungsi
- [ ] Semua relasi model benar
- [ ] Semua controller routing berfungsi
- [ ] Role-based access bekerja dengan `hasRole()`
- [ ] API responses konsisten
- [ ] Tidak ada error 500

### Frontend
- [ ] Semua view menampilkan data benar
- [ ] Form input/output sesuai struktur baru
- [ ] Navigasi per role berfungsi
- [ ] Upload/download dokumen berfungsi
- [ ] Media lesson tampil benar
- [ ] Tidak ada broken links

---

*Dokumen ini dibuat berdasarkan analisis menyeluruh terhadap struktur database lama (`db_lms_anagata`) dan struktur database baru yang sudah dinormalisasi (`db_lms_anagata_normalized`), serta eksplorasi kode backend (Models, Controllers, Views) yang ada di project.*