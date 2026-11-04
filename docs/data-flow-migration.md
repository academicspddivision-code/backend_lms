# Aliran Data, Migrasi, dan Implementasi Backend untuk Normalisasi Database LMS Anagata

## Daftar Isi
1. [Pendahuluan](#1-pendahuluan)
2. [Aliran Data dan Proses Bisnis (Database Utama ke Normalized)](#2-aliran-data-dan-proses-bisnis-database-utama-ke-normalized)
   * 2.1. [Tujuan Normalisasi](#21-tujuan-normalisasi)
   * 2.2. [Perubahan Entitas Utama](#22-perubahan-entitas-utama)
   * 2.3. [Dampak pada Aliran Bisnis](#23-dampak-pada-aliran-bisnis)
3. [Strategi dan Langkah Migrasi Data](#3-strategi-dan-langkah-migrasi-data)
   * 3.1. [Fase 1: Foundation (Persiapan Tabel dan Seeder)](#31-fase-1-foundation-persiapan-tabel-dan-seeder)
   * 3.2. [Fase 2: Core Models & User System (Migrasi Data User)](#32-fase-2-core-models--user-system-migrasi-data-user)
   * 3.3. [Fase 3: Course Management (Migrasi Data Course)](#33-fase-3-course-management-migrasi-data-course)
   * 3.4. [Fase 4: Enrollments, Scores, Payments (Migrasi Data Transaksional)](#34-fase-4-enrollments-scores-payments-migrasi-data-transaksional)
   * 3.5. [Fase 5: Role System Refactor](#35-fase-5-role-system-refactor)
   * 3.6. [Fase 6: Polish & Testing](#36-fase-6-polish--testing)
4. [Implementasi Perubahan pada Backend](#4-implementasi-perubahan-pada-backend)
   * 4.1. [Migration (Struktur Database)](#41-migration-struktur-database)
   * 4.2. [Models (Representasi Data)](#42-models-representasi-data)
   * 4.3. [Controllers (Logika Bisnis)](#43-controllers-logika-bisnis)
   * 4.4. [Services / Helpers (Fungsionalitas Pendukung)](#44-services--helpers-fungsionalitas-pendukung)
   * 4.5. [Views (Tampilan Pengguna)](#45-views-tampilan-pengguna)
5. [Dampak Lintas Modul dan Penyesuaian Global](#5-dampak-lintas-modul-dan-penyesuaian-global)
   * 5.1. [Perubahan Case Enum (CRITICAL!)](#51-perubahan-case-enum-critical)
   * 5.2. [Perubahan Foreign Key `peserta_id` → `user_id`](#52-perubahan-foreign-key-peserta_id--user_id)
   * 5.3. [Auth & Role Checking](#53-auth--role-checking)
   * 5.4. [Lesson Media Access Pattern](#54-lesson-media-access-pattern)
   * 5.5. [Mentor Assignment Pattern](#55-mentor-assignment-pattern)
   * 5.6. [User Data Access Pattern](#56-user-data-access-pattern)
6. [Checklist Verifikasi Migrasi](#6-checklist-verifikasi-migrasi)

---

## 1. Pendahuluan

Dokumen ini merinci bagaimana aliran data dan proses bisnis dari database LMS Anagata yang ada (`db_lms_anagata_main.md`) akan diubah menjadi struktur database yang dinormalisasi (`db_lms_anagata_normalized.md`). Selain itu, dokumen ini akan menjelaskan strategi migrasi data, serta implementasi perubahan pada sisi backend (termasuk migrations, models, controllers, services, dan views) agar sesuai dengan struktur database yang baru. Analisis ini didasarkan pada dokumen `analyze-changes.md` yang telah disediakan.

Tujuan utama dari normalisasi ini adalah meningkatkan integritas data, mengurangi redundansi, meningkatkan efisiensi penyimpanan, dan mempermudah pemeliharaan serta pengembangan fitur di masa mendatang.

## 2. Aliran Data dan Proses Bisnis (Database Utama ke Normalized)

Normalisasi database membawa perubahan fundamental pada bagaimana data disimpan dan diakses, yang secara langsung memengaruhi aliran data dan proses bisnis dalam aplikasi.

### 2.1. Tujuan Normalisasi

*   **Mengurangi Redundansi**: Data seperti informasi pribadi pengguna, dokumen, atau detail bank yang sebelumnya tersebar di tabel `users` dan `biodata` kini akan berada di tabel khusus (`user_profiles`, `user_documents`, `user_bank_accounts`).
*   **Meningkatkan Integritas Data**: Dengan memisahkan data menjadi entitas yang lebih kecil dan terfokus, akan lebih mudah untuk memastikan bahwa data konsisten dan valid. Contohnya, relasi many-to-many untuk mentor (`course_mentors`) mencegah duplikasi data mentor di tabel `courses`.
*   **Fleksibilitas dan Skalabilitas**: Penambahan jenis dokumen baru atau metode pembayaran baru menjadi lebih mudah tanpa perlu mengubah skema tabel utama.
*   **Performa Query yang Lebih Baik**: Meskipun join mungkin diperlukan, query yang terstruktur dengan baik pada tabel yang lebih kecil cenderung lebih cepat dibandingkan query pada tabel besar dengan banyak kolom `nullable` dan redundan.

### 2.2. Perubahan Entitas Utama

Berikut adalah gambaran umum bagaimana entitas utama dan aliran datanya berubah:

*   **Pengelolaan Pengguna (User Management)**:
    *   **Sebelum**: Data personal pengguna (misal `tanggal_lahir`, `alamat`, `foto_diri`) tersebar di tabel `users` dan `biodata`. Relasi `user` ke `role` adalah one-to-one (`role_id` di `users`).
    *   **Sesudah**:
        *   Tabel `biodata` dihapus sepenuhnya.
        *   `users` hanya menyimpan data otentikasi dasar (nama, email, password, dll).
        *   Data personal dan profesional dipindahkan ke tabel `user_profiles` (relasi one-to-one dengan `users`).
        *   Semua dokumen (KTP, ijazah, sertifikat, foto profil, TTD) dinormalisasi ke tabel `user_documents` (relasi one-to-many dengan `users`).
        *   Informasi rekening bank dipindahkan ke `user_bank_accounts` (relasi one-to-many dengan `users`).
        *   `role_id` dihapus dari `users`, diganti dengan tabel pivot `user_roles` untuk relasi many-to-many (satu user bisa punya banyak role, satu role bisa dimiliki banyak user).
        *   Informasi akademik historis (jenjang, kelas, sekolah) dipindahkan dari `users` dan `enrollments` ke `student_semesters`. Ini memungkinkan pelacakan riwayat akademik siswa per semester.

*   **Pengelolaan Kursus (Course Management)**:
    *   **Sebelum**: Mentor diassign ke kursus menggunakan kolom `mentor_id`, `mentor_id_2`, `mentor_id_3` di tabel `courses`, yang menciptakan redundansi dan keterbatasan jumlah mentor. Media pelajaran (video, materi, attachment) juga tersebar sebagai kolom individu (`video_url1-3`, `file_materi1-5`, `attachment_url1-3`) di tabel `lessons`.
    *   **Sesudah**:
        *   Tabel `course_mentors` diperkenalkan sebagai tabel pivot many-to-many antara `courses` dan `users` (sebagai mentor), memungkinkan banyak mentor untuk satu kursus dengan peran (`mentor`, `co_mentor`, `assistant`) yang jelas.
        *   Tabel `lesson_media` diperkenalkan untuk menormalisasi semua media pembelajaran, dengan `media_type` (video, file_materi, attachment, gambar) dan `url` sebagai field utama.
        *   `course_summaries` ditambahkan untuk ringkasan kursus per semester.

*   **Pengelolaan Pembayaran (Payment Management)**:
    *   **Sebelum**: Metode pembayaran disimpan sebagai enum (`payments_payment_method_enum`) di tabel `payments`.
    *   **Sesudah**:
        *   Tabel `payment_methods` diperkenalkan sebagai tabel referensi untuk metode pembayaran.
        *   Tabel `payments` sekarang merujuk ke `payment_methods` melalui `payment_method_id`.
        *   `payment_logs` ditambahkan untuk audit trail perubahan status pembayaran.

*   **Pengelolaan Nilai dan Absensi (Scores & Attendance)**:
    *   `peserta_id` di tabel `scores` diubah menjadi `user_id` untuk konsistensi.
    *   Tabel `attendances` ditambah `enrollment_id` dan `activity_id` untuk konteks yang lebih jelas, serta `longitude`, `latitude`, `ttd_digital` untuk fitur pelacakan absensi yang lebih kaya.

### 2.3. Dampak pada Aliran Bisnis

Perubahan struktur database ini akan memiliki dampak signifikan pada aliran bisnis aplikasi:

*   **Pendaftaran dan Profil Pengguna**: Proses pendaftaran pengguna akan melibatkan pengisian data ke `users` dan `user_profiles`. Pengelolaan dokumen (upload KTP, ijazah, dll) akan terpusat melalui `user_documents`, dan data rekening bank melalui `user_bank_accounts`. Validasi dan verifikasi dokumen akan lebih terstruktur.
*   **Pembuatan dan Pengelolaan Kursus**: Admin/Karyawan saat membuat/mengedit kursus kini dapat mengelola mentor dalam jumlah tak terbatas dengan peran spesifik. Materi pelajaran akan diunggah dan dikelola secara dinamis, memungkinkan berbagai jenis media tanpa batasan kolom.
*   **Enrolment dan Pelacakan Akademik**: Proses pendaftaran peserta ke kursus akan mencatat `enrollment_id`, dan riwayat akademik peserta (jenjang, kelas, sekolah) akan dilacak per semester melalui `student_semesters`, memberikan gambaran historis yang lebih akurat.
*   **Pembayaran**: Pencatatan pembayaran akan lebih fleksibel dengan metode pembayaran yang dapat ditambahkan/dikelola secara terpisah. Setiap perubahan status pembayaran akan diaudit di `payment_logs`.
*   **Laporan dan Analisis**: Data yang lebih terstruktur akan mempermudah pembuatan laporan yang kompleks, seperti riwayat akademik siswa, analisis distribusi mentor per kursus, atau performa media pembelajaran.
*   **Akses dan Otorisasi**: Sistem role yang lebih fleksibel melalui `user_roles` akan memungkinkan penyesuaian hak akses yang lebih granular untuk setiap fitur.

## 3. Strategi dan Langkah Migrasi Data

Migrasi dari database utama ke database normalized adalah proses kritis yang memerlukan perencanaan cermat. Rekomendasi prioritas migrasi yang diuraikan dalam `analyze-changes.md` akan digunakan sebagai panduan.

### 3.1. Fase 1: Foundation (Persiapan Tabel dan Seeder)
**Tujuan**: Semua tabel baru siap, seeder dasar terisi, dan script migrasi awal disiapkan.
*   **Langkah 1**: Buat semua migration baru yang didefinisikan di `analyze-changes.md` (total 11 file). Ini akan mencakup tabel `user_profiles`, `user_documents`, `user_bank_accounts`, `course_mentors`, `lesson_media`, `payment_methods`, `payment_logs`, `course_summaries`, `user_roles`, `kelas_promotion_map`, dan `student_semesters`.
*   **Langkah 2**: Buat seeder untuk tabel `payment_methods` dengan data awal seperti 'Credit Card', 'Bank Transfer', 'Digital Wallet'.
*   **Langkah 3**: Siapkan script migrasi data dari kolom-kolom `biodata` dan `users` lama ke tabel `user_profiles`, `user_documents`, dan `user_bank_accounts` yang baru.
    *   `biodata.id_user` → `user_profiles.user_id`
    *   `biodata.nip`, `biodata.nik`, `biodata.nama_lengkap`, dll. → `user_profiles`
    *   `users.foto_diri`, `biodata.foto`, `biodata.foto_ktp`, `biodata.ijazah`, `biodata.sertifikat`, `biodata.data_ttd` → `user_documents` dengan `document_type` yang sesuai.
    *   `biodata.nama_bank`, `biodata.nama_pemilik_bank`, `biodata.no_rekening` → `user_bank_accounts`.
*   **Langkah 4**: Buat script migrasi data `role_id` dari tabel `users` ke tabel pivot `user_roles`.
    *   `INSERT INTO user_roles (user_id, role_id) SELECT id, role_id FROM users WHERE role_id IS NOT NULL;`
*   **Langkah 5**: Buat script migrasi data mentor dari `courses.mentor_id`, `courses.mentor_id_2`, `courses.mentor_id_3` ke tabel `course_mentors`.
    *   Contoh: `INSERT INTO course_mentors (course_id, user_id, role, is_primary) SELECT id, mentor_id, 'mentor', true FROM courses WHERE mentor_id IS NOT NULL;`
    *   Lakukan hal yang sama untuk `mentor_id_2` (role='co_mentor', is_primary=false) dan `mentor_id_3` (role='assistant', is_primary=false).
*   **Langkah 6**: Buat script migrasi data lesson media dari `lessons.video_url1-3`, `lessons.file_materi1-5`, `lessons.attachment_url1-3` ke tabel `lesson_media`.

### 3.2. Fase 2: Core Models & User System (Migrasi Data User)
**Tujuan**: Sistem pengguna berfungsi dengan struktur baru.
*   **Langkah 1**: Buat Model baru (`UserProfile`, `UserDocument`, `UserBankAccount`, `UserRole`, `StudentSemester`).
*   **Langkah 2**: Hapus Model `Biodata.php`.
*   **Langkah 3**: Sesuaikan Model `User.php` dengan relasi ke `UserProfile`, `UserDocument`, `UserBankAccount`, `UserRole`, dan `StudentSemester`. Hapus field-field yang dipindahkan.
*   **Langkah 4**: Buat Controller baru untuk `UserDocumentController` dan `UserBankAccountController`.
*   **Langkah 5**: Perbarui `ProfileController` dan `BiodataController` untuk menggunakan struktur `UserProfile` dan `UserDocument` yang baru. `BiodataController` bisa di-redirect atau di-refactor total.
*   **Langkah 6**: Perbarui semua view terkait profil dan biodata pengguna.

### 3.3. Fase 3: Course Management (Migrasi Data Course)
**Tujuan**: Sistem pengelolaan kursus dengan mentor many-to-many dan media pelajaran yang dinormalisasi berfungsi.
*   **Langkah 1**: Buat Model `CourseMentor` dan `LessonMedia`.
*   **Langkah 2**: Perbarui Model `Course` dan `Lesson` dengan relasi yang baru (`mentors()` di `Course`, `media()` di `Lesson`).
*   **Langkah 3**: Lakukan overhaul `CourseController` (perubahan di 21 titik yang teridentifikasi) dan `LessonController` (6 titik perubahan).
*   **Langkah 4**: Perbarui semua view terkait kursus dan pelajaran (termasuk form pembuatan/edit kursus, tampilan detail kursus, dan tampilan pelajaran).

### 3.4. Fase 4: Enrollments, Scores, Payments (Migrasi Data Transaksional)
**Tujuan**: Tabel transaksional menyesuaikan dengan struktur baru.
*   **Langkah 1**: Perbarui Model dan Controller `Enrollment` dan `Score`. Pastikan `peserta_id` di `scores` diubah menjadi `user_id`.
*   **Langkah 2**: Buat Model `PaymentMethod` dan `PaymentLog`.
*   **Langkah 3**: Perbarui Controller dan View `PaymentController`, `InvoiceController`, `ReciptController` untuk menggunakan `payment_method_id` dan `payment_logs`.
*   **Langkah 4**: Perbarui `AttendanceController` untuk menggunakan field baru (`enrollment_id`, `activity_id`, `longitude`, `latitude`, `ttd_digital`).

### 3.5. Fase 5: Role System Refactor
**Tujuan**: Semua pengecekan role menggunakan metode `hasRole()` yang baru.
*   **Langkah 1**: Pastikan Model `User` memiliki relasi `roles()` many-to-many dan helper `hasRole()`.
*   **Langkah 2**: Identifikasi dan perbarui semua kode yang merefer `$user->role_id` atau `User::where('role_id', ...)` di semua Controller, Middleware, Policy, dan View untuk menggunakan `$user->hasRole(...)` atau `User::role('...')`.

### 3.6. Fase 6: Polish & Testing
*   **Langkah 1**: Pengujian menyeluruh pada semua fitur CRUD (Create, Read, Update, Delete) di seluruh modul.
*   **Langkah 2**: Pengujian akses berbasis role untuk memastikan otorisasi bekerja dengan benar.
*   **Langkah 3**: Pengujian perubahan case enum di semua validasi, query, dan tampilan.
*   **Langkah 4**: Validasi integritas data setelah migrasi.
*   **Langkah 5**: Pengujian performa, terutama pada query yang melibatkan join antar tabel baru.
*   **Langkah 6**: Dokumentasi rencana rollback jika diperlukan.

## 4. Implementasi Perubahan pada Backend

Bagian ini merinci perubahan kode aktual yang perlu dilakukan di sisi backend Laravel.

### 4.1. Migration (Struktur Database)

Migrasi database akan dibagi menjadi pembuatan tabel baru dan alterasi tabel yang sudah ada.

#### Migration Baru yang Harus Dibuat (Wajib)

Sesuai `analyze-changes.md`, 11 file migrasi baru perlu dibuat. Contoh struktur dasarnya:

*   **`create_user_profiles_table.php`**:
    ```php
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
    ```
*   **`create_user_documents_table.php`**:
    ```php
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
    ```
*   **`create_user_bank_accounts_table.php`**:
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
    ```
*   **`create_course_mentors_table.php`**:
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
    ```
*   **`create_lesson_media_table.php`**:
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
    ```
*   **`create_payment_methods_table.php`**:
    ```php
    Schema::create('payment_methods', function (Blueprint $table) {
        $table->id();
        $table->string('name', 50)->unique();
        $table->text('description')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });
    // Seeder untuk data awal akan diperlukan
    ```
*   **`create_payment_logs_table.php`**:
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
*   **`create_course_summaries_table.php`**:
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
*   **`create_user_roles_table.php`**:
    ```php
    Schema::create('user_roles', function (Blueprint $table) {
        $table->foreignId('user_id')->constrained()->cascadeOnDelete();
        $table->foreignId('role_id')->constrained()->cascadeOnDelete();
        $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
        $table->timestamp('assigned_at')->useCurrent();
        $table->timestamps();
        $table->unique(['user_id', 'role_id']);
    });
    ```
*   **`create_kelas_promotion_map_table.php`**:
    ```php
    Schema::create('kelas_promotion_map', function (Blueprint $table) {
        $table->foreignId('from_kelas_id')->constrained('kelas')->cascadeOnDelete();
        $table->foreignId('to_kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
        $table->timestamps();
        $table->primary('from_kelas_id');
    });
    ```
*   **`create_student_semesters_table.php`**:
    ```php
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

#### Migration yang Harus Diubah (Alterasi)

Beberapa tabel yang sudah ada akan dimodifikasi untuk menghapus kolom redundan atau menambahkan kolom baru yang relevan dengan normalisasi.

*   **`users_table` (misal `alter_users_table_drop_fields.php`)**:
    ```php
    Schema::table('users', function (Blueprint $table) {
        $table->dropColumn([
            'foto_diri', 'tanggal_lahir', 'tempat_lahir', 'alamat_tempat_tinggal',
            'instansi', 'jenjang_id', 'jabatan', 'bidang_pengajaran', 'divisi',
            'no_telepon', 'tanggal_bergabung', 'surat_tugas', 'role_id',
            'jenis_kelamin', 'pendidikan_terakhir', 'pekerjaan', 'media_sosial',
            'sekolah_id', 'kelas_id', 'created_by', 'updated_by'
        ]);
        $table->boolean('email_is_placeholder')->default(false)->after('email');
        $table->boolean('is_active')->default(true)->after('remember_token');
        $table->timestamp('last_login_at')->nullable()->after('is_active');
    });
    ```
*   **`courses_table` (misal `alter_courses_table_for_normalization.php`)**:
    ```php
    Schema::table('courses', function (Blueprint $table) {
        $table->dropColumn([
            'mentor_id', 'mentor_id_2', 'mentor_id_3',
            'created_by', 'updated_by', 'deleted_by',
            'kode_kursus', 'tanggal_mulai', 'tanggal_selesai',
            'silabus', 'rpp', 'jumlah_peserta'
        ]);
        // Pastikan 'kode_unik' sudah ada atau tambahkan jika diperlukan
        // $table->renameColumn('kode_kursus', 'kode_unik'); // Jika perlu rename
        $table->integer('jumlah_peserta_max')->default(0)->after('harga');
        $table->string('rpp_drive_link')->nullable()->after('jumlah_peserta_max');
        $table->string('silabus_pdf')->nullable()->after('rpp_drive_link');
        $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete()->after('sekolah_id');
    });
    ```
*   **`lessons_table` (misal `alter_lessons_table_drop_media_columns.php`)**:
    ```php
    Schema::table('lessons', function (Blueprint $table) {
        $table->dropColumn([
            'video_url1', 'video_url2', 'video_url3',
            'file_materi1', 'file_materi2', 'file_materi3', 'file_materi4', 'file_materi5',
            'attachment_url1', 'attachment_url2', 'attachment_url3'
        ]);
        $table->foreignId('pertemuan_id')->nullable()->constrained('meetings')->nullOnDelete()->after('id');
    });
    ```
*   **`payments_table` (misal `alter_payments_table_add_payment_method_fk.php`)**:
    ```php
    Schema::table('payments', function (Blueprint $table) {
        $table->dropColumn('payment_method'); // Hapus enum lama
        $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete()->after('amount');
        $table->text('notes')->nullable()->after('payment_proof');
    });
    ```
*   **`scores_table` (misal `alter_scores_table_rename_peserta_id.php`)**:
    ```php
    Schema::table('scores', function (Blueprint $table) {
        $table->renameColumn('peserta_id', 'user_id');
        $table->unique(['meeting_id', 'user_id']);
    });
    ```
*   **`enrollments_table` (misal `alter_enrollments_table_add_fields.php`)**:
    ```php
    Schema::table('enrollments', function (Blueprint $table) {
        $table->foreignId('mentor_id')->nullable()->constrained('users')->nullOnDelete()->after('user_id');
        $table->date('tanggal_selesai')->nullable()->after('tanggal_mulai');
        $table->text('notes')->nullable()->after('status');
        // Hapus kolom akademik yang dipindahkan ke student_semesters
        $table->dropForeign(['jenjang_id']); // Jika ada, harus dihapus fk dulu
        $table->dropForeign(['sekolah_id']);
        $table->dropForeign(['kelas_id']);
        $table->dropColumn(['jenjang_id', 'sekolah_id', 'kelas_id']);
    });
    ```
*   **`attendances_table` (misal `alter_attendances_table_add_fields.php`)**:
    ```php
    Schema::table('attendances', function (Blueprint $table) {
        $table->foreignId('enrollment_id')->nullable()->constrained()->nullOnDelete()->after('user_id');
        $table->foreignId('activity_id')->nullable()->constrained()->nullOnDelete()->after('enrollment_id');
        $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete()->after('activity_id');
        $table->decimal('longitude', 10, 7)->nullable()->after('status');
        $table->decimal('latitude', 10, 7)->nullable()->after('longitude');
        $table->string('ttd_digital')->nullable()->after('file_attache');
    });
    ```
*   **`eraport_entries_table` (misal `alter_eraport_entries_table_add_scores.php`)**:
    ```php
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
*   **`certificates_table` (misal `alter_certificates_table_add_activity_id.php`)**:
    ```php
    Schema::table('certificates', function (Blueprint $table) {
        $table->foreignId('activity_id')->nullable()->constrained()->nullOnDelete()->after('course_id');
    });
    ```
*   **`eraport_batches_table` (misal `alter_eraport_batches_table_add_reopen_fields.php`)**:
    ```php
    Schema::table('eraport_batches', function (Blueprint $table) {
        $table->foreignId('reopened_by')->nullable()->constrained('users')->nullOnDelete()->after('published_by');
        $table->timestamp('reopened_at')->nullable()->after('reopened_by');
        $table->text('reopen_reason')->nullable()->after('reopened_at');
    });
    ```

### 4.2. Models (Representasi Data)

#### Model Baru yang Harus Dibuat

*   `app/Models/UserProfile.php`
*   `app/Models/UserDocument.php`
*   `app/Models/UserBankAccount.php`
*   `app/Models/CourseMentor.php`
*   `app/Models/LessonMedia.php`
*   `app/Models/PaymentMethod.php`
*   `app/Models/PaymentLog.php`
*   `app/Models/CourseSummary.php`
*   `app/Models/UserRole.php`
*   `app/Models/KelasPromotionMap.php`
*   `app/Models/StudentSemester.php`

#### Model yang Harus Diubah (Modifikasi)

*   **`User.php`**:
    *   Hapus `fillable` fields yang dipindah ke `UserProfile`.
    *   Hapus relasi `role()`, `biodata()`, `jenjang()`, `kelas()`, `sekolah()`.
    *   Tambahkan relasi `profile()`, `roles()`, `documents()`, `bankAccounts()`, `mentorCourses()`, `studentSemesters()`.
    *   Tambahkan helper `hasRole($roleName)`.
    *   Refactor `coursesTaught()` menjadi `mentorCourses()` (many-to-many).
*   **`Course.php`**:
    *   Hapus `fillable` fields lama (`mentor_id`, `mentor_id_2`, `mentor_id_3`, dll.).
    *   Tambahkan relasi `mentors()` (many-to-many) dan `summaries()`.
    *   Tambahkan helper `primaryMentor()`.
*   **`Lesson.php`**:
    *   Hapus `fillable` fields lama untuk media (`video_url1-3`, `file_materi1-5`, dll.).
    *   Tambahkan relasi `media()` (`hasMany`).
    *   Tambahkan helper `videos()`, `materialFiles()`, `attachments()`.
*   **`Enrollment.php`**:
    *   Tambahkan `fillable` fields baru (`mentor_id`, `tanggal_selesai`, `notes`).
    *   Tambahkan relasi `mentor()`.
    *   Hapus relasi `jenjang()`, `sekolah()`, `kelas()`.
*   **`Score.php`**:
    *   Ubah relasi `peserta()` agar menunjuk ke `user_id` atau ganti nama relasinya menjadi `user()`.
*   **`Payment.php`**:
    *   Tambahkan relasi `paymentMethod()` dan `logs()`.
    *   Hapus casting/accessor untuk enum `payment_method` lama.
*   **`Attendance.php`**:
    *   Tambahkan relasi `enrollment()`, `activity()`, `recorder()`.
*   **`EraportEntry.php`**:
    *   Tambahkan `fillable` fields baru (`avg_project_score`, `logic_score`, dll.).
    *   Tambahkan relasi `locker()`.
*   **`Certificate.php`**:
    *   Tambahkan `fillable` fields baru (`activity_id`).

#### Model yang Harus Dihapus

*   `Biodata.php`

### 4.3. Controllers (Logika Bisnis)

#### Controller yang Terdampak Berat (Overhaul)

*   **`CourseController.php`**: Membutuhkan banyak penyesuaian, terutama pada method `index()`, `create()`, `store()`, `edit()`, `update()`, `show()`, `indexpeserta()`, `showPeserta()`, `showLesson()`, `indexMentor()`, `showMentor()`, `joinWithCodePeserta()`, `overview()`, `showSilabus()`, `previewSilabus()`, dan `listMeetingsForScoring()`. Perubahan utamanya adalah transisi dari `mentor_id` individual ke relasi `mentors` many-to-many, dan akses media pelajaran dari kolom individu ke `$lesson->media`.
*   **`BiodataController.php`**: Harus direfactor total atau dihapus dan digantikan oleh `UserProfileController` dan `UserDocumentController`. Semua logika CRUD akan dipindahkan ke tabel `user_profiles`, `user_documents`, dan `user_bank_accounts`.
*   **`LessonController.php`**: Perubahan signifikan pada `create()`, `store()`, `edit()`, `update()`, `show()` untuk mengelola media pembelajaran melalui tabel `lesson_media`.
*   **`ProfileController.php`**: Akan diubah untuk menggunakan `UserProfile`, `UserDocument`, dan `UserBankAccount` alih-alih `Biodata`.

#### Controller yang Terdampak Sedang

*   **`AttendanceController.php`**: Penambahan input untuk `enrollment_id`, `activity_id`, `longitude`, `latitude`, `ttd_digital`.
*   **`PaymentController.php` / `InvoiceController.php` / `ReciptController.php`**: Perubahan dari `payment_method` string ke `payment_method_id` (FK), penambahan `PaymentLog`.
*   **`ScoreController.php` / `ScoreReportController.php`**: Mengubah referensi `peserta_id` menjadi `user_id`.
*   **`MentorController.php` / `MentorNoteController.php` / `MentorScoreReportController.php`**: Mengakses kursus mentor melalui relasi `mentorCourses()` pada model `User`.
*   **`PesertaController.php`**: Mengakses data akademik historis melalui `User::studentSemesters()`.
*   **`AdminController.php` / `AdminMentorNoteController.php`**: Filter role dan assign role akan menggunakan relasi `user_roles` dan helper `hasRole()`.
*   **`KaryawanController.php`**: Sama seperti `AdminController` terkait role checking dan akses data karyawan.

#### Controller yang Harus Dibuat Baru

*   **`UserDocumentController.php`**: Untuk mengelola CRUD dokumen pengguna.
*   **`UserBankAccountController.php`**: Untuk mengelola CRUD rekening bank pengguna.
*   **`CourseMentorController.php`**: Untuk mengelola penugasan mentor ke kursus.
*   **`CourseSummaryController.php`**: Untuk mengelola ringkasan kursus.

### 4.4. Services / Helpers (Fungsionalitas Pendukung)

*   **`app/Services/DashboardMetricsService.php`**: Query untuk mendapatkan jenjang, sekolah, kelas pengguna akan diubah untuk mengambil dari `studentSemesters()`. Query untuk mendapatkan kursus yang diajar mentor juga akan diubah untuk menggunakan `User::mentorCourses()`.
*   **`app/Helpers/`**: Semua helper function yang merefer `role_id`, `mentor_id`, `video_url`, `file_materi`, `attachment_url`, atau field biodata lama harus diperbarui agar menggunakan struktur data yang dinormalisasi.

### 4.5. Views (Tampilan Pengguna)

Perubahan pada views akan sangat masif karena perubahan struktur data di backend.

#### Views yang Terdampak Berat

*   **`resources/views/courses/` (ADMIN COURSE VIEWS)**:
    *   Looping mentor di `index.blade.php`, `show.blade.php`.
    *   Form `create.blade.php`, `edit.blade.php` akan diubah total untuk manajemen mentor many-to-many, input media dinamis, dan field kursus yang baru.
    *   `formlesson.blade.php` akan mengganti input media statis dengan dynamic media repeater.
*   **`resources/views/layouts/karyawan/kursus/`**, **`resources/views/peserta/kursus/`**, **`resources/views/mentor/kursus/`**: Mengalami perubahan serupa dengan views admin courses.
*   **`resources/views/biodata/`**: Views ini harus direfactor total, menampilkan data dari `UserProfile`, `UserDocument`, `UserBankAccount`. Form upload dokumen akan disatukan.
*   **`resources/views/profile/`**: Mirip dengan views biodata, akan disesuaikan dengan struktur `UserProfile` dan `UserDocument`.

#### Views yang Terdampak Sedang

*   **`resources/views/admin/`**: Form `create.blade.php` dan `edit.blade.php` untuk user akan diubah untuk mengelola role melalui multi-select dan menampilkan role dari relasi `roles()`.
*   **`resources/views/payments/`**: Menampilkan nama metode pembayaran dari `paymentMethod` relasi.
*   **`resources/views/attendance/`**: Penambahan field baru di form dan tampilan.
*   **`resources/views/scores/`**: `$score->peserta_id` diubah menjadi `$score->user_id`.
*   **`resources/views/enrollments/`**: Form dan tampilan akan diperbarui untuk field `mentor_id`, `tanggal_selesai`, `notes`, serta opsi status baru.

#### Views yang Terdampak Ringan

*   `dashboard.blade.php` (root dan layouts): Mungkin memerlukan penyesuaian pada widget atau metrik yang mengambil data dari `user->profile` atau `user->roles`.
*   `layouts/*.blade.php`: Navigasi dan conditional rendering berdasarkan role (`@if(Auth::user()->hasRole('admin'))`) perlu diperbarui.

## 5. Dampak Lintas Modul dan Penyesuaian Global

Beberapa perubahan akan memengaruhi hampir seluruh codebase dan memerlukan perhatian khusus.

### 5.1. Perubahan Case Enum (CRITICAL!)

Semua nilai enum akan diubah dari **Title Case / Mixed Case** menjadi **lowercase_with_underscore**.
*   **Dampak**:
    *   Semua aturan validasi (`in:Aktif,Nonaktif` menjadi `in:aktif,nonaktif`).
    *   Semua query database (`where('status', 'Aktif')` menjadi `where('status', 'aktif')`).
    *   Semua conditional logic di views dan kode PHP (`@if($course->status === 'Aktif')` menjadi `@if($course->status === 'aktif')`).
    *   Enum casts di Model juga harus diperbarui.

### 5.2. Perubahan Foreign Key `peserta_id` → `user_id`

*   **Dampak**: Semua query dan relasi yang sebelumnya menggunakan `peserta_id` (terutama di modul nilai/skor) harus diubah menjadi `user_id`. Ini memengaruhi `ScoreController`, `ScoreReportController`, `MentorScoreReportController`, dan views yang menampilkan skor.

### 5.3. Auth & Role Checking

*   **Dampak**: Hampir semua logika otorisasi yang bergantung pada `$user->role_id` akan diganti dengan `$user->hasRole('role_name')` atau `User::role('role_name')`. Ini akan memengaruhi sekitar 40+ file di controller, middleware, policy, dan views.

### 5.4. Lesson Media Access Pattern

*   **Dampak**: Akses media pembelajaran yang sebelumnya menggunakan kolom individu (`$lesson->video_url1`, `$lesson->file_materi1`, dll.) akan diganti dengan mengakses relasi `media()` pada model `Lesson` dan memfilter berdasarkan `media_type` (contoh: `$lesson->videos`, `$lesson->materialFiles`, `$lesson->attachments`). Ini memengaruhi `CourseController`, `LessonController`, dan semua views pelajaran.

### 5.5. Mentor Assignment Pattern

*   **Dampak**: Logika untuk mendapatkan mentor kursus dan pengecekan otorisasi mentor akan berubah dari `$course->mentor_id` ke relasi many-to-many melalui `course_mentors`. Contoh: `$course->mentors` untuk semua mentor, `$course->primaryMentor` untuk mentor utama. Ini memengaruhi banyak method di `CourseController` dan model `User`, serta views kursus.

### 5.6. User Data Access Pattern

*   **Dampak**: Akses ke data profil pengguna (tanggal lahir, alamat, instansi, dll.) yang sebelumnya langsung dari tabel `users` atau `biodata` akan diarahkan melalui relasi `$user->profile` atau `$user->documents` atau `$user->bankAccounts`. Data akademik historis akan diakses melalui `$user->studentSemesters()`. Ini memengaruhi `ProfileController`, `BiodataController`, `AdminController`, dan semua views terkait profil pengguna.

## 6. Checklist Verifikasi Migrasi

Setelah semua perubahan diimplementasikan, verifikasi menyeluruh sangat penting untuk memastikan sistem berfungsi dengan benar.

### Database
- [ ] Semua tabel baru terbuat
- [ ] Semua foreign keys terdefinisi dengan benar
- [ ] Semua index terbuat sesuai kebutuhan
- [ ] Data berhasil migrasi dari struktur lama ke baru tanpa kehilangan data
- [ ] Tidak ada data loss yang tidak disengaja
- [ ] Enum values konsisten dan menggunakan format lowercase_with_underscore

### Backend
- [ ] Semua model baru berfungsi sesuai relasinya
- [ ] Semua relasi model yang dimodifikasi bekerja dengan benar
- [ ] Semua routing controller berfungsi tanpa error
- [ ] Role-based access bekerja sesuai harapan dengan `hasRole()`
- [ ] API responses konsisten dengan struktur data baru
- [ ] Tidak ada error 500 atau exception lain yang muncul

### Frontend
- [ ] Semua view menampilkan data dengan benar sesuai struktur baru
- [ ] Semua form input/output berfungsi dan sesuai dengan struktur data yang baru
- [ ] Navigasi dan elemen UI yang bergantung pada role berfungsi
- [ ] Upload dan download dokumen berfungsi normal
- [ ] Media pelajaran (video, materi, attachment) tampil dan berfungsi dengan benar
- [ ] Tidak ada broken links atau UI yang rusak

---

Dokumen ini diharapkan menjadi panduan lengkap untuk proses normalisasi database dan adaptasi backend LMS Anagata.