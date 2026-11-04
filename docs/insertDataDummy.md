# SQL Script Input Data Dummy LMS Ruang Anagata

Script ini dirancang untuk memasukkan data dummy ke sistem LMS Ruang Anagata melalui **phpMyAdmin** atau CLI MySQL. Seluruh operasi dibungkus dalam **Transaction** untuk menjamin keamanan data (Rollback otomatis jika terjadi error).

### Ringkasan Data:
- **Sekolah:** 3 (SD, SMP, SMA Anagata Nusantara)
- **Akun PIC Sekolah:** 3 akun
- **Siswa:** 15 akun (5 per jenjang)
- **Kursus:** 3 kursus (1 per jenjang)
- **Konten:** 5 Pertemuan (Materi & Video) per kursus
- **Data Pelengkap:** Absensi, Nilai, E-Raport, Sertifikat, dan Dokumen Sekolah

---

```sql
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET FOREIGN_KEY_CHECKS = 0;

-- =============================================================================
-- 0. DATA MENTOR (Role 2)
-- =============================================================================

INSERT INTO users (id, name, email, password, role_id, tanggal_bergabung, created_at, updated_at) VALUES 
(90, 'Mentor Alif', 'alif@mentor.com', '$2y$12$PdIUgvaLyxze1E1hho.eSugePKxj3PsuUW/vFdDyjt3MnpCq23l8e', 2, '2024-01-01', NOW(), NOW()),
(91, 'Mentor Budi', 'budi@mentor.com', '$2y$12$PdIUgvaLyxze1E1hho.eSugePKxj3PsuUW/vFdDyjt3MnpCq23l8e', 2, '2024-01-01', NOW(), NOW());

-- =============================================================================
-- 1. DATA SEKOLAH & PIC (Role 6)
-- =============================================================================

-- SD Anagata (Jenjang 1)
INSERT INTO sekolah (id, jenjang_id, nama_sekolah, alamat, created_at, updated_at) VALUES 
(800, 1, 'SD Anagata Nusantara', 'Jl. Pendidikan Dasar No. 123, Jakarta', NOW(), NOW());

INSERT INTO users (id, name, email, password, role_id, sekolah_id, jenjang_id, tanggal_bergabung, created_at, updated_at) VALUES 
(8001, 'PIC SD Anagata', 'pic.sd@anagata.sch.id', '$2y$12$PdIUgvaLyxze1E1hho.eSugePKxj3PsuUW/vFdDyjt3MnpCq23l8e', 6, 800, 1, '2024-01-10', NOW(), NOW());

-- SMP Anagata (Jenjang 2)
INSERT INTO sekolah (id, jenjang_id, nama_sekolah, alamat, created_at, updated_at) VALUES 
(801, 2, 'SMP Anagata Nusantara', 'Jl. Menengah Atas No. 45, Bandung', NOW(), NOW());

INSERT INTO users (id, name, email, password, role_id, sekolah_id, jenjang_id, tanggal_bergabung, created_at, updated_at) VALUES 
(8002, 'PIC SMP Anagata', 'pic.smp@anagata.sch.id', '$2y$12$PdIUgvaLyxze1E1hho.eSugePKxj3PsuUW/vFdDyjt3MnpCq23l8e', 6, 801, 2, '2024-01-11', NOW(), NOW());

-- SMA Anagata (Jenjang 3)
INSERT INTO sekolah (id, jenjang_id, nama_sekolah, alamat, created_at, updated_at) VALUES 
(802, 3, 'SMA Anagata Nusantara', 'Jl. Masa Depan Cerah No. 8, Surabaya', NOW(), NOW());

INSERT INTO users (id, name, email, password, role_id, sekolah_id, jenjang_id, tanggal_bergabung, created_at, updated_at) VALUES 
(8003, 'PIC SMA Anagata', 'pic.sma@anagata.sch.id', '$2y$12$PdIUgvaLyxze1E1hho.eSugePKxj3PsuUW/vFdDyjt3MnpCq23l8e', 6, 802, 3, '2024-01-12', NOW(), NOW());

-- =============================================================================
-- 2. DATA SISWA (Role 3) - 5 per Jenjang
-- =============================================================================

-- Siswa SD (Jenjang 1, Kelas ID 3: Kelas 4)
INSERT INTO users (id, name, email, password, role_id, sekolah_id, jenjang_id, kelas_id, jenis_kelamin, tempat_lahir, alamat_tempat_tinggal, no_telepon, tanggal_bergabung, created_at, updated_at) VALUES 
(9001, 'Aditya Pratama', 'adit@anagata.id', '$2y$12$PdIUgvaLyxze1E1hho.eSugePKxj3PsuUW/vFdDyjt3MnpCq23l8e', 3, 800, 1, 3, 'Laki-laki', 'Jakarta', 'Jl. Melati 1', '081234567001', '2024-02-01', NOW(), NOW()),
(9002, 'Budi Santoso', 'budi@anagata.id', '$2y$12$PdIUgvaLyxze1E1hho.eSugePKxj3PsuUW/vFdDyjt3MnpCq23l8e', 3, 800, 1, 3, 'Laki-laki', 'Jakarta', 'Jl. Melati 2', '081234567002', '2024-02-01', NOW(), NOW()),
(9003, 'Citra Kirana', 'citra@anagata.id', '$2y$12$PdIUgvaLyxze1E1hho.eSugePKxj3PsuUW/vFdDyjt3MnpCq23l8e', 3, 800, 1, 3, 'Perempuan', 'Jakarta', 'Jl. Melati 3', '081234567003', '2024-02-01', NOW(), NOW()),
(9004, 'Dewi Lestari', 'dewi@anagata.id', '$2y$12$PdIUgvaLyxze1E1hho.eSugePKxj3PsuUW/vFdDyjt3MnpCq23l8e', 3, 800, 1, 3, 'Perempuan', 'Jakarta', 'Jl. Melati 4', '081234567004', '2024-02-01', NOW(), NOW()),
(9005, 'Eko Wijaya', 'eko@anagata.id', '$2y$12$PdIUgvaLyxze1E1hho.eSugePKxj3PsuUW/vFdDyjt3MnpCq23l8e', 3, 800, 1, 3, 'Laki-laki', 'Jakarta', 'Jl. Melati 5', '081234567005', '2024-02-01', NOW(), NOW());

-- Siswa SMP (Jenjang 2, Kelas ID 2: Kelas 7)
INSERT INTO users (id, name, email, password, role_id, sekolah_id, jenjang_id, kelas_id, jenis_kelamin, tempat_lahir, alamat_tempat_tinggal, no_telepon, tanggal_bergabung, created_at, updated_at) VALUES 
(9006, 'Fajar Ramadhan', 'fajar@anagata.id', '$2y$12$PdIUgvaLyxze1E1hho.eSugePKxj3PsuUW/vFdDyjt3MnpCq23l8e', 3, 801, 2, 2, 'Laki-laki', 'Bandung', 'Jl. Mawar 1', '081234567006', '2024-02-02', NOW(), NOW()),
(9007, 'Gita Gutawa', 'gita@anagata.id', '$2y$12$PdIUgvaLyxze1E1hho.eSugePKxj3PsuUW/vFdDyjt3MnpCq23l8e', 3, 801, 2, 2, 'Perempuan', 'Bandung', 'Jl. Mawar 2', '081234567007', '2024-02-02', NOW(), NOW()),
(9008, 'Hadi Mulya', 'hadi@anagata.id', '$2y$12$PdIUgvaLyxze1E1hho.eSugePKxj3PsuUW/vFdDyjt3MnpCq23l8e', 3, 801, 2, 2, 'Laki-laki', 'Bandung', 'Jl. Mawar 3', '081234567008', '2024-02-02', NOW(), NOW()),
(9009, 'Indah Permata', 'indah@anagata.id', '$2y$12$PdIUgvaLyxze1E1hho.eSugePKxj3PsuUW/vFdDyjt3MnpCq23l8e', 3, 801, 2, 2, 'Perempuan', 'Bandung', 'Jl. Mawar 4', '081234567009', '2024-02-02', NOW(), NOW()),
(9010, 'Joko Susilo', 'joko@anagata.id', '$2y$12$PdIUgvaLyxze1E1hho.eSugePKxj3PsuUW/vFdDyjt3MnpCq23l8e', 3, 801, 2, 2, 'Laki-laki', 'Bandung', 'Jl. Mawar 5', '081234567010', '2024-02-02', NOW(), NOW());

-- Siswa SMA (Jenjang 3, Kelas ID 8: Kelas 10)
INSERT INTO users (id, name, email, password, role_id, sekolah_id, jenjang_id, kelas_id, jenis_kelamin, tempat_lahir, alamat_tempat_tinggal, no_telepon, tanggal_bergabung, created_at, updated_at) VALUES 
(9011, 'Kevin Sanjaya', 'kevin@anagata.id', '$2y$12$PdIUgvaLyxze1E1hho.eSugePKxj3PsuUW/vFdDyjt3MnpCq23l8e', 3, 802, 3, 8, 'Laki-laki', 'Surabaya', 'Jl. Anggrek 1', '081234567011', '2024-02-03', NOW(), NOW()),
(9012, 'Lina Marlina', 'lina@anagata.id', '$2y$12$PdIUgvaLyxze1E1hho.eSugePKxj3PsuUW/vFdDyjt3MnpCq23l8e', 3, 802, 3, 8, 'Perempuan', 'Surabaya', 'Jl. Anggrek 2', '081234567012', '2024-02-03', NOW(), NOW()),
(9013, 'Mulyadi', 'mul@anagata.id', '$2y$12$PdIUgvaLyxze1E1hho.eSugePKxj3PsuUW/vFdDyjt3MnpCq23l8e', 3, 802, 3, 8, 'Laki-laki', 'Surabaya', 'Jl. Anggrek 3', '081234567013', '2024-02-03', NOW(), NOW()),
(9014, 'Nina Zatulini', 'nina@anagata.id', '$2y$12$PdIUgvaLyxze1E1hho.eSugePKxj3PsuUW/vFdDyjt3MnpCq23l8e', 3, 802, 3, 8, 'Perempuan', 'Surabaya', 'Jl. Anggrek 4', '081234567014', '2024-02-03', NOW(), NOW()),
(9015, 'Oki Setiana', 'oki@anagata.id', '$2y$12$PdIUgvaLyxze1E1hho.eSugePKxj3PsuUW/vFdDyjt3MnpCq23l8e', 3, 802, 3, 8, 'Perempuan', 'Surabaya', 'Jl. Anggrek 5', '081234567015', '2024-02-03', NOW(), NOW());

-- =============================================================================
-- 3. DATA KURSUS, PERTEMUAN, & MATERI
-- =============================================================================

-- Kursus SD (Kategori 2: Scratch, Program 1: Intrakurikuler)
INSERT INTO courses (id, nama_kelas, kode_unik, kategori_id, level, status, waktu_mulai, waktu_akhir, mentor_id, program_id, jenjang_id, sekolah_id, kelas_id, semester_id, rpp_drive_link, created_at, updated_at) VALUES 
(701, 'Scratch Dasar SD', 'CDM-S1R2T', 2, 'Beginner', 'Aktif', '2024-07-01', '2024-12-31', 90, 1, 1, 800, 3, 5, 'https://drive.google.com/file/d/1Z6dpb-lQZvyUXxIHH_H28viiZ3k0QyRp/view', NOW(), NOW());

-- Kursus SMP (Kategori 1: Game Dev, Program 2: Ekstrakurikuler)
INSERT INTO courses (id, nama_kelas, kode_unik, kategori_id, level, status, waktu_mulai, waktu_akhir, mentor_id, program_id, jenjang_id, sekolah_id, kelas_id, semester_id, rpp_drive_link, created_at, updated_at) VALUES 
(702, 'Game Dev Unity SMP', 'CDM-G7U8V', 1, 'Intermediate', 'Aktif', '2024-07-01', '2024-12-31', 91, 2, 2, 801, 2, 5, 'https://drive.google.com/file/d/1Z6dpb-lQZvyUXxIHH_H28viiZ3k0QyRp/view', NOW(), NOW());

-- Kursus SMA (Kategori 6: Web Dev, Program 3: Bootcamp)
INSERT INTO courses (id, nama_kelas, kode_unik, kategori_id, level, status, waktu_mulai, waktu_akhir, mentor_id, program_id, jenjang_id, sekolah_id, kelas_id, semester_id, rpp_drive_link, created_at, updated_at) VALUES 
(703, 'Fullstack Web SMA', 'CDM-W5E6B', 6, 'Advanced', 'Aktif', '2024-07-01', '2024-12-31', 90, 3, 3, 802, 8, 5, 'https://drive.google.com/file/d/1Z6dpb-lQZvyUXxIHH_H28viiZ3k0QyRp/view', NOW(), NOW());

-- Pertemuan & Materi (5 Pertemuan per Kursus)
-- Meeting ID > 645 (Menggunakan 801-815)
INSERT INTO meetings (id, course_id, judul, pertemuan, tanggal_pelaksanaan, created_at, updated_at) VALUES 
(801, 701, 'Pengenalan Algoritma', 1, '2024-08-01', NOW(), NOW()), (802, 701, 'Block Programming', 2, '2024-08-08', NOW(), NOW()), (803, 701, 'Variabel & Loop', 3, '2024-08-15', NOW(), NOW()), (804, 701, 'Conditional Logic', 4, '2024-08-22', NOW(), NOW()), (805, 701, 'Final Project Basics', 5, '2024-08-29', NOW(), NOW()),
(806, 702, 'Setup Unity Environment', 1, '2024-08-02', NOW(), NOW()), (807, 702, 'C# Scripting Dasar', 2, '2024-08-09', NOW(), NOW()), (808, 702, 'Physics & Collider', 3, '2024-08-16', NOW(), NOW()), (809, 702, 'UI Canvas System', 4, '2024-08-23', NOW(), NOW()), (810, 702, 'Animation Controller', 5, '2024-08-30', NOW(), NOW()),
(811, 703, 'HTML5 & Semantic Tag', 1, '2024-08-03', NOW(), NOW()), (812, 703, 'CSS3 Flexbox & Grid', 2, '2024-08-10', NOW(), NOW()), (813, 703, 'JavaScript DOM', 3, '2024-08-17', NOW(), NOW()), (814, 703, 'Backend Laravel Intro', 4, '2024-08-24', NOW(), NOW()), (815, 703, 'Database Migration', 5, '2024-08-31', NOW(), NOW());

INSERT INTO lessons (course_id, pertemuan_id, judul, konten, video_url1, file_materi1, pertemuan_ke, created_at, updated_at) VALUES 
(701, 801, 'Materi 1', '<p>Konten Materi Pertemuan 1</p>', 'https://www.youtube.com/embed/EN2CaOJf1To?si=5QKpKKtkTV9H3gLc', 'https://drive.google.com/file/d/1mohm_NrOFSTSkgfK8RLfvo3EGyEFK6av/view?usp=sharing', 1, NOW(), NOW()),
(701, 802, 'Materi 2', '<p>Konten Materi Pertemuan 2</p>', 'https://www.youtube.com/embed/EN2CaOJf1To?si=5QKpKKtkTV9H3gLc', 'https://drive.google.com/file/d/1mohm_NrOFSTSkgfK8RLfvo3EGyEFK6av/view?usp=sharing', 2, NOW(), NOW()),
(701, 803, 'Materi 3', '<p>Konten Materi Pertemuan 3</p>', 'https://www.youtube.com/embed/EN2CaOJf1To?si=5QKpKKtkTV9H3gLc', 'https://drive.google.com/file/d/1mohm_NrOFSTSkgfK8RLfvo3EGyEFK6av/view?usp=sharing', 3, NOW(), NOW()),
(701, 804, 'Materi 4', '<p>Konten Materi Pertemuan 4</p>', 'https://www.youtube.com/embed/EN2CaOJf1To?si=5QKpKKtkTV9H3gLc', 'https://drive.google.com/file/d/1mohm_NrOFSTSkgfK8RLfvo3EGyEFK6av/view?usp=sharing', 4, NOW(), NOW()),
(701, 805, 'Materi 5', '<p>Konten Materi Pertemuan 5</p>', 'https://www.youtube.com/embed/EN2CaOJf1To?si=5QKpKKtkTV9H3gLc', 'https://drive.google.com/file/d/1mohm_NrOFSTSkgfK8RLfvo3EGyEFK6av/view?usp=sharing', 5, NOW(), NOW()),
(702, 806, 'Materi 1', '<p>Konten Materi Pertemuan 1</p>', 'https://www.youtube.com/embed/EN2CaOJf1To?si=5QKpKKtkTV9H3gLc', 'https://drive.google.com/file/d/1mohm_NrOFSTSkgfK8RLfvo3EGyEFK6av/view?usp=sharing', 1, NOW(), NOW()),
(702, 807, 'Materi 2', '<p>Konten Materi Pertemuan 2</p>', 'https://www.youtube.com/embed/EN2CaOJf1To?si=5QKpKKtkTV9H3gLc', 'https://drive.google.com/file/d/1mohm_NrOFSTSkgfK8RLfvo3EGyEFK6av/view?usp=sharing', 2, NOW(), NOW()),
(702, 808, 'Materi 3', '<p>Konten Materi Pertemuan 3</p>', 'https://www.youtube.com/embed/EN2CaOJf1To?si=5QKpKKtkTV9H3gLc', 'https://drive.google.com/file/d/1mohm_NrOFSTSkgfK8RLfvo3EGyEFK6av/view?usp=sharing', 3, NOW(), NOW()),
(702, 809, 'Materi 4', '<p>Konten Materi Pertemuan 4</p>', 'https://www.youtube.com/embed/EN2CaOJf1To?si=5QKpKKtkTV9H3gLc', 'https://drive.google.com/file/d/1mohm_NrOFSTSkgfK8RLfvo3EGyEFK6av/view?usp=sharing', 4, NOW(), NOW()),
(702, 810, 'Materi 5', '<p>Konten Materi Pertemuan 5</p>', 'https://www.youtube.com/embed/EN2CaOJf1To?si=5QKpKKtkTV9H3gLc', 'https://drive.google.com/file/d/1mohm_NrOFSTSkgfK8RLfvo3EGyEFK6av/view?usp=sharing', 5, NOW(), NOW()),
(703, 811, 'Materi 1', '<p>Konten Materi Pertemuan 1</p>', 'https://www.youtube.com/embed/EN2CaOJf1To?si=5QKpKKtkTV9H3gLc', 'https://drive.google.com/file/d/1mohm_NrOFSTSkgfK8RLfvo3EGyEFK6av/view?usp=sharing', 1, NOW(), NOW()),
(703, 812, 'Materi 2', '<p>Konten Materi Pertemuan 2</p>', 'https://www.youtube.com/embed/EN2CaOJf1To?si=5QKpKKtkTV9H3gLc', 'https://drive.google.com/file/d/1mohm_NrOFSTSkgfK8RLfvo3EGyEFK6av/view?usp=sharing', 2, NOW(), NOW()),
(703, 813, 'Materi 3', '<p>Konten Materi Pertemuan 3</p>', 'https://www.youtube.com/embed/EN2CaOJf1To?si=5QKpKKtkTV9H3gLc', 'https://drive.google.com/file/d/1mohm_NrOFSTSkgfK8RLfvo3EGyEFK6av/view?usp=sharing', 3, NOW(), NOW()),
(703, 814, 'Materi 4', '<p>Konten Materi Pertemuan 4</p>', 'https://www.youtube.com/embed/EN2CaOJf1To?si=5QKpKKtkTV9H3gLc', 'https://drive.google.com/file/d/1mohm_NrOFSTSkgfK8RLfvo3EGyEFK6av/view?usp=sharing', 4, NOW(), NOW()),
(703, 815, 'Materi 5', '<p>Konten Materi Pertemuan 5</p>', 'https://www.youtube.com/embed/EN2CaOJf1To?si=5QKpKKtkTV9H3gLc', 'https://drive.google.com/file/d/1mohm_NrOFSTSkgfK8RLfvo3EGyEFK6av/view?usp=sharing', 5, NOW(), NOW());

-- =============================================================================
-- 4. PENDAFTARAN SISWA KE KURSUS (Enrollments)
-- =============================================================================

-- SD Students to Course 701
INSERT INTO enrollments (user_id, course_id, mentor_id, status, sekolah_id, jenjang_id, kelas_id, semester_id, created_at, updated_at) VALUES 
(9001, 701, 90, 'aktif', 800, 1, 3, 5, NOW(), NOW()), (9002, 701, 90, 'aktif', 800, 1, 3, 5, NOW(), NOW()), (9003, 701, 90, 'aktif', 800, 1, 3, 5, NOW(), NOW()), (9004, 701, 90, 'aktif', 800, 1, 3, 5, NOW(), NOW()), (9005, 701, 90, 'aktif', 800, 1, 3, 5, NOW(), NOW()),
-- SMP Students to Course 702
(9006, 702, 91, 'aktif', 801, 2, 2, 5, NOW(), NOW()), (9007, 702, 91, 'aktif', 801, 2, 2, 5, NOW(), NOW()), (9008, 702, 91, 'aktif', 801, 2, 2, 5, NOW(), NOW()), (9009, 702, 91, 'aktif', 801, 2, 2, 5, NOW(), NOW()), (9010, 702, 91, 'aktif', 801, 2, 2, 5, NOW(), NOW()),
-- SMA Students to Course 703
(9011, 703, 90, 'aktif', 802, 3, 8, 5, NOW(), NOW()), (9012, 703, 90, 'aktif', 802, 3, 8, 5, NOW(), NOW()), (9013, 703, 90, 'aktif', 802, 3, 8, 5, NOW(), NOW()), (9014, 703, 90, 'aktif', 802, 3, 8, 5, NOW(), NOW()), (9015, 703, 90, 'aktif', 802, 3, 8, 5, NOW(), NOW());

-- =============================================================================
-- 5. DATA PELENGKAP (Absensi, Nilai, E-Raport, Sertifikat)
-- =============================================================================

-- Absensi (Contoh untuk Pertemuan 1)
INSERT INTO attendances (user_id, course_id, meeting_id, tanggal, status, created_at, updated_at) 
SELECT id, 701, 801, '2024-08-01', 'Hadir', NOW(), NOW() FROM users WHERE id BETWEEN 9001 AND 9005;
INSERT INTO attendances (user_id, course_id, meeting_id, tanggal, status, created_at, updated_at) 
SELECT id, 702, 806, '2024-08-02', 'Hadir', NOW(), NOW() FROM users WHERE id BETWEEN 9006 AND 9010;
INSERT INTO attendances (user_id, course_id, meeting_id, tanggal, status, created_at, updated_at) 
SELECT id, 703, 811, '2024-08-03', 'Hadir', NOW(), NOW() FROM users WHERE id BETWEEN 9011 AND 9015;

-- Penilaian (Scores untuk Pertemuan 1)
INSERT INTO scores (meeting_id, peserta_id, mentor_id, creativity_score, program_score, design_score, total_score, created_at, updated_at) 
SELECT 801, id, 90, 85, 80, 90, 85, NOW(), NOW() FROM users WHERE id BETWEEN 9001 AND 9005;
INSERT INTO scores (meeting_id, peserta_id, mentor_id, creativity_score, program_score, design_score, total_score, created_at, updated_at) 
SELECT 806, id, 91, 88, 85, 82, 85, NOW(), NOW() FROM users WHERE id BETWEEN 9006 AND 9010;
INSERT INTO scores (meeting_id, peserta_id, mentor_id, creativity_score, program_score, design_score, total_score, created_at, updated_at) 
SELECT 811, id, 90, 92, 90, 88, 90, NOW(), NOW() FROM users WHERE id BETWEEN 9011 AND 9015;

-- E-Raport (Batch & Entries)
INSERT INTO eraport_batches (id, course_id, template_id, semester_id, semester_label, status, created_by, created_at, updated_at) VALUES 
(80, 701, 3, 5, 'Ganjil 2026/2027', 'PUBLISHED', 90, NOW(), NOW()),
(81, 702, 3, 5, 'Ganjil 2026/2027', 'PUBLISHED', 90, NOW(), NOW()),
(82, 703, 3, 5, 'Ganjil 2026/2027', 'PUBLISHED', 90, NOW(), NOW());

INSERT INTO eraport_entries (batch_id, user_id, mentor_id, avg_project_score, logic_score, creativity_score, logic_predicate, creativity_predicate, mentor_note, created_at, updated_at) 
SELECT 80, id, 90, 85, 80, 85, 'A', 'A', 'Sangat baik dalam logika dasar Scratch.', NOW(), NOW() FROM users WHERE id BETWEEN 9001 AND 9005;
INSERT INTO eraport_entries (batch_id, user_id, mentor_id, avg_project_score, logic_score, creativity_score, logic_predicate, creativity_predicate, mentor_note, created_at, updated_at) 
SELECT 81, id, 91, 86, 84, 88, 'A', 'A', 'Mampu membuat game sederhana dengan Unity.', NOW(), NOW() FROM users WHERE id BETWEEN 9006 AND 9010;
INSERT INTO eraport_entries (batch_id, user_id, mentor_id, avg_project_score, logic_score, creativity_score, logic_predicate, creativity_predicate, mentor_note, created_at, updated_at) 
SELECT 82, id, 90, 90, 90, 90, 'A', 'A', 'Mahir dalam manipulasi DOM dan CSS Layout.', NOW(), NOW() FROM users WHERE id BETWEEN 9011 AND 9015;

-- Sertifikat
INSERT INTO certificates (user_id, course_id, kode_sertifikat, file_sertifikat, tanggal_terbit, status, created_at, updated_at) 
SELECT id, 701, CONCAT('CERT-SD-', id), 'sertifikat_dummy.pdf', CURDATE(), 'Diterbitkan', NOW(), NOW() FROM users WHERE id BETWEEN 9001 AND 9005;
INSERT INTO certificates (user_id, course_id, kode_sertifikat, file_sertifikat, tanggal_terbit, status, created_at, updated_at) 
SELECT id, 702, CONCAT('CERT-SMP-', id), 'sertifikat_dummy.pdf', CURDATE(), 'Diterbitkan', NOW(), NOW() FROM users WHERE id BETWEEN 9006 AND 9010;
INSERT INTO certificates (user_id, course_id, kode_sertifikat, file_sertifikat, tanggal_terbit, status, created_at, updated_at) 
SELECT id, 703, CONCAT('CERT-SMA-', id), 'sertifikat_dummy.pdf', CURDATE(), 'Diterbitkan', NOW(), NOW() FROM users WHERE id BETWEEN 9011 AND 9015;

-- =============================================================================
-- 6. DOKUMEN SEKOLAH (School Documents)
-- =============================================================================

INSERT INTO school_documents (sekolah_id, document_type, file_path, file_name, mime_type, file_size, uploaded_by_user_id, created_at, updated_at) VALUES 
(800, 'Legalitas', 'docs/sd_legal.pdf', 'Legalitas_SD.pdf', 'application/pdf', 1024, 8001, NOW(), NOW()),
(801, 'Legalitas', 'docs/smp_legal.pdf', 'Legalitas_SMP.pdf', 'application/pdf', 1024, 8002, NOW(), NOW()),
(802, 'Legalitas', 'docs/sma_legal.pdf', 'Legalitas_SMA.pdf', 'application/pdf', 1024, 8003, NOW(), NOW());

-- =============================================================================
-- 7. UPDATE DATA USERS YANG LEBIH LENGKAP
-- =============================================================================

-- Mentors (ID 90, 91)
UPDATE users SET
    email_verified_at = NOW(),
    verified_by_admin_at = NOW(),
    verified_by_admin_id = 8,
    tanggal_lahir = '1985-05-15',
    jenis_kelamin = 'Laki-laki',
    no_telepon = '081234567800',
    media_sosial = 'https://linkedin.com/in/mentor-alif',
    tempat_lahir = 'Jakarta',
    alamat_tempat_tinggal = 'Jl. Mentor Sejati No. 1, Jakarta',
    instansi = 'Ruang Anagata',
    jabatan = 'Senior Mentor',
    bidang_pengajaran = 'Programming, Game Development',
    divisi = 'Content & Education',
    pendidikan_terakhir = 'S2 Teknik Informatika',
    pekerjaan = 'Full-stack Developer',
    foto_diri = 'uploads/users/mentor_alif.jpg',
    surat_tugas = 'uploads/docs/surat_tugas_alif.pdf'
WHERE id = 90;

UPDATE users SET
    email_verified_at = NOW(),
    verified_by_admin_at = NOW(),
    verified_by_admin_id = 8,
    tanggal_lahir = '1988-11-20',
    jenis_kelamin = 'Laki-laki',
    no_telepon = '081234567801',
    media_sosial = 'https://linkedin.com/in/mentor-budi',
    tempat_lahir = 'Bandung',
    alamat_tempat_tinggal = 'Jl. Pengajar Hebat No. 5, Bandung',
    instansi = 'Ruang Anagata',
    jabatan = 'Mentor Spesialis',
    bidang_pengajaran = 'Web Development, UI/UX',
    divisi = 'Content & Education',
    pendidikan_terakhir = 'S1 Sistem Informasi',
    pekerjaan = 'UI/UX Designer',
    foto_diri = 'uploads/users/mentor_budi.jpg',
    surat_tugas = 'uploads/docs/surat_tugas_budi.pdf'
WHERE id = 91;

-- PIC Sekolah (ID 8001, 8002, 8003)
UPDATE users SET
    email_verified_at = NOW(),
    verified_by_admin_at = NOW(),
    verified_by_admin_id = 8,
    tanggal_lahir = '1978-03-25',
    jenis_kelamin = 'Perempuan',
    no_telepon = '081234567802',
    media_sosial = 'https://linkedin.com/in/pic-sd',
    tempat_lahir = 'Surabaya',
    alamat_tempat_tinggal = 'Jl. Administrator No. 10, Surabaya',
    instansi = 'SD Anagata Nusantara',
    jabatan = 'Kepala Sekolah',
    divisi = 'Manajemen',
    pendidikan_terakhir = 'S2 Pendidikan Dasar',
    pekerjaan = 'Kepala Sekolah SD',
    foto_diri = 'uploads/users/pic_sd.jpg',
    surat_tugas = 'uploads/docs/surat_tugas_picsd.pdf'
WHERE id = 8001;

UPDATE users SET
    email_verified_at = NOW(),
    verified_by_admin_at = NOW(),
    verified_by_admin_id = 8,
    tanggal_lahir = '1975-07-11',
    jenis_kelamin = 'Laki-laki',
    no_telepon = '081234567803',
    media_sosial = 'https://linkedin.com/in/pic-smp',
    tempat_lahir = 'Yogyakarta',
    alamat_tempat_tinggal = 'Jl. Koordinator No. 7, Yogyakarta',
    instansi = 'SMP Anagata Nusantara',
    jabatan = 'Waka Kurikulum',
    divisi = 'Manajemen',
    pendidikan_terakhir = 'S2 Pendidikan Matematika',
    pekerjaan = 'Waka Kurikulum SMP',
    foto_diri = 'uploads/users/pic_smp.jpg',
    surat_tugas = 'uploads/docs/surat_tugas_picsmp.pdf'
WHERE id = 8002;

UPDATE users SET
    email_verified_at = NOW(),
    verified_by_admin_at = NOW(),
    verified_by_admin_id = 8,
    tanggal_lahir = '1972-09-02',
    jenis_kelamin = 'Perempuan',
    no_telepon = '081234567804',
    media_sosial = 'https://linkedin.com/in/pic-sma',
    tempat_lahir = 'Medan',
    alamat_tempat_tinggal = 'Jl. Humas Cerdas No. 3, Medan',
    instansi = 'SMA Anagata Nusantara',
    jabatan = 'Staff Kesiswaan',
    divisi = 'Manajemen',
    pendidikan_terakhir = 'S1 Bimbingan Konseling',
    pekerjaan = 'Staff Kesiswaan SMA',
    foto_diri = 'uploads/users/pic_sma.jpg',
    surat_tugas = 'uploads/docs/surat_tugas_picsma.pdf'
WHERE id = 8003;

-- Siswa SD (ID 9001-9005)
UPDATE users SET
    email_verified_at = NOW(),
    verified_by_admin_at = NOW(),
    verified_by_admin_id = 8,
    tanggal_lahir = 
        CASE id
            WHEN 9001 THEN '2014-01-20'
            WHEN 9002 THEN '2014-03-10'
            WHEN 9003 THEN '2015-02-05'
            WHEN 9004 THEN '2014-07-14'
            WHEN 9005 THEN '2015-04-22'
        END,
    jenis_kelamin = 
        CASE id
            WHEN 9001 THEN 'Laki-laki'
            WHEN 9002 THEN 'Laki-laki'
            WHEN 9003 THEN 'Perempuan'
            WHEN 9004 THEN 'Perempuan'
            WHEN 9005 THEN 'Laki-laki'
        END,
    no_telepon = 
        CASE id
            WHEN 9001 THEN '081234567805'
            WHEN 9002 THEN '081234567806'
            WHEN 9003 THEN '081234567807'
            WHEN 9004 THEN '081234567808'
            WHEN 9005 THEN '081234567809'
        END,
    media_sosial = 
        CASE id
            WHEN 9001 THEN 'https://instagram.com/aditya_p'
            WHEN 9002 THEN 'https://facebook.com/budi_s'
            WHEN 9003 THEN 'https://tiktok.com/citra_k'
            WHEN 9004 THEN 'https://instagram.com/dewi_l'
            WHEN 9005 THEN 'https://facebook.com/eko_w'
        END,
    tempat_lahir = 
        CASE id
            WHEN 9001 THEN 'Jakarta'
            WHEN 9002 THEN 'Bandung'
            WHEN 9003 THEN 'Surabaya'
            WHEN 9004 THEN 'Medan'
            WHEN 9005 THEN 'Yogyakarta'
        END,
    alamat_tempat_tinggal = 
        CASE id
            WHEN 9001 THEN 'Jl. Ceria Anak No. 1, Jakarta'
            WHEN 9002 THEN 'Jl. Belajar Pintar No. 2, Bandung'
            WHEN 9003 THEN 'Jl. Impian Kecil No. 3, Surabaya'
            WHEN 9004 THEN 'Jl. Bermain Gembira No. 4, Medan'
            WHEN 9005 THEN 'Jl. Dunia Warna No. 5, Yogyakarta'
        END,
    pendidikan_terakhir = 'SD',
    pekerjaan = NULL,
    instansi = 'SD Anagata Nusantara',
    jabatan = NULL,
    bidang_pengajaran = NULL,
    divisi = NULL,
    foto_diri = CONCAT('uploads/users/siswa_sd_', id, '.jpg'),
    surat_tugas = NULL
WHERE id BETWEEN 9001 AND 9005;

-- Siswa SMP (ID 9006-9010)
UPDATE users SET
    email_verified_at = NOW(),
    verified_by_admin_at = NOW(),
    verified_by_admin_id = 8,
    tanggal_lahir = 
        CASE id
            WHEN 9006 THEN '2011-06-01'
            WHEN 9007 THEN '2011-08-28'
            WHEN 9008 THEN '2012-01-15'
            WHEN 9009 THEN '2011-10-03'
            WHEN 9010 THEN '2012-05-19'
        END,
    jenis_kelamin = 
        CASE id
            WHEN 9006 THEN 'Laki-laki'
            WHEN 9007 THEN 'Perempuan'
            WHEN 9008 THEN 'Laki-laki'
            WHEN 9009 THEN 'Perempuan'
            WHEN 9010 THEN 'Laki-laki'
        END,
    no_telepon = 
        CASE id
            WHEN 9006 THEN '081234567810'
            WHEN 9007 THEN '081234567811'
            WHEN 9008 THEN '081234567812'
            WHEN 9009 THEN '081234567813'
            WHEN 9010 THEN '081234567814'
        END,
    media_sosial = 
        CASE id
            WHEN 9006 THEN 'https://instagram.com/fajar_r'
            WHEN 9007 THEN 'https://tiktok.com/gita_g'
            WHEN 9008 THEN 'https://facebook.com/hadi_m'
            WHEN 9009 THEN 'https://instagram.com/indah_p'
            WHEN 9010 THEN 'https://tiktok.com/joko_s'
        END,
    tempat_lahir = 
        CASE id
            WHEN 9006 THEN 'Jakarta'
            WHEN 9007 THEN 'Bandung'
            WHEN 9008 THEN 'Surabaya'
            WHEN 9009 THEN 'Medan'
            WHEN 9010 THEN 'Yogyakarta'
        END,
    alamat_tempat_tinggal = 
        CASE id
            WHEN 9006 THEN 'Jl. Inovasi Muda No. 6, Jakarta'
            WHEN 9007 THEN 'Jl. Kreatif Remaja No. 7, Bandung'
            WHEN 9008 THEN 'Jl. Masa Depan Cerah No. 8, Surabaya'
            WHEN 9009 THEN 'Jl. Inspirasi Bangsa No. 9, Medan'
            WHEN 9010 THEN 'Jl. Prestasi Gemilang No. 10, Yogyakarta'
        END,
    pendidikan_terakhir = 'SMP',
    pekerjaan = NULL,
    instansi = 'SMP Anagata Nusantara',
    jabatan = NULL,
    bidang_pengajaran = NULL,
    divisi = NULL,
    foto_diri = CONCAT('uploads/users/siswa_smp_', id, '.jpg'),
    surat_tugas = NULL
WHERE id BETWEEN 9006 AND 9010;

-- Siswa SMA (ID 9011-9015)
UPDATE users SET
    email_verified_at = NOW(),
    verified_by_admin_at = NOW(),
    verified_by_admin_id = 8,
    tanggal_lahir = 
        CASE id
            WHEN 9011 THEN '2008-02-10'
            WHEN 9012 THEN '2008-04-05'
            WHEN 9013 THEN '2009-03-20'
            WHEN 9014 THEN '2008-09-11'
            WHEN 9015 THEN '2009-07-07'
        END,
    jenis_kelamin = 
        CASE id
            WHEN 9011 THEN 'Laki-laki'
            WHEN 9012 THEN 'Perempuan'
            WHEN 9013 THEN 'Laki-laki'
            WHEN 9014 THEN 'Perempuan'
            WHEN 9015 THEN 'Perempuan'
        END,
    no_telepon = 
        CASE id
            WHEN 9011 THEN '081234567815'
            WHEN 9012 THEN '081234567816'
            WHEN 9013 THEN '081234567817'
            WHEN 9014 THEN '081234567818'
            WHEN 9015 THEN '081234567819'
        END,
    media_sosial = 
        CASE id
            WHEN 9011 THEN 'https://linkedin.com/in/kevin_s'
            WHEN 9012 THEN 'https://instagram.com/lina_m'
            WHEN 9013 THEN 'https://facebook.com/mulyadi_a'
            WHEN 9014 THEN 'https://linkedin.com/in/nina_z'
            WHEN 9015 THEN 'https://instagram.com/oki_s'
        END,
    tempat_lahir = 
        CASE id
            WHEN 9011 THEN 'Jakarta'
            WHEN 9012 THEN 'Bandung'
            WHEN 9013 THEN 'Surabaya'
            WHEN 9014 THEN 'Medan'
            WHEN 9015 THEN 'Yogyakarta'
        END,
    alamat_tempat_tinggal = 
        CASE id
            WHEN 9011 THEN 'Jl. Unggul Bangsa No. 11, Jakarta'
            WHEN 9012 THEN 'Jl. Penemu Masa Depan No. 12, Bandung'
            WHEN 9013 THEN 'Jl. Harapan Negara No. 13, Surabaya'
            WHEN 9014 THEN 'Jl. Generasi Emas No. 14, Medan'
            WHEN 9015 THEN 'Jl. Cita-cita Tinggi No. 15, Yogyakarta'
        END,
    pendidikan_terakhir = 'SMA',
    pekerjaan = NULL,
    instansi = 'SMA Anagata Nusantara',
    jabatan = NULL,
    bidang_pengajaran = NULL,
    divisi = NULL,
    foto_diri = CONCAT('uploads/users/siswa_sma_', id, '.jpg'),
    surat_tugas = NULL
WHERE id BETWEEN 9011 AND 9015;

-- =============================================================================
-- 8. INSERT DATA BIODATA (Untuk Mentor dan PIC Sekolah)
-- =============================================================================

INSERT INTO biodata (id, id_user, nip, nama_lengkap, jabatan, divisi, nik, tempat_lahir, tanggal_lahir, foto, data_ktp, data_ttd, no_hp, alamat, tanggal_bergabung, status, foto_3x4, ijazah, nama_bank, nama_pemilik_bank, no_rekening, sertifikat) VALUES
(1, 90, 'NIP-MNT-90', 'Mentor Alif', 'Senior Mentor', 'Content & Education', '3200000000000090', 'Jakarta', '1985-05-15', 'uploads/biodata/foto_alif.jpg', 'uploads/biodata/ktp_alif.pdf', 'uploads/biodata/ttd_alif.png', '081234567800', 'Jl. Mentor Sejati No. 1, Jakarta', '2024-01-01', 'aktif', 'uploads/biodata/foto3x4_alif.jpg', 'uploads/biodata/ijazah_alif.pdf', 'BCA', 'Alif', '1234567890', 'uploads/biodata/sertifikat_alif.pdf'),
(2, 91, 'NIP-MNT-91', 'Mentor Budi', 'Mentor Spesialis', 'Content & Education', '3200000000000091', 'Bandung', '1988-11-20', 'uploads/biodata/foto_budi.jpg', 'uploads/biodata/ktp_budi.pdf', 'uploads/biodata/ttd_budi.png', '081234567801', 'Jl. Pengajar Hebat No. 5, Bandung', '2024-01-01', 'aktif', 'uploads/biodata/foto3x4_budi.jpg', 'uploads/biodata/ijazah_budi.pdf', 'Mandiri', 'Budi', '0987654321', 'uploads/biodata/sertifikat_budi.pdf'),
(3, 8001, 'NIP-PISD-8001', 'PIC SD Anagata', 'Kepala Sekolah', 'Manajemen', '3200000000008001', 'Surabaya', '1978-03-25', 'uploads/biodata/foto_picsd.jpg', 'uploads/biodata/ktp_picsd.pdf', 'uploads/biodata/ttd_picsd.png', '081234567802', 'Jl. Administrator No. 10, Surabaya', '2024-01-10', 'aktif', 'uploads/biodata/foto3x4_picsd.jpg', 'uploads/biodata/ijazah_picsd.pdf', 'BRI', 'PIC SD', '1122334455', 'uploads/biodata/sertifikat_picsd.pdf'),
(4, 8002, 'NIP-PISM-8002', 'PIC SMP Anagata', 'Waka Kurikulum', 'Manajemen', '3200000000008002', 'Yogyakarta', '1975-07-11', 'uploads/biodata/foto_picsmp.jpg', 'uploads/biodata/ktp_picsmp.pdf', 'uploads/biodata/ttd_picsmp.png', '081234567803', 'Jl. Koordinator No. 7, Yogyakarta', '2024-01-11', 'aktif', 'uploads/biodata/foto3x4_picsmp.jpg', 'uploads/biodata/ijazah_picsmp.pdf', 'BNI', 'PIC SMP', '2233445566', 'uploads/biodata/sertifikat_picsmp.pdf'),
(5, 8003, 'NIP-PISM-8003', 'PIC SMA Anagata', 'Staff Kesiswaan', 'Manajemen', '3200000000008003', 'Medan', '1972-09-02', 'uploads/biodata/foto_picsma.jpg', 'uploads/biodata/ktp_picsma.pdf', 'uploads/biodata/ttd_picsma.png', '081234567804', 'Jl. Humas Cerdas No. 3, Medan', '2024-01-12', 'aktif', 'uploads/biodata/foto3x4_picsma.jpg', 'uploads/biodata/ijazah_picsma.pdf', 'CIMB Niaga', 'PIC SMA', '3344556677', 'uploads/biodata/sertifikat_picsma.pdf');

-- =============================================================================
-- 9. INSERT DATA STUDENT_SEMESTERS (Untuk Siswa)
-- =============================================================================

INSERT INTO student_semesters (user_id, kelas_id, semester_id, jenjang_id, status, created_at, updated_at, sekolah_id) VALUES
-- Siswa SD (ID 9001-9005, Kelas ID 3, Jenjang 1, Sekolah 800, Semester 5)
(9001, 3, 5, 1, 'aktif', NOW(), NOW(), 800),
(9002, 3, 5, 1, 'aktif', NOW(), NOW(), 800),
(9003, 3, 5, 1, 'aktif', NOW(), NOW(), 800),
(9004, 3, 5, 1, 'aktif', NOW(), NOW(), 800),
(9005, 3, 5, 1, 'aktif', NOW(), NOW(), 800),
-- Siswa SMP (ID 9006-9010, Kelas ID 2, Jenjang 2, Sekolah 801, Semester 5)
(9006, 2, 5, 2, 'aktif', NOW(), NOW(), 801),
(9007, 2, 5, 2, 'aktif', NOW(), NOW(), 801),
(9008, 2, 5, 2, 'aktif', NOW(), NOW(), 801),
(9009, 2, 5, 2, 'aktif', NOW(), NOW(), 801),
(9010, 2, 5, 2, 'aktif', NOW(), NOW(), 801),
-- Siswa SMA (ID 9011-9015, Kelas ID 8, Jenjang 3, Sekolah 802, Semester 5)
(9011, 8, 5, 3, 'aktif', NOW(), NOW(), 802),
(9012, 8, 5, 3, 'aktif', NOW(), NOW(), 802),
(9013, 8, 5, 3, 'aktif', NOW(), NOW(), 802),
(9014, 8, 5, 3, 'aktif', NOW(), NOW(), 802),
(9015, 8, 5, 3, 'aktif', NOW(), NOW(), 802);


SET FOREIGN_KEY_CHECKS = 1;
COMMIT;
SET AUTOCOMMIT = 1;
