# Aliran Data (Data Flow) & Strategi Migrasi Data: Normalisasi LMS Anagata

Dokumen ini menjelaskan aliran data bisnis (business flow) dari database utama (`db_lms_anagata_main.md`) menuju database yang dinormalisasi (`db_lms_anagata_normalized.md`), strategi migrasi data, serta implementasi perubahan pada sisi backend.

---

## Daftar Isi
1.  [Pendahuluan](#1-pendahuluan)
2.  [Gambaran Umum Perubahan Database](#2-gambaran-umum-perubahan-database)
3.  [Aliran Data Bisnis (Business Flow) Setelah Normalisasi](#3-aliran-data-bisnis-business-flow-setelah-normalisasi)
    *   [3.1. Manajemen User & Profil](#31-manajemen-user--profil)
    *   [3.2. Manajemen Kursus & Mentor](#32-manajemen-kursus--mentor)
    *   [3.3. Manajemen Materi Pelajaran](#33-manajemen-materi-pelajaran)
    *   [3.4. Pendaftaran Kursus (Enrollment) & Akademik](#34-pendaftaran-kursus-enrollment--akademik)
    *   [3.5. Pembayaran](#35-pembayaran)
    *   [3.6. Penilaian & Rapor](#36-penilaian--rapor)
    *   [3.7. Absensi](#37-absensi)
    *   [3.8. Dokumen User](#38-dokumen-user)
    *   [3.9. Peran User (Roles)](#39-peran-user-roles)
4.  [Strategi Migrasi Data](#4-strategi-migrasi-data)
    *   [4.1. Filosofi Migrasi](#41-filosofi-migrasi)
    *   [4.2. Tahapan Migrasi](#42-tahapan-migrasi)
    *   [4.3. Prosedur Migrasi](#43-prosedur-migrasi)
    *   [4.4. Checklist Pra-Migrasi](#44-checklist-pra-migrasi)
5.  [Implementasi Perubahan pada Backend](#5-implementasi-perubahan-pada-backend)
    *   [5.1. Migrasi Database](#51-migrasi-database)
    *   [5.2. Pembaruan Models](#52-pembaruan-models)
    *   [5.3. Pembaruan Controllers](#53-pembaruan-controllers)
    *   [5.4. Pembaruan Services / Helpers](#54-pembaruan-services--helpers)
    *   [5.5. Pembaruan Views (Frontend)](#55-pembaruan-views-frontend)
    *   [5.6. Perubahan Cross-Cutting](#56-perubahan-cross-cutting)
6.  [Studi Kasus: Migrasi Aliran Data dari Database Utama ke Normalized](#6-studi-kasus-migrasi-aliran-data-dari-database-utama-ke-normalized)
    *   [6.1. User Registration & Profile Update](#61-user-registration--profile-update)
    *   [6.2. Course Creation & Mentor Assignment](#62-course-creation--mentor-assignment)
    *   [6.3. Lesson Management](#63-lesson-management)
    *   [6.4. Payment Processing](#64-payment-processing)

---

## 1. Pendahuluan

Dokumen ini merupakan tindak lanjut dari `analyze-changes.md` yang merinci dampak normalisasi database LMS Anagata. Tujuan utama normalisasi adalah meningkatkan integritas data, mengurangi redundansi, dan memperbaiki skalabilitas sistem. Perubahan ini berdampak signifikan pada struktur database, aliran data, dan implementasi backend secara keseluruhan.

---

## 2. Gambaran Umum Perubahan Database

Normalisasi mengubah beberapa aspek kunci:

*   **Pemisahan Entitas**: Informasi user yang sebelumnya tersebar di `users` dan `biodata` kini dipisahkan secara logis menjadi `users` (otentikasi), `user_profiles` (profil personal/profesional), `user_documents` (dokumen pendukung), dan `user_bank_accounts` (rekening bank).
*   **Relasi Many-to-Many**: Relasi mentor-kursus yang sebelumnya menggunakan kolom berulang (`mentor_id`, `mentor_id_2`, `mentor_id_3`) dinormalisasi menjadi tabel pivot `course_mentors`. Demikian pula, `role_id` di `users` kini menjadi tabel pivot `user_roles`.
*   **Normalisasi Media**: Materi pelajaran (`lessons`) yang memiliki banyak kolom `video_url`, `file_materi`, `attachment_url` kini dinormalisasi ke tabel `lesson_media`.
*   **Reference Tables**: `payment_method` yang sebelumnya enum kini menjadi tabel referensi `payment_methods` untuk fleksibilitas.
*   **Tracking Akademik Historis**: Penambahan `student_semesters` untuk melacak riwayat jenjang, kelas, dan sekolah user per semester, menggantikan kolom serupa di `users` dan `enrollments`.
*   **Audit Trail**: Penambahan `payment_logs` untuk melacak perubahan status pembayaran.
*   **Perubahan Enum**: Semua nilai enum diubah menjadi `lowercase_with_underscore` untuk konsistensi.
*   **Penyesuaian FK**: `peserta_id` di `scores` diubah menjadi `user_id`.

---

## 3. Aliran Data Bisnis (Business Flow) Setelah Normalisasi

Bagian ini menjelaskan bagaimana aliran data berubah setelah database dinormalisasi, fokus pada bagaimana aplikasi berinteraksi dengan struktur data baru.

### 3.1. Manajemen User & Profil

**Sebelum Normalisasi (Main DB):**
*   Data otentikasi (`email`, `password`) ada di `users`.
*   Data profil personal/profesional (`nip`, `nik`, `alamat`, `tanggal_lahir`, `pekerjaan`, `instansi`, dll.) dan dokumen (`foto`, `foto_ktp`, `ijazah`, `sertifikat`) tersebar di `biodata` dan `users`.
*   Relasi `users` dan `biodata` adalah `hasOne`.
*   `role_id` langsung di tabel `users`.

**Setelah Normalisasi (Normalized DB):**
1.  **Registrasi User**: User mendaftar melalui tabel `users` (hanya `name`, `email`, `password`). `user_id` dihasilkan.
2.  **Pembuatan Profil**: Secara otomatis atau manual, `user_profiles` dibuat dengan `user_id` yang sama. Data personal dan profesional akan disimpan di sini.
3.  **Upload Dokumen**: Saat user mengunggah KTP, ijazah, foto profil, dll., data dokumen tersebut akan masuk ke tabel `user_documents`, dengan `user_id` sebagai Foreign Key dan `document_type` yang spesifik.
4.  **Penambahan Rekening Bank**: Jika user menambahkan rekening bank, data tersebut disimpan di `user_bank_accounts`.
5.  **Penugasan Peran (Roles)**: Admin atau proses otomatis akan menambahkan entri ke tabel `user_roles` untuk setiap peran yang dimiliki user (e.g., peserta, mentor, admin).
6.  **Akses Data Profil**: Untuk mendapatkan data profil lengkap, sistem akan join `users` dengan `user_profiles`, `user_documents`, `user_bank_accounts`, dan `user_roles`.

**Data Flow (Create/Update):**
User inputs personal data (e.g., `/profile/edit`)
→ `ProfileController` handles request
→ `UserProfile::updateOrCreate()` for `user_profiles` table
→ `UserDocument::create()` for each document type in `user_documents` table
→ `UserBankAccount::updateOrCreate()` for `user_bank_accounts` table
→ `UserRole::sync()` for `user_roles` table if roles are managed here

### 3.2. Manajemen Kursus & Mentor

**Sebelum Normalisasi (Main DB):**
*   Tabel `courses` memiliki kolom `mentor_id`, `mentor_id_2`, `mentor_id_3` yang merupakan FK langsung ke tabel `users`.
*   Membuat query untuk mendapatkan semua kursus yang diajar mentor tertentu cukup kompleks (`where mentor_id = X or mentor_id_2 = X or mentor_id_3 = X`).

**Setelah Normalisasi (Normalized DB):**
1.  **Pembuatan Kursus**: Saat kursus baru dibuat di tabel `courses`, hanya informasi dasar kursus yang disimpan.
2.  **Penugasan Mentor**: Admin atau manager kursus akan menugaskan satu atau lebih mentor ke kursus tersebut. Setiap penugasan akan membuat entri di tabel pivot `course_mentors`, menghubungkan `course_id` dan `user_id` mentor, dengan detail `role` (mentor, co_mentor, asisten) dan `is_primary`.
3.  **Akses Data Mentor Kursus**: Untuk mendapatkan mentor-mentor dari sebuah kursus, sistem akan mengakses relasi `course->mentors()` (many-to-many). Untuk mendapatkan kursus yang diajar oleh seorang mentor, sistem akan mengakses `user->mentorCourses()`.

**Data Flow (Create/Update):**
Admin creates/updates a course (e.g., `/courses/{id}/edit`)
→ `CourseController` handles request
→ `Course::updateOrCreate()` for `courses` table
→ `Course->mentors()->sync()` for `course_mentors` table (efficiently manages many-to-many relationships)

### 3.3. Manajemen Materi Pelajaran

**Sebelum Normalisasi (Main DB):**
*   Tabel `lessons` memiliki kolom berulang seperti `video_url1-3`, `file_materi1-5`, `attachment_url1-3`. Menambah jenis atau jumlah media baru memerlukan perubahan skema.

**Setelah Normalisasi (Normalized DB):**
1.  **Pembuatan Pelajaran**: Hanya informasi dasar pelajaran (`judul`, `konten`, `pertemuan_id`, `course_id`) yang disimpan di tabel `lessons`.
2.  **Penambahan Media**: Setiap media (video, file materi, attachment, gambar) yang terkait dengan pelajaran akan disimpan sebagai entri terpisah di tabel `lesson_media`, dengan `lesson_id` sebagai FK dan `media_type` yang spesifik. Kolom `urutan` memungkinkan kontrol tampilan.
3.  **Akses Media Pelajaran**: Untuk menampilkan semua media sebuah pelajaran, sistem akan query `lesson->media()` dan memfilter berdasarkan `media_type` yang diinginkan (e.g., `lesson->videos()`, `lesson->materialFiles()`).

**Data Flow (Create/Update):**
Admin adds/updates lesson media (e.g., `/lessons/{id}/edit`)
→ `LessonController` handles request
→ `LessonMedia::createMany()` or `sync()` operations for `lesson_media` table

### 3.4. Pendaftaran Kursus (Enrollment) & Akademik

**Sebelum Normalisasi (Main DB):**
*   `enrollments` memiliki `jenjang_id`, `sekolah_id`, `kelas_id` langsung.
*   `users` juga memiliki `jenjang_id`, `sekolah_id`, `kelas_id`.
*   Tidak ada riwayat akademik per semester yang jelas.

**Setelah Normalisasi (Normalized DB):**
1.  **Pendaftaran Kursus**: `enrollments` hanya menyimpan `course_id`, `user_id`, `mentor_id` (jika ada mentor spesifik untuk enrollment), tanggal, status, dan notes. Kolom `jenjang_id`, `sekolah_id`, `kelas_id` dihapus.
2.  **Tracking Akademik per Semester**: Tabel `student_semesters` diperkenalkan untuk melacak riwayat akademik seorang user per semester (`user_id`, `semester_id`, `kelas_id`, `sekolah_id`, `jenjang_id`, `status` akademik). Ini memberikan pandangan historis yang jelas.
3.  **Akses Data Akademik**: Untuk mengetahui status akademik user saat ini atau di semester tertentu, sistem akan query `user->studentSemesters()->latest()->first()` atau filter berdasarkan `semester_id`.

**Data Flow (Enrollment Creation/Student Semester Update):**
User enrolls in a course / Admin updates student's academic status
→ `EnrollmentController` / `StudentSemesterController` handles request
→ `Enrollment::create()` for `enrollments` table
→ `StudentSemester::updateOrCreate()` for `student_semesters` table (tracks academic history)

### 3.5. Pembayaran

**Sebelum Normalisasi (Main DB):**
*   `payments` memiliki `payment_method` sebagai kolom enum.
*   Tidak ada audit trail untuk perubahan status pembayaran.

**Setelah Normalisasi (Normalized DB):**
1.  **Pembuatan Pembayaran**: Saat user melakukan pembayaran, entri dibuat di `payments` dengan `payment_method_id` (FK ke tabel `payment_methods` yang dinormalisasi).
2.  **Audit Pembayaran**: Setiap kali status pembayaran berubah (misal dari 'pending' ke 'completed' atau 'refunded'), sebuah entri baru akan ditambahkan ke tabel `payment_logs`, mencatat `from_status`, `to_status`, `changed_by`, dan `notes`.
3.  **Akses Metode Pembayaran**: Untuk menampilkan nama metode pembayaran, sistem akan join `payments` dengan `payment_methods`.
4.  **Akses Log Pembayaran**: Untuk melihat riwayat perubahan status pembayaran, sistem akan query `payment->logs()`.

**Data Flow (Payment Processing):**
User makes payment / Admin updates payment status
→ `PaymentController` handles request
→ `Payment::create()` for `payments` table
→ `PaymentLog::create()` for each status change in `payment_logs` table

### 3.6. Penilaian & Rapor

**Sebelum Normalisasi (Main DB):**
*   `scores` memiliki `peserta_id` sebagai FK ke `users`.
*   `eraport_entries` memiliki kolom hitungan absensi yang bersifat *computed* (`hadir_count`, `sakit_count`, `izin_count`, `alpha_count`).

**Setelah Normalisasi (Normalized DB):**
1.  **Penilaian**: `scores` kini menggunakan `user_id` (lebih konsisten dengan konvensi Laravel) dan memiliki `unique index` pada `(meeting_id, user_id)`.
2.  **E-Raport Entries**: `eraport_entries` ditambahkan kolom baru untuk penilaian yang lebih detail (`avg_project_score`, `logic_score`, `creativity_score`, `mentor_note`) dan menghilangkan kolom hitungan absensi (ini harus dihitung secara *on-the-fly* atau dari tabel `attendances`). Penambahan `locked_by` dan `locked_at` untuk audit.
3.  **E-Raport Batches**: `eraport_batches` ditambahkan `reopened_by`, `reopened_at`, `reopen_reason` untuk audit proses pembukaan kembali rapor.

**Data Flow (Score Entry/Eraport Generation):**
Mentor enters scores / Admin generates eraport
→ `ScoreController` / `EraportController` handles request
→ `Score::updateOrCreate()` for `scores` table (using `user_id` instead of `peserta_id`)
→ `EraportEntry::updateOrCreate()` for `eraport_entries` table (with new fields, absence counts derived)
→ `EraportBatch::update()` for `eraport_batches` table (for reopen actions)

### 3.7. Absensi

**Sebelum Normalisasi (Main DB):**
*   `attendances` memiliki kolom redundan seperti `course_id`, `user_id` (saat `enrollment_id` sudah ada), dan `activity_id`.
*   Beberapa data yang hilang (`longitude`, `latitude`, `ttd_digital`).

**Setelah Normalisasi (Normalized DB):**
1.  **Pencatatan Absensi**: Tabel `attendances` kini lebih terstruktur dengan `enrollment_id` (untuk konteks kursus), `meeting_id` (untuk absensi spesifik pertemuan kursus), dan `activity_id` (untuk konteks kegiatan non-kursus).
2.  **Detail Absensi**: Penambahan `longitude`, `latitude`, `ttd_digital`, dan `recorded_by_user_id` untuk detail dan audit.
3.  **Akses Data Absensi**: Absensi dapat diakses melalui `enrollment`, `meeting`, atau `activity`.

**Data Flow (Attendance Recording):**
User records attendance / Admin records attendance
→ `AttendanceController` handles request
→ `Attendance::create()` for `attendances` table (populating `enrollment_id`, `meeting_id`, `activity_id` contextually)

### 3.8. Dokumen User

**Sebelum Normalisasi (Main DB):**
*   Kolom dokumen tersebar di `biodata` dan `users` (`foto`, `foto_ktp`, `ijazah`, `sertifikat`, `surat_tugas`, `foto_diri`, `data_ktp`, `data_ttd`).

**Setelah Normalisasi (Normalized DB):**
1.  **Pengunggahan Dokumen**: Semua dokumen user kini disimpan terpusat di tabel `user_documents`. Setiap baris adalah satu dokumen dengan `user_id`, `document_type`, `file_path`, dan metadata lainnya.
2.  **Verifikasi Dokumen**: Penambahan `is_verified`, `verified_at`, dan `verified_by` untuk melacak proses verifikasi dokumen oleh admin.

**Data Flow (Document Upload/Management):**
User uploads document / Admin manages documents
→ `UserDocumentController` (baru) handles request
→ `UserDocument::create()` for `user_documents` table

### 3.9. Peran User (Roles)

**Sebelum Normalisasi (Main DB):**
*   `role_id` sebagai FK langsung di tabel `users`. Ini membatasi user hanya pada satu peran dan mempersulit penambahan peran baru tanpa perubahan skema.

**Setelah Normalisasi (Normalized DB):**
1.  **Penugasan Peran**: User dapat memiliki banyak peran melalui tabel pivot `user_roles`. Ini memungkinkan fleksibilitas seperti seorang user yang bisa menjadi `Peserta` dan `Mentor` secara bersamaan.
2.  **Otorisasi**: Fungsi otorisasi di backend akan menggunakan relasi `user->roles()` dan helper `user->hasRole('admin')` atau `user->hasAnyRole(['mentor', 'admin'])`.

**Data Flow (Role Assignment):**
Admin assigns/revokes roles
→ `AdminController` (atau `UserRoleController` baru) handles request
→ `User->roles()->sync()` or `attach()`/`detach()` for `user_roles` table

---

## 4. Strategi Migrasi Data

Strategi migrasi dirancang untuk meminimalkan *downtime*, memastikan integritas data, dan memungkinkan *rollback* jika terjadi masalah.

### 4.1. Filosofi Migrasi
*   **Aman (Safe)**: Selalu lakukan backup database sebelum migrasi. Gunakan transaksi database untuk operasi data masif.
*   **Bertahap (Phased)**: Bagi migrasi menjadi beberapa fase yang terkelola untuk mengurangi risiko.
*   **Otomatis (Automated)**: Gunakan script migrasi dan seeder untuk konsistensi dan efisiensi.
*   **Terdokumentasi (Documented)**: Setiap langkah migrasi harus didokumentasikan dengan jelas.

### 4.2. Tahapan Migrasi
1.  **Fase 0: Persiapan & Analisis (Sudah Selesai / Terlampir di `analyze-changes.md`)**
    *   Analisis database lama dan baru.
    *   Identifikasi semua perubahan skema (tabel baru, diubah, dihapus).
    *   Pemetaan data dari kolom lama ke kolom baru.
    *   Identifikasi dampak pada kode backend (Model, Controller, Service, View).
    *   Pembuatan rencana migrasi dan rollback.

2.  **Fase 1: Foundation (Dibahas di `phase-1-normalize.md`)**
    *   Implementasi migrasi database untuk tabel-tabel baru.
    *   Pengisian `payment_methods` via seeder.
    *   Pembuatan script migrasi data untuk mentransfer data dari tabel lama ke tabel baru (e.g., `biodata` ke `user_profiles`, `user_documents`, `user_bank_accounts`; `role_id` ke `user_roles`; `mentor_id` ke `course_mentors`; `lesson_media` ke `lesson_media`).
    *   **STATUS**: Migrasi skema dan script migrasi data siap dieksekusi.

3.  **Fase 2: Skema Database & Data Awal (Eksekusi)**
    *   Eksekusi semua migrasi skema tabel baru dan alterasi.
    *   Eksekusi seeder untuk data referensi (e.g., `payment_methods`).
    *   Eksekusi script migrasi data (transfer data dari tabel lama ke baru).
    *   Verifikasi integritas data setelah migrasi.

4.  **Fase 3: Pembaruan Kode Backend (Models & Relasi)**
    *   Implementasi model baru (UserProfile, UserDocument, UserBankAccount, CourseMentor, LessonMedia, PaymentMethod, PaymentLog, CourseSummary, UserRole, KelasPromotionMap, StudentSemester).
    *   Pembaruan model eksisting (User, Course, Lesson, Enrollment, Score, Payment, Attendance, EraportEntry, Certificate) untuk merefleksikan perubahan skema dan relasi baru.
    *   Refactoring relasi (`role_id` menjadi `user_roles`, `mentor_id` menjadi `course_mentors`, media lesson menjadi `lesson_media`).

5.  **Fase 4: Refactoring Kode Backend (Controllers, Services, Views)**
    *   Refactoring Controller yang terdampak (terutama `CourseController`, `LessonController`, `BiodataController`, `ProfileController`, `AdminController`, `PaymentController`, `ScoreController`, `AttendanceController`).
    *   Pembaruan logika di Services dan Helpers.
    *   Pembaruan Views/Frontend untuk menggunakan struktur data baru dan relasi yang diperbarui.
    *   Implementasi Controller baru (UserDocumentController, UserBankAccountController, CourseMentorController, CourseSummaryController).

6.  **Fase 5: Testing, Verifikasi & Go-Live**
    *   Unit Testing, Feature Testing untuk semua module yang terdampak.
    *   Integrasi Testing untuk memastikan semua komponen berfungsi bersama.
    *   Uji coba end-to-end, memastikan semua business flow berjalan normal.
    *   Performance Testing (jika diperlukan).
    *   Final check pada enum case changes dan penyesuaian `peserta_id` ke `user_id`.
    *   Dokumentasi rollback procedure yang komprehensif.

### 4.3. Prosedur Migrasi
1.  **Backup Lengkap**: Lakukan backup penuh database dan kode aplikasi yang sedang berjalan.
2.  **Maintenance Mode**: Aktifkan mode pemeliharaan aplikasi (`php artisan down`).
3.  **Deploy Kode Baru (hanya Migrasi & Models)**: Deploy kode backend yang hanya berisi definisi migrasi (skema & data), model baru/terbarui, dan seeder. Pastikan belum ada refactoring controller/view yang live.
4.  **Jalankan Migrasi Skema**: `php artisan migrate`.
5.  **Jalankan Seeder**: `php artisan db:seed`.
6.  **Jalankan Migrasi Data**: `php artisan migrate` (akan menjalankan migrasi data `up()` method).
7.  **Verifikasi Database**: Lakukan query langsung ke database untuk memverifikasi struktur tabel dan data.
8.  **Deploy Kode Backend Penuh**: Deploy sisa kode backend (controllers, services, views yang sudah direfactor).
9.  **Uji Coba Fungsionalitas**: Lakukan smoke test pada fungsionalitas kunci di lingkungan staging/produksi.
10. **Go Live**: Nonaktifkan mode pemeliharaan (`php artisan up`).
11. **Monitoring**: Pantau log aplikasi dan performa database secara ketat.

### 4.4. Checklist Pra-Migrasi
*   [ ] Backup database lama.
*   [ ] Backup kode aplikasi lama.
*   [ ] Pastikan environment development/staging identik dengan produksi.
*   [ ] Semua migrasi skema dan data telah diuji di lingkungan non-produksi.
*   [ ] Semua refactoring kode (Models, Controllers, Views) telah diuji secara komprehensif.
*   [ ] Rencana rollback telah disiapkan.
*   [ ] Tim telah diinformasikan mengenai jadwal dan potensi downtime.

---

## 5. Implementasi Perubahan pada Backend

Bagian ini merangkum implementasi perubahan pada setiap komponen backend berdasarkan `analyze-changes.md` dan `db_lms_anagata_normalized.md`. Detail implementasi kode untuk Phase 1 telah disediakan dalam `phase-1-normalize.md`.

### 5.1. Migrasi Database
*   **Tabel Baru**: 11 migrasi baru (e.g., `user_profiles`, `user_documents`, `course_mentors`, `lesson_media`, `payment_methods`, `student_semesters`).
*   **Tabel Diubah**: 10 migrasi alterasi (e.g., `users` dihapus kolom profil, `courses` dihapus kolom mentor, `lessons` dihapus kolom media, `payments` ditambah FK).
*   **Tabel Dihapus**: `biodata` akan dihapus setelah migrasi data.
*   **Perubahan Enum**: Semua enum diubah menjadi `lowercase_with_underscore`.
*   **Migrasi Data**: Script migrasi khusus dibuat untuk mentransfer dan mengubah format data dari tabel lama ke tabel baru (e.g., `biodata` ke `user_profiles`/`user_documents`/`user_bank_accounts`, `role_id` ke `user_roles`, `mentor_id` ke `course_mentors`, `lesson_media` ke `lesson_media`).

### 5.2. Pembaruan Models
*   **Model Baru**: `UserProfile`, `UserDocument`, `UserBankAccount`, `CourseMentor`, `LessonMedia`, `PaymentMethod`, `PaymentLog`, `CourseSummary`, `UserRole`, `KelasPromotionMap`, `StudentSemester`.
*   **Model Diubah**:
    *   `User.php`:
        *   Hapus kolom `fillable` yang dipindah.
        *   Hapus relasi `role()`, `biodata()`, `jenjang()`, `kelas()`, `sekolah()`, `getMentors()`.
        *   Tambah relasi `profile()`, `roles()` (many-to-many), `documents()`, `bankAccounts()`, `mentorCourses()`, `studentSemesters()`.
        *   Tambah helper `hasRole()`.
    *   `Course.php`:
        *   Hapus kolom `fillable` yang dipindah.
        *   Hapus relasi `mentor()`, `mentor2()`, `mentor3()`.
        *   Tambah relasi `mentors()` (many-to-many), `primaryMentor()`, `summaries()`.
    *   `Lesson.php`:
        *   Hapus kolom `fillable` media lama.
        *   Tambah relasi `media()`, `videos()`, `materialFiles()`, `attachments()`.
    *   `Enrollment.php`:
        *   Tambah `mentor_id`, `tanggal_selesai`, `notes`.
        *   Hapus relasi `jenjang()`, `sekolah()`, `kelas()`.
    *   `Score.php`: Ganti `peserta_id` menjadi `user_id`.
    *   `Payment.php`: Tambah relasi `paymentMethod()` dan `logs()`. Hapus casting enum lama.
    *   `Attendance.php`: Tambah relasi `enrollment()`, `activity()`, `recorder()`.
    *   `EraportEntry.php`: Tambah `fillable` baru (`avg_project_score`, dll.) dan relasi `locker()`.
*   **Model Dihapus**: `Biodata.php`.

### 5.3. Pembaruan Controllers
*   **Controller Baru**: `UserDocumentController`, `UserBankAccountController`, `CourseMentorController`, `CourseSummaryController`.
*   **Controller Diubah Berat (Overhaul)**:
    *   `CourseController.php`: Akan menjadi salah satu controller yang paling terdampak, dengan sekitar 21 titik perubahan. Perubahan akan melibatkan akses mentor (`mentors()` bukan `mentor_id`), akses media lesson (`$lesson->media` bukan kolom langsung), dan filter/validasi terkait.
    *   `UserController.php` (atau controller yang mengelola admin/user): Perubahan pada manajemen peran (`role_id` ke `user_roles`).
    *   `BiodataController.php`: Akan direfactor total atau dihapus, dengan fungsionalitasnya dipindahkan ke `ProfileController` yang baru disesuaikan.
    *   `LessonController.php`: Perubahan pada penanganan media (`createMany`/`sync` ke `lesson_media`).
    *   `ProfileController.php`: Akan direfactor untuk menggunakan `UserProfile`, `UserDocument`, `UserBankAccount`.
*   **Controller Diubah Sedang**: `AttendanceController`, `PaymentController`, `InvoiceController`, `ReciptController`, `ScoreController`, `ScoreReportController`, `MentorController`, `PesertaController`, `AdminController`, `KaryawanController`. Perubahan akan berpusat pada:
    *   Penyesuaian query dan relasi (`peserta_id` → `user_id`).
    *   Akses data user (`$user->profile` bukan kolom langsung di `$user`).
    *   Penanganan pembayaran (`payment_method_id` dan `PaymentLog`).
    *   Filter dan otorisasi berdasarkan peran (`hasRole()`).
*   **Controller Diubah Ringan**: Mayoritas controller lain akan mengalami perubahan minimal, terutama pada bagian akses data atau filter yang terkait dengan perubahan `role_id` atau enum.

### 5.4. Pembaruan Services / Helpers
*   **`DashboardMetricsService.php`**: Query untuk mendapatkan data akademik user akan diubah dari `$user->jenjang_id` menjadi `User->studentSemesters()->where('status', 'aktif')->latest()->first()`. Query kursus mentor akan menggunakan `user->mentorCourses()`.
*   **`app/Helpers/`**: Semua custom helper yang merefer kolom lama atau enum lama perlu diperbarui (e.g., `getUserRole()`, `getMentorName()`, `formatPaymentMethod()`, `getUserDocuments()`).

### 5.5. Pembaruan Views (Frontend)
*   **Views Terdampak Berat**:
    *   `resources/views/courses/` (Admin & Karyawan): Perubahan signifikan pada form (`mentor_id` menjadi dynamic mentor assignment, `tanggal_mulai`/`selesai` dihapus, `jumlah_peserta_max`, `silabus_pdf`, `rpp_drive_link`). Tampilan mentor akan looping `$course->mentors`.
    *   `resources/views/peserta/kursus/`: Perubahan akses media lesson (`$lesson->video_url1` menjadi looping `$lesson->videos`).
    *   `resources/views/mentor/kursus/`: Filter kursus mentor akan menggunakan relasi baru.
    *   `resources/views/biodata/`: Akan direfactor total untuk menggunakan `UserProfile`, `UserDocument`, `UserBankAccount`.
    *   `resources/views/profile/`: Sama seperti biodata, refactor total.
    *   `resources/views/lessons/formlesson.blade.php`: Penghapusan input media berulang, diganti dengan dynamic media repeater.
*   **Views Terdampak Sedang**: `resources/views/admin/`, `resources/views/payments/`, `resources/views/attendance/`, `resources/views/scores/`, `resources/views/enrollments/`, `resources/views/layouts/peserta/dashboard.blade.php`.
*   **Views Terdampak Ringan**: Beberapa view lain mungkin memerlukan penyesuaian minor terkait `role_id` atau enum.

### 5.6. Perubahan Cross-Cutting
*   **Perubahan Case Enum**: Ini adalah perubahan **KRITIS** yang mempengaruhi **seluruh kode aplikasi** yang membandingkan atau menampilkan nilai enum. Semua `Title Case`/`Mixed Case` (`Aktif`, `Hadir`, `Pending`) harus diubah menjadi `lowercase_with_underscore` (`aktif`, `hadir`, `pending`). Ini berlaku untuk validation rules, query filter, conditional di view, dan enum casts di model.
*   **Perubahan Foreign Key `peserta_id` → `user_id`**: Semua query, relasi model, dan tampilan yang merefer `peserta_id` harus diubah.
*   **Auth & Role Checking**: Semua `if ($user->role_id === X)` atau `User::where('role_id', X)` harus diubah menjadi `$user->hasRole('nama_role')` atau `User::role('nama_role')`. Ini akan mempengaruhi controller, middleware, policy, dan views layout.
*   **Lesson Media Access Pattern**: Pola akses media pelajaran akan berubah dari kolom langsung menjadi relasi `lesson->media()->where('media_type', 'video')`.
*   **Mentor Assignment Pattern**: Pola penugasan dan akses mentor kursus akan berubah dari kolom `mentor_id` berulang menjadi relasi many-to-many `course->mentors()`.
*   **User Data Access Pattern**: Akses data profil user akan berubah dari kolom langsung di `users` menjadi melalui relasi `$user->profile` atau `$user->documents()`, `$user->bankAccounts()`, `$user->studentSemesters()`.

---

## 6. Studi Kasus: Migrasi Aliran Data dari Database Utama ke Normalized

Mari kita lihat beberapa contoh bagaimana aliran data dan interaksi backend berubah.

### 6.1. User Registration & Profile Update

**Sebelum (Main DB):**
1.  User register, entri dibuat di `users` (`id`, `name`, `email`, `password`, `role_id`).
2.  Setelah login, user mengisi biodata. Entri dibuat di `biodata` (`id_user`, `nama_lengkap`, `nik`, `tempat_lahir`, `tanggal_lahir`, `foto`, `data_ktp`, `data_ttd`, `nama_bank`, `no_rekening`, dll.).
3.  `ProfileController` mengambil data dari `users` dan `biodata` untuk tampilan profil.

**Setelah (Normalized DB):**
1.  User register, entri dibuat di `users` (`id`, `name`, `email`, `password`).
2.  Secara otomatis atau melalui proses onboarding, `user_roles` ditambahkan (`user_id`, `role_id` default 'peserta').
3.  User mengisi data personal & profesional:
    *   `ProfileController` menerima request update.
    *   `UserProfile::updateOrCreate()` menggunakan `user_id`. Data disimpan di `user_profiles`.
    *   Jika ada upload dokumen (KTP, foto profil, ijazah), `UserDocumentController` memproses dan menyimpan ke `user_documents` (`user_id`, `document_type='ktp'`, `file_path`, dll.).
    *   Jika ada penambahan rekening bank, `UserBankAccountController` memproses dan menyimpan ke `user_bank_accounts` (`user_id`, `nama_bank`, `no_rekening`, dll.).
4.  `ProfileController` untuk tampilan profil:
    *   Mengambil `$user` dari `Auth::user()`.
    *   Mengakses `$user->profile`, `$user->documents`, `$user->bankAccounts`, `$user->roles`.

**Migrasi Data:**
*   Script migrasi `migrate_biodata_to_user_related_tables` mengambil data dari `users` dan `biodata` lama, lalu mengisi `user_profiles`, `user_documents` (menguraikan kolom dokumen lama menjadi multiple rows), dan `user_bank_accounts`.
*   Script migrasi `migrate_user_roles_from_users_table` mengambil `id` dan `role_id` dari `users` lama, lalu mengisi `user_roles`.

### 6.2. Course Creation & Mentor Assignment

**Sebelum (Main DB):**
1.  Admin membuat kursus baru di `CourseController`.
2.  Form input memiliki `mentor_id`, `mentor_id_2`, `mentor_id_3` (dropdown ke tabel `users` yang memiliki peran mentor).
3.  `CourseController` menyimpan langsung ke kolom `mentor_id`, `mentor_id_2`, `mentor_id_3` di tabel `courses`.
4.  Untuk menampilkan mentor di view, `$course->mentor->name`, `$course->mentor2->name`, dll. digunakan.

**Setelah (Normalized DB):**
1.  Admin membuat kursus baru di `CourseController`.
2.  Form input memiliki input dinamis (multi-select atau repeater) untuk memilih mentor. Setiap pilihan akan memiliki `user_id` dan `role` (mentor, co-mentor, asisten), serta opsi `is_primary`.
3.  `CourseController` menyimpan informasi dasar kursus ke tabel `courses`. Setelah itu, menggunakan `$course->mentors()->sync([...])` untuk menyimpan relasi mentor ke `course_mentors`.
4.  Untuk menampilkan mentor di view (`courses/show.blade.php`):
    ```blade
    @foreach($course->mentors as $mentor)
        {{ $mentor->name }} ({{ $mentor->pivot->role }}@if($mentor->pivot->is_primary) - Utama @endif)
    @endforeach
    ```

**Migrasi Data:**
*   Script migrasi `migrate_course_mentors_from_courses_table` membaca `course_id`, `mentor_id`, `mentor_id_2`, `mentor_id_3` dari tabel `courses` lama, lalu membuat entri terpisah di `course_mentors` dengan `role` dan `is_primary` yang sesuai.

### 6.3. Lesson Management

**Sebelum (Main DB):**
1.  Admin membuat pelajaran baru di `LessonController`.
2.  Form input memiliki banyak field teks untuk URL video (`video_url1-3`), file materi (`file_materi1-5`), dan attachment (`attachment_url1-3`).
3.  `LessonController` menyimpan semua URL ini sebagai string terpisah di tabel `lessons`.
4.  Di view, setiap URL diakses langsung (`$lesson->video_url1`).

**Setelah (Normalized DB):**
1.  Admin membuat pelajaran baru di `LessonController`.
2.  Form input memiliki repeater dinamis untuk menambahkan media. Setiap item repeater memiliki `media_type` (dropdown: video, file_materi, attachment), `url`, `file_name`, dll.
3.  `LessonController` menyimpan data pelajaran utama ke tabel `lessons`. Kemudian, menggunakan `$lesson->media()->createMany([...])` untuk menyimpan semua item media ke tabel `lesson_media`.
4.  Di view (`peserta/kursus/showLesson.blade.php`):
    ```blade
    @foreach($lesson->videos as $video)
        <video src="{{ $video->url }}" controls></video>
    @endforeach
    @foreach($lesson->materialFiles as $file)
        <a href="{{ $file->url }}" target="_blank">{{ $file->file_name }}</a><br>
    @endforeach
    ```

**Migrasi Data:**
*   Script migrasi `migrate_lesson_media_from_lessons_table` membaca semua kolom media dari tabel `lessons` lama, lalu membuat entri terpisah di `lesson_media` untuk setiap URL media yang valid, dengan `media_type` dan `urutan` yang sesuai.

### 6.4. Payment Processing

**Sebelum (Main DB):**
1.  User melakukan pembayaran, `PaymentController` menerima data.
2.  `payment_method` disimpan sebagai string enum (e.g., 'Bank Transfer') di tabel `payments`.
3.  Status pembayaran diupdate, tidak ada log historis.

**Setelah (Normalized DB):**
1.  User melakukan pembayaran, `PaymentController` menerima data.
2.  `PaymentController` menemukan `id` dari `PaymentMethod` berdasarkan nama yang diterima (e.g., `PaymentMethod::where('name', 'Bank Transfer')->first()->id`).
3.  `payment_method_id` disimpan di tabel `payments`.
4.  Setiap perubahan status pembayaran (`PaymentController` atau service terkait) akan membuat entri baru di `payment_logs` (`payment_id`, `from_status`, `to_status`, `changed_by`).
5.  Untuk menampilkan detail pembayaran di view:
    *   `$payment->paymentMethod->name` akan digunakan untuk nama metode.
    *   `@foreach($payment->logs as $log)` untuk menampilkan riwayat perubahan status.

**Migrasi Data:**
*   Seeder `PaymentMethodSeeder` akan mengisi tabel `payment_methods` dengan nilai-nilai standar.
*   Migrasi `alter_payments_table_add_payment_method_fk` akan menambahkan kolom `payment_method_id` dan kolom `payment_method` lama akan dihapus. Data `payment_method` dari tabel `payments` lama akan dicocokkan dengan `payment_methods.name` untuk mendapatkan `payment_method_id` dan mengisi kolom baru.

---