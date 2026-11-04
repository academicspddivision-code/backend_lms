# SQL Script Update Data Dummy Lengkap

Script ini berisi query `UPDATE` dan `INSERT` untuk melengkapi data dummy di berbagai tabel, memastikan semua kolom terisi dengan baik dan saling berhubungan, berdasarkan 20 akun yang sudah ada dan schema database `db_lms_anagata_main.md`.

```sql
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET FOREIGN_KEY_CHECKS = 0;

-- =============================================================================
-- 1. INSERT/UPDATE DATA MASTER (Jika belum ada atau ingin diperbarui)
--    Diasumsikan Jenjang, Kelas, dan Roles sudah ada.
-- =============================================================================

-- Programs (Jika belum ada, ID 1-3 sudah dipakai di insertDataDummy.md, jadi mulai dari 4)
INSERT INTO programs (id, nama_program, deskripsi, created_at, updated_at) VALUES 
(1, 'Intrakurikuler', 'Program pembelajaran yang terintegrasi dalam kurikulum utama.', NOW(), NOW()) ON DUPLICATE KEY UPDATE nama_program=VALUES(nama_program), deskripsi=VALUES(deskripsi);
INSERT INTO programs (id, nama_program, deskripsi, created_at, updated_at) VALUES 
(2, 'Ekstrakurikuler', 'Program pembelajaran di luar kurikulum utama untuk pengembangan minat.', NOW(), NOW()) ON DUPLICATE KEY UPDATE nama_program=VALUES(nama_program), deskripsi=VALUES(deskripsi);
INSERT INTO programs (id, nama_program, deskripsi, created_at, updated_at) VALUES 
(3, 'Bootcamp', 'Program intensif untuk penguasaan skill tertentu dalam waktu singkat.', NOW(), NOW()) ON DUPLICATE KEY UPDATE nama_program=VALUES(nama_program), deskripsi=VALUES(deskripsi);


-- Kategoris (Jika belum ada, ID 1,2,6 sudah dipakai, jadi mulai dari 7 atau gunakan yang sudah ada)
INSERT INTO kategoris (id, nama_kategori, description, created_at, updated_at) VALUES
(1, 'Game Development', 'Pengembangan game digital dan interaktif.', NOW(), NOW()) ON DUPLICATE KEY UPDATE nama_kategori=VALUES(nama_kategori), description=VALUES(description);
INSERT INTO kategoris (id, nama_kategori, description, created_at, updated_at) VALUES
(2, 'Programming Dasar', 'Dasar-dasar pemrograman dan logika komputasi.', NOW(), NOW()) ON DUPLICATE KEY UPDATE nama_kategori=VALUES(nama_kategori), description=VALUES(description);
INSERT INTO kategoris (id, nama_kategori, description, created_at, updated_at) VALUES
(6, 'Web Development', 'Pengembangan aplikasi dan situs web.', NOW(), NOW()) ON DUPLICATE KEY UPDATE nama_kategori=VALUES(nama_kategori), description=VALUES(description);
INSERT INTO kategoris (id, nama_kategori, description, created_at, updated_at) VALUES
(7, 'Artificial Intelligence', 'Pengenalan dan aplikasi kecerdasan buatan.', NOW(), NOW()) ON DUPLICATE KEY UPDATE nama_kategori=VALUES(nama_kategori), description=VALUES(description);
INSERT INTO kategoris (id, nama_kategori, description, created_at, updated_at) VALUES
(8, 'Data Science', 'Analisis dan interpretasi data besar.', NOW(), NOW()) ON DUPLICATE KEY UPDATE nama_kategori=VALUES(nama_kategori), description=VALUES(description);


-- Semesters (Diasumsikan Semester ID 5 sudah ada)
INSERT INTO semesters (id, name, year, start_date, end_date, is_active, created_at, updated_at) VALUES
(5, 'Ganjil', '2026/2027', '2026-07-01', '2026-12-31', 1, NOW(), NOW()) ON DUPLICATE KEY UPDATE name=VALUES(name), year=VALUES(year), start_date=VALUES(start_date), end_date=VALUES(end_date), is_active=VALUES(is_active);
INSERT INTO semesters (id, name, year, start_date, end_date, is_active, created_at, updated_at) VALUES
(6, 'Genap', '2026/2027', '2027-01-01', '2027-06-30', 0, NOW(), NOW()) ON DUPLICATE KEY UPDATE name=VALUES(name), year=VALUES(year), start_date=VALUES(start_date), end_date=VALUES(end_date), is_active=VALUES(is_active);


-- Eraport Templates (Diasumsikan Template ID 3 sudah ada)
INSERT INTO eraport_templates (id, name, code, layout_type, view_path, html, css, background_path, field_map, jenjang_id, is_active, config, created_at, updated_at) VALUES
(3, 'Default Report Card Template', 'DEFAULT_V1', 'background_overlay', 'templates.eraport.default', '<!DOCTYPE html>...', 'body { font-family: sans-serif; }', 'background.jpg', '{"student_name":"name","grade":"kelas"}', 1, 1, '{"color":"blue"}', NOW(), NOW()) ON DUPLICATE KEY UPDATE name=VALUES(name), code=VALUES(code), layout_type=VALUES(layout_type), view_path=VALUES(view_path), html=VALUES(html), css=VALUES(css), background_path=VALUES(background_path), field_map=VALUES(field_map), jenjang_id=VALUES(jenjang_id), is_active=VALUES(is_active), config=VALUES(config);


-- =============================================================================
-- 2. UPDATE DATA COURSES (ID 701, 702, 703)
--    Menambahkan deskripsi dan silabus_pdf
-- =============================================================================

UPDATE courses SET
    deskripsi = 'Kursus dasar Scratch untuk siswa SD, memperkenalkan konsep pemrograman melalui visual block.',
    silabus_pdf = 'uploads/silabus/scratch_sd.pdf',
    jumlah_peserta = 5
WHERE id = 701;

UPDATE courses SET
    deskripsi = 'Kursus pengembangan game menggunakan Unity dan C# untuk siswa SMP, fokus pada logika game dan desain.',
    silabus_pdf = 'uploads/silabus/unity_smp.pdf',
    jumlah_peserta = 5
WHERE id = 702;

UPDATE courses SET
    deskripsi = 'Kursus fullstack web development menggunakan HTML, CSS, JavaScript, dan Laravel untuk siswa SMA.',
    silabus_pdf = 'uploads/silabus/fullstack_sma.pdf',
    jumlah_peserta = 5
WHERE id = 703;


-- =============================================================================
-- 3. UPDATE DATA MEETINGS (ID 801-815)
--    Menambahkan deskripsi, jam_mulai, jam_selesai, dan schedule_history
-- =============================================================================

UPDATE meetings SET
    description = CASE id
        WHEN 801 THEN 'Pengenalan dasar algoritma dan alur kerja pemrograman visual.'
        WHEN 802 THEN 'Membuat program sederhana dengan block coding di Scratch.'
        WHEN 803 THEN 'Memahami dan menerapkan variabel serta perulangan.'
        WHEN 804 THEN 'Mempelajari penggunaan kondisi IF-ELSE dalam Scratch.'
        WHEN 805 THEN 'Proyek akhir dasar Scratch: membuat game atau animasi sederhana.'
        WHEN 806 THEN 'Konfigurasi awal lingkungan Unity dan pengenalan interface.'
        WHEN 807 THEN 'Dasar-dasar scripting C# untuk interaksi objek game.'
        WHEN 808 THEN 'Menggunakan komponen fisika dan collider untuk objek game.'
        WHEN 809 THEN 'Mendesain antarmuka pengguna (UI) dengan Canvas Unity.'
        WHEN 810 THEN 'Membuat animasi karakter dan objek di Unity.'
        WHEN 811 THEN 'Mempelajari struktur HTML5 dan penggunaan semantic tags.'
        WHEN 812 THEN 'Mendesain layout responsif dengan Flexbox dan Grid di CSS3.'
        WHEN 813 THEN 'Manipulasi DOM dengan JavaScript untuk interaktivitas web.'
        WHEN 814 THEN 'Pengenalan dasar framework Laravel untuk pengembangan backend.'
        WHEN 815 THEN 'Membuat dan mengelola database dengan fitur migration Laravel.'
    END,
    jam_mulai = '09:00:00',
    jam_selesai = '10:30:00',
    schedule_history = '[{"date":"2024-08-XX","status":"Terlaksana"}]'
WHERE id BETWEEN 801 AND 815;


-- =============================================================================
-- 4. UPDATE DATA LESSONS (ID 1-15 dari insertDataDummy.md)
--    Menambahkan video_url2-3, file_materi2-5, attachment_url1-3, dan konten yang lebih detail.
-- =============================================================================

-- Untuk Lesson 1 (ID 1, Course 701, Meeting 801) - dst
UPDATE lessons SET
    konten = 'Konten mendalam untuk pertemuan ini. Materi mencakup dasar-dasar X, contoh Y, dan latihan Z.',
    video_url2 = 'https://www.youtube.com/embed/additional-video-2',
    video_url3 = 'https://www.youtube.com/embed/additional-video-3',
    file_materi2 = 'uploads/materi/file_materi_2.pdf',
    file_materi3 = 'uploads/materi/file_materi_3.pdf',
    file_materi4 = 'uploads/materi/file_materi_4.pdf',
    file_materi5 = 'uploads/materi/file_materi_5.pdf',
    attachment_url1 = 'uploads/attachments/attachment_1.zip',
    attachment_url2 = 'uploads/attachments/attachment_2.rar',
    attachment_url3 = 'uploads/attachments/attachment_3.doc'
WHERE course_id IN (701, 702, 703); -- Ini akan meng-update semua lessons yang ada.
-- Catatan: Jika ingin lebih spesifik, bisa menggunakan `WHERE id IN (...)` dan menyesuaikan konten per ID lesson.
-- Untuk tujuan data dummy, kita asumsikan struktur konten serupa.


-- =============================================================================
-- 5. UPDATE DATA ENROLLMENTS
--    Menambahkan tanggal_mulai dan tanggal_selesai
-- =============================================================================

UPDATE enrollments SET
    tanggal_mulai = '2024-07-01',
    tanggal_selesai = '2024-12-31'
WHERE course_id IN (701, 702, 703);


-- =============================================================================
-- 6. INSERT DATA PROJECTS
--    Masing-masing siswa memiliki satu proyek awal
-- =============================================================================

INSERT INTO projects (user_id, course_id, title, html_code, css_code, js_code, created_at, updated_at) VALUES
(9001, 701, 'Game Scratch Petualangan', '<!-- HTML code here -->', '/* CSS code here */', '// JS code here', NOW(), NOW()),
(9002, 701, 'Animasi Scratch Edukasi', '<!-- HTML code here -->', '/* CSS code here */', '// JS code here', NOW(), NOW()),
(9003, 701, 'Storytelling Interaktif Scratch', '<!-- HTML code here -->', '/* CSS code here */', '// JS code here', NOW(), NOW()),
(9004, 701, 'Kuis Matematika Scratch', '<!-- HTML code here -->', '/* CSS code here */', '// JS code here', NOW(), NOW()),
(9005, 701, 'Musik Maker Scratch', '<!-- HTML code here -->', '/* CSS code here */', '// JS code here', NOW(), NOW()),

(9006, 702, 'Game Balap Sederhana Unity', '<!-- HTML code here -->', '/* CSS code here */', '// C# code here', NOW(), NOW()),
(9007, 702, 'Platformer 2D Unity', '<!-- HTML code here -->', '/* CSS code here */', '// C# code here', NOW(), NOW()),
(9008, 702, 'Simulasi Fisika Unity', '<!-- HTML code here -->', '/* CSS code here */', '// C# code here', NOW(), NOW()),
(9009, 702, 'Game Tebak Kata Unity', '<!-- HTML code here -->', '/* CSS code here */', '// C# code here', NOW(), NOW()),
(9010, 702, 'Puzzle Game Unity', '<!-- HTML code here -->', '/* CSS code here */', '// C# code here', NOW(), NOW()),

(9011, 703, 'Website Portofolio Pribadi', '<!DOCTYPE html><html><body>...</body></html>', 'body { color: blue; }', 'console.log("Hello");', NOW(), NOW()),
(9012, 703, 'Aplikasi Catatan Sederhana', '<!DOCTYPE html><html><body>...</body></html>', 'body { color: green; }', 'console.log("Notes app");', NOW(), NOW()),
(9013, 703, 'Toko Online Frontend', '<!DOCTYPE html><html><body>...</body></html>', 'body { color: red; }', 'console.log("E-commerce");', NOW(), NOW()),
(9014, 703, 'Dashboard Admin Responsive', '<!DOCTYPE html><html><body>...</body></html>', 'body { color: purple; }', 'console.log("Dashboard");', NOW(), NOW()),
(9015, 703, 'Blog Sederhana (Laravel)', '<!DOCTYPE html><html><body>...</body></html>', 'body { color: orange; }', 'console.log("Blog");', NOW(), NOW());


-- =============================================================================
-- 7. UPDATE DATA ATTENDANCES
--    Menambahkan data pelengkap lainnya, mengacu pada enrollments yang sudah ada.
--    Contoh untuk 3 pertemuan pertama per kursus.
-- =============================================================================

-- Untuk Siswa SD (Course 701)
INSERT INTO attendances (user_id, course_id, meeting_id, tanggal, status, recorded_by_user_id, enrollment_id, longitude, latitude, file_attache, ttd_digital, waktu_absen, created_at, updated_at)
SELECT u.id, 701, 801, '2024-08-01', 'Hadir', 90, e.id, -6.2088, 106.8456, 'uploads/att/att_9001_801.jpg', 'ttd_9001.png', '2024-08-01 09:05:00', NOW(), NOW()
FROM users u JOIN enrollments e ON u.id = e.user_id AND e.course_id = 701 WHERE u.id BETWEEN 9001 AND 9005;

INSERT INTO attendances (user_id, course_id, meeting_id, tanggal, status, recorded_by_user_id, enrollment_id, longitude, latitude, file_attache, ttd_digital, waktu_absen, created_at, updated_at)
SELECT u.id, 701, 802, '2024-08-08', 'Hadir', 90, e.id, -6.2089, 106.8457, 'uploads/att/att_9001_802.jpg', 'ttd_9001.png', '2024-08-08 09:03:00', NOW(), NOW()
FROM users u JOIN enrollments e ON u.id = e.user_id AND e.course_id = 701 WHERE u.id BETWEEN 9001 AND 9005;

INSERT INTO attendances (user_id, course_id, meeting_id, tanggal, status, recorded_by_user_id, enrollment_id, longitude, latitude, file_attache, ttd_digital, waktu_absen, created_at, updated_at)
SELECT u.id, 701, 803, '2024-08-15', 'Hadir', 90, e.id, -6.2090, 106.8458, 'uploads/att/att_9001_803.jpg', 'ttd_9001.png', '2024-08-15 09:07:00', NOW(), NOW()
FROM users u JOIN enrollments e ON u.id = e.user_id AND e.course_id = 701 WHERE u.id BETWEEN 9001 AND 9005;

-- Untuk Siswa SMP (Course 702)
INSERT INTO attendances (user_id, course_id, meeting_id, tanggal, status, recorded_by_user_id, enrollment_id, longitude, latitude, file_attache, ttd_digital, waktu_absen, created_at, updated_at)
SELECT u.id, 702, 806, '2024-08-02', 'Hadir', 91, e.id, -7.2604, 112.7314, 'uploads/att/att_9006_806.jpg', 'ttd_9006.png', '2024-08-02 09:00:00', NOW(), NOW()
FROM users u JOIN enrollments e ON u.id = e.user_id AND e.course_id = 702 WHERE u.id BETWEEN 9006 AND 9010;

INSERT INTO attendances (user_id, course_id, meeting_id, tanggal, status, recorded_by_user_id, enrollment_id, longitude, latitude, file_attache, ttd_digital, waktu_absen, created_at, updated_at)
SELECT u.id, 702, 807, '2024-08-09', 'Hadir', 91, e.id, -7.2605, 112.7315, 'uploads/att/att_9006_807.jpg', 'ttd_9006.png', '2024-08-09 09:02:00', NOW(), NOW()
FROM users u JOIN enrollments e ON u.id = e.user_id AND e.course_id = 702 WHERE u.id BETWEEN 9006 AND 9010;

INSERT INTO attendances (user_id, course_id, meeting_id, tanggal, status, recorded_by_user_id, enrollment_id, longitude, latitude, file_attache, ttd_digital, waktu_absen, created_at, updated_at)
SELECT u.id, 702, 808, '2024-08-16', 'Izin', 91, e.id, -7.2606, 112.7316, NULL, NULL, '2024-08-16 09:01:00', NOW(), NOW()
FROM users u JOIN enrollments e ON u.id = e.user_id AND e.course_id = 702 WHERE u.id BETWEEN 9006 AND 9010 AND u.id = 9007; -- Gita Izin

-- Untuk Siswa SMA (Course 703)
INSERT INTO attendances (user_id, course_id, meeting_id, tanggal, status, recorded_by_user_id, enrollment_id, longitude, latitude, file_attache, ttd_digital, waktu_absen, created_at, updated_at)
SELECT u.id, 703, 811, '2024-08-03', 'Hadir', 90, e.id, -7.7956, 110.3695, 'uploads/att/att_9011_811.jpg', 'ttd_9011.png', '2024-08-03 09:06:00', NOW(), NOW()
FROM users u JOIN enrollments e ON u.id = e.user_id AND e.course_id = 703 WHERE u.id BETWEEN 9011 AND 9015;

INSERT INTO attendances (user_id, course_id, meeting_id, tanggal, status, recorded_by_user_id, enrollment_id, longitude, latitude, file_attache, ttd_digital, waktu_absen, created_at, updated_at)
SELECT u.id, 703, 812, '2024-08-10', 'Hadir', 90, e.id, -7.7957, 110.3696, 'uploads/att/att_9011_812.jpg', 'ttd_9011.png', '2024-08-10 09:08:00', NOW(), NOW()
FROM users u JOIN enrollments e ON u.id = e.user_id AND e.course_id = 703 WHERE u.id BETWEEN 9011 AND 9015;

-- =============================================================================
-- 8. UPDATE DATA SCORES
--    Menambahkan feedback
-- =============================================================================

UPDATE scores SET feedback = 'Siswa menunjukkan kreativitas yang sangat baik dalam proyek ini.' WHERE meeting_id = 801;
UPDATE scores SET feedback = 'Proyek siswa menunjukkan pemahaman yang kuat tentang logika pemrograman.' WHERE meeting_id = 806;
UPDATE scores SET feedback = 'Desain antarmuka siswa sangat intuitif dan mudah digunakan.' WHERE meeting_id = 811;


-- =============================================================================
-- 9. UPDATE DATA ERAPORT_BATCHES
--    Menambahkan data pelengkap seperti published_by, published_at
-- =============================================================================

UPDATE eraport_batches SET
    published_by = 90, -- Mentor Alif
    published_at = NOW(),
    notes_admin = 'Batch e-raport semester ganjil 2026/2027 telah dipublikasikan.'
WHERE id = 80;

UPDATE eraport_batches SET
    published_by = 91, -- Mentor Budi
    published_at = NOW(),
    notes_admin = 'Batch e-raport semester ganjil 2026/2027 telah dipublikasikan.'
WHERE id = 81;

UPDATE eraport_batches SET
    published_by = 90, -- Mentor Alif
    published_at = NOW(),
    notes_admin = 'Batch e-raport semester ganjil 2026/2027 telah dipublikasikan.'
WHERE id = 82;


-- =============================================================================
-- 10. INSERT DATA ERAPORTS
--    Membuat entri eraport untuk setiap siswa
-- =============================================================================

INSERT INTO eraports (user_id, sekolah_id, report_number, verify_token, version, status, snapshot_json, pdf_path, published_by, published_at, batch_id, created_at, updated_at)
SELECT u.id, u.sekolah_id, CONCAT('ER-SD-2627-', u.id), MD5(CONCAT('VERIFY-', u.id, NOW())), 1, 'PUBLISHED', '{"name":"'+u.name+'", "nilai":"Sangat Baik"}', 'uploads/eraports/sd/eraport_'+u.id+'.pdf', 90, NOW(), 80, NOW(), NOW()
FROM users u WHERE u.id BETWEEN 9001 AND 9005;

INSERT INTO eraports (user_id, sekolah_id, report_number, verify_token, version, status, snapshot_json, pdf_path, published_by, published_at, batch_id, created_at, updated_at)
SELECT u.id, u.sekolah_id, CONCAT('ER-SMP-2627-', u.id), MD5(CONCAT('VERIFY-', u.id, NOW())), 1, 'PUBLISHED', '{"name":"'+u.name+'", "nilai":"Baik Sekali"}', 'uploads/eraports/smp/eraport_'+u.id+'.pdf', 91, NOW(), 81, NOW(), NOW()
FROM users u WHERE u.id BETWEEN 9006 AND 9010;

INSERT INTO eraports (user_id, sekolah_id, report_number, verify_token, version, status, snapshot_json, pdf_path, published_by, published_at, batch_id, created_at, updated_at)
SELECT u.id, u.sekolah_id, CONCAT('ER-SMA-2627-', u.id), MD5(CONCAT('VERIFY-', u.id, NOW())), 1, 'PUBLISHED', '{"name":"'+u.name+'", "nilai":"Luar Biasa"}', 'uploads/eraports/sma/eraport_'+u.id+'.pdf', 90, NOW(), 82, NOW(), NOW()
FROM users u WHERE u.id BETWEEN 9011 AND 9015;


-- =============================================================================
-- 11. UPDATE DATA ERAPORT_ENTRIES
--    Menambahkan data pelengkap lainnya
-- =============================================================================

UPDATE eraport_entries SET
    platform = 'LMS Ruang Anagata',
    category = 'Semester Ganjil',
    locked_by = 90, -- Mentor Alif
    locked_at = NOW(),
    hadir_count = 3, -- Contoh, asumsi 3 pertemuan hadir
    sakit_count = 0,
    izin_count = 0,
    alpha_count = 0
WHERE batch_id = 80;

UPDATE eraport_entries SET
    platform = 'LMS Ruang Anagata',
    category = 'Semester Ganjil',
    locked_by = 91, -- Mentor Budi
    locked_at = NOW(),
    hadir_count = 2, -- Contoh, asumsi Gita izin 1x
    sakit_count = 0,
    izin_count = 1,
    alpha_count = 0
WHERE batch_id = 81;

UPDATE eraport_entries SET
    platform = 'LMS Ruang Anagata',
    category = 'Semester Ganjil',
    locked_by = 90, -- Mentor Alif
    locked_at = NOW(),
    hadir_count = 2, -- Contoh
    sakit_count = 0,
    izin_count = 0,
    alpha_count = 0
WHERE batch_id = 82;


-- =============================================================================
-- 12. UPDATE DATA CERTIFICATES
--    Menambahkan activities_id (jika ada aktivitas dummy)
-- =============================================================================
-- Saat ini tidak ada data dummy untuk `activities`, jadi `activities_id` akan tetap NULL atau tidak di-update.

-- =============================================================================
-- 13. UPDATE DATA COURSES (Menambahkan harga)
-- =============================================================================

UPDATE courses SET harga = 500000.00 WHERE id = 701;
UPDATE courses SET harga = 750000.00 WHERE id = 702;
UPDATE courses SET harga = 1000000.00 WHERE id = 703;

-- =============================================================================
-- 14. INSERT DATA COURSE_SUMMARIES
-- =============================================================================

INSERT INTO course_summaries (semester_id, course_id, summary_text, approved_by, approved_at, created_at, updated_at) VALUES
(5, 701, 'Ringkasan kursus Scratch Dasar SD: Peserta telah menguasai dasar-dasar pemrograman visual, logika kondisional, dan struktur perulangan. Mereka mampu membuat proyek sederhana seperti game dan animasi.', 90, NOW(), NOW(), NOW()),
(5, 702, 'Ringkasan kursus Game Dev Unity SMP: Siswa telah belajar tentang lingkungan pengembangan Unity, scripting dasar C#, implementasi fisika, UI, dan animasi untuk membuat game 2D.', 91, NOW(), NOW(), NOW()),
(5, 703, 'Ringkasan kursus Fullstack Web SMA: Peserta telah mendapatkan pemahaman mendalam tentang HTML5, CSS3 responsif, manipulasi DOM dengan JavaScript, serta dasar-dasar pengembangan backend menggunakan Laravel dan database.', 90, NOW(), NOW(), NOW());

SET FOREIGN_KEY_CHECKS = 1;
COMMIT;
SET AUTOCOMMIT = 1;
