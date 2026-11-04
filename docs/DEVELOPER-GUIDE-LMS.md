# 📚 DOKUMENTASI SISTEM RUANG ANAGATA

> Dokumentasi lengkap seluruh routes, fitur, role, controller, class/function, models, dan view pada sistem LMS Ruang Anagata.

---

## 📋 DAFTAR ISI

1. [Dokumentasi Routes API](#1-dokumentasi-routes-api)
2. [Dokumentasi Fitur & Role](#2-dokumentasi-fitur--role)
3. [Dokumentasi Controller per Route](#3-dokumentasi-controller-per-route)
4. [Dokumentasi Class & Function](#4-dokumentasi-class--function)
5. [Dokumentasi Models](#5-dokumentasi-models)
6. [Dokumentasi View](#6-dokumentasi-view)

---

## REFERENSI ROLE SISTEM

| role_id | Nama Role     | Keterangan                                      |
|---------|---------------|-------------------------------------------------|
| 1       | Admin         | Administrator sistem, akses penuh               |
| 2       | Mentor        | Pengajar / instruktur kursus                    |
| 3       | Peserta       | Siswa / murid yang mengikuti kursus             |
| 4       | Karyawan      | Karyawan internal (divisi APD, MRC, Help Desk)  |
| 6       | Sekolah (PIC) | Penanggung jawab / kepala sekolah               |

---

# 1. DOKUMENTASI ROUTES API

## 1.1 Routes API (`routes/api.php`)

| Method | URL                            | Route Name | Middleware     | Keterangan                              |
|--------|-------------------------------|------------|----------------|-----------------------------------------|
| GET    | `/api/user`                   | -          | auth:sanctum   | Mendapatkan data user yang sedang login |
| GET    | `/api/jenjang/{jenjang}/kelas`| -          | public         | Mendapatkan list kelas berdasarkan jenjang (API JSON) |
| GET    | `/api/ping`                   | -          | public         | Endpoint test koneksi (mengembalikan `pong`) |

---

## 1.2 Routes Autentikasi (`routes/auth.php`)

| Method | URL                                  | Route Name            | Middleware | Keterangan                              |
|--------|-------------------------------------|-----------------------|------------|-----------------------------------------|
| GET    | `/register`                         | register              | guest      | Form registrasi akun baru               |
| POST   | `/register`                         | -                     | guest      | Proses simpan registrasi                |
| GET    | `/login`                            | login                 | guest      | Form login                              |
| POST   | `/login`                            | -                     | guest      | Proses autentikasi login                |
| GET    | `/forgot-password`                  | password.request      | guest      | Form lupa password                      |
| POST   | `/forgot-password`                  | password.email        | guest      | Kirim link reset password via email     |
| GET    | `/reset-password/{token}`           | password.reset        | guest      | Form reset password                     |
| POST   | `/reset-password`                   | password.store        | guest      | Proses simpan password baru             |
| GET    | `/verify-email`                     | verification.notice   | auth       | Halaman notifikasi verifikasi email     |
| GET    | `/verify-email/{id}/{hash}`         | verification.verify   | auth,signed | Proses verifikasi email                |
| POST   | `/email/verification-notification`  | verification.send     | auth       | Kirim ulang email verifikasi            |
| GET    | `/confirm-password`                 | password.confirm      | auth       | Form konfirmasi password                |
| POST   | `/confirm-password`                 | -                     | auth       | Proses konfirmasi password              |
| PUT    | `/password`                         | password.update       | auth       | Update password                         |
| POST   | `/logout`                           | logout                | auth       | Proses logout                           |

---

## 1.3 Routes Web Publik (`routes/web.php` - tanpa auth)

| Method      | URL                           | Route Name              | Middleware       | Keterangan                                 |
|-------------|------------------------------|-------------------------|------------------|--------------------------------------------|
| GET         | `/`                          | -                       | throttle:100,1   | Halaman utama / landing page               |
| GET         | `/koding-ka25`               | koding-ka25             | public           | Halaman landing Koding KA25                |
| GET         | `/kka-paud`                  | kka-paud                | public           | Halaman landing KKA PAUD                   |
| GET         | `/kka-paud/cek-pendaftaran`  | -                       | public           | Cek status pendaftaran KKA PAUD            |
| GET         | `/cek-invoice`               | cek-invoice             | public           | Form cek invoice sekolah                   |
| POST        | `/cek-invoice`               | invoice.check           | public           | Proses pencarian invoice via NPSN          |
| GET/POST    | `/cek-recipt`                | receipt.check           | public           | Cek / tampilkan kwitansi                   |
| GET         | `/cek-invoice-sekolah`       | invoice.ui.form         | public           | Form UI invoice sekolah (alias)            |
| GET         | `/invoice-paud`              | kka-paud.invoice        | public           | Form invoice PAUD                          |
| POST        | `/cek-invoice-paud`          | kka-paud.cekInvoice     | public           | Proses cek invoice PAUD                    |
| GET         | `/kwitansi-paud`             | kka-paud.kwitansi       | public           | Form kwitansi PAUD                         |
| POST        | `/cek-kwitansi-paud`         | kka-paud.cekKwitansi    | public           | Proses cek kwitansi PAUD                   |
| GET         | `/eraport/verify/{token}`    | public.eraport.verify   | public           | Verifikasi keaslian e-raport via token     |
| GET         | `/api/jenjang/{jenjang}/kelas` | get.kelas.by.jenjang | public           | AJAX helper: kelas berdasarkan jenjang     |
| GET         | `/get-kelas-by-jenjang/{id}` | get.kelas.by.jenjang    | public           | AJAX helper biodata: kelas by jenjang      |
| GET         | `/faq`                       | faq                     | public/auth      | Halaman FAQ (redirect berdasarkan role)    |

---

## 1.4 Routes Web - Guest Helpdesk (tanpa auth)

| Method | URL                                   | Route Name                    | Middleware | Keterangan                            |
|--------|--------------------------------------|-------------------------------|------------|---------------------------------------|
| GET    | `/guest/helpdesk/create`             | guest.helpdesk.create         | public     | Form buat tiket helpdesk tamu         |
| POST   | `/guest/helpdesk/store`              | guest.helpdesk.store          | public     | Simpan tiket helpdesk tamu            |
| GET    | `/guest/helpdesk/ticket/{id}`        | guest.helpdesk.show           | public     | Detail tiket tamu                     |
| POST   | `/guest/helpdesk/ticket/{id}/message`| guest.helpdesk.message.store  | public     | Balas tiket tamu                      |
| GET    | `/guest/helpdesk/faq/{id}`           | guest.helpdesk.faq.show       | public     | Lihat FAQ untuk tamu                  |

---

## 1.5 Routes Web - Dashboard

| Method | URL                   | Route Name         | Middleware            | Keterangan                    |
|--------|-----------------------|--------------------|-----------------------|-------------------------------|
| GET    | `/dashboard`          | dashboard          | auth, verified        | Dashboard umum (redirect hub) |
| GET    | `/admin/dashboard`    | admin.dashboard    | auth, AdminMiddleware | Dashboard admin               |
| GET    | `/peserta/dashboard`  | peserta.dashboard  | auth, verified, PesertaMiddleware | Dashboard peserta |
| GET    | `/Karyawan/dashboard` | karyawan.dashboard | KaryawanMiddleware    | Dashboard karyawan            |
| GET    | `/mentor/dashboard`   | mentor.dashboard   | MentorMiddleware      | Dashboard mentor              |
| GET    | `/sekolah/dashboard`  | sekolah.dashboard  | auth, verified, SekolahMiddleware | Dashboard sekolah |

---

## 1.6 Routes Web - Manajemen User (Admin)

| Method | URL                           | Route Name            | Middleware             | Keterangan                        |
|--------|------------------------------|-----------------------|------------------------|-----------------------------------|
| GET    | `/users`                     | users.index           | auth, AdminMiddleware  | Daftar semua user                 |
| GET    | `/users/create`              | users.create          | auth, AdminMiddleware  | Form tambah user baru             |
| POST   | `/users`                     | users.store           | auth, AdminMiddleware  | Simpan user baru                  |
| GET    | `/users/{id}`                | users.show            | auth, AdminMiddleware  | Detail user                       |
| GET    | `/users/{id}/edit`           | users.edit            | auth, AdminMiddleware  | Form edit user                    |
| PUT    | `/users/{id}`                | users.update          | auth, AdminMiddleware  | Update data user                  |
| DELETE | `/users/{id}`                | users.destroy         | auth, AdminMiddleware  | Hapus user (soft delete)          |
| POST   | `/users/users/{id}/restore`  | users.restore         | auth, AdminMiddleware  | Pulihkan user yang dihapus        |
| GET    | `/users/import/csv`          | users.import.form     | auth, AdminMiddleware  | Form import user via CSV          |
| POST   | `/users/import/csv`          | users.import          | auth, AdminMiddleware  | Proses import user dari CSV       |
| POST   | `/admin/users/{id}/verify-admin` | admin.users.verifyByAdmin | auth, AdminMiddleware | Verifikasi akun user oleh admin |
| GET    | `/admin/users`               | admin.users.index     | auth, AdminMiddleware  | (resource duplicate) Daftar user  |

---

## 1.7 Routes Web - Profil

| Method | URL          | Route Name      | Middleware      | Keterangan              |
|--------|-------------|-----------------|-----------------|-------------------------|
| GET    | `/profile`   | profile.edit    | auth, verified  | Form edit profil        |
| PATCH  | `/profile`   | profile.update  | auth, verified  | Update profil           |
| DELETE | `/profile`   | profile.destroy | auth, verified  | Hapus profil            |

---

## 1.8 Routes Web - Biodata

| Method | URL                     | Route Name     | Middleware      | Keterangan              |
|--------|------------------------|----------------|-----------------|-------------------------|
| GET    | `/biodata`             | biodata.index  | auth, verified  | Lihat biodata sendiri   |
| GET    | `/biodata/{id}/edit`   | biodata.edit   | auth, verified  | Form edit biodata       |
| PUT    | `/biodata/{id}`        | biodata.update | auth, verified  | Update biodata          |

---

## 1.9 Routes Web - Jenjang (Admin)

| Method | URL                       | Route Name       | Middleware                     | Keterangan             |
|--------|--------------------------|------------------|--------------------------------|------------------------|
| GET    | `/jenjang`               | jenjang.index    | auth, verified, AdminMiddleware| Daftar jenjang         |
| GET    | `/jenjang/create`        | jenjang.create   | auth, verified, AdminMiddleware| Form tambah jenjang    |
| POST   | `/jenjang`               | jenjang.store    | auth, verified, AdminMiddleware| Simpan jenjang baru    |
| GET    | `/jenjang/{id}`          | jenjang.show     | auth, verified, AdminMiddleware| Detail jenjang         |
| GET    | `/jenjang/{id}/edit`     | jenjang.edit     | auth, verified, AdminMiddleware| Form edit jenjang      |
| PUT    | `/jenjang/{id}`          | jenjang.update   | auth, verified, AdminMiddleware| Update jenjang         |
| DELETE | `/jenjang/{id}`          | jenjang.destroy  | auth, verified, AdminMiddleware| Hapus jenjang          |
| POST   | `/jenjang/{id}/restore`  | jenjang.restore  | auth, verified, AdminMiddleware| Pulihkan jenjang       |

---

## 1.10 Routes Web - Kategori (Admin)

| Method | URL                         | Route Name         | Middleware                     | Keterangan            |
|--------|----------------------------|--------------------|--------------------------------|-----------------------|
| GET    | `/kategori`                | kategori.index     | auth, verified, AdminMiddleware| Daftar kategori       |
| GET    | `/kategori/create`         | kategori.create    | auth, verified, AdminMiddleware| Form tambah kategori  |
| POST   | `/kategori`                | kategori.store     | auth, verified, AdminMiddleware| Simpan kategori baru  |
| GET    | `/kategori/{id}`           | kategori.show      | auth, verified, AdminMiddleware| Detail kategori       |
| GET    | `/kategori/{id}/edit`      | kategori.edit      | auth, verified, AdminMiddleware| Form edit kategori    |
| PUT    | `/kategori/{id}`           | kategori.update    | auth, verified, AdminMiddleware| Update kategori       |
| DELETE | `/kategori/{id}`           | kategori.destroy   | auth, verified, AdminMiddleware| Hapus kategori        |
| POST   | `/kategori/{id}/restore`   | kategori.restore   | auth, verified, AdminMiddleware| Pulihkan kategori     |

---

## 1.11 Routes Web - Semester

| Method | URL                    | Route Name        | Middleware      | Keterangan          |
|--------|------------------------|-------------------|-----------------|---------------------|
| GET    | `/semester`            | semester.index    | auth, verified  | Daftar semester     |
| GET    | `/semester/create`     | semester.create   | auth, verified  | Form tambah semester|
| POST   | `/semester`            | semester.store    | auth, verified  | Simpan semester baru|
| GET    | `/semester/{semester}` | semester.show     | auth, verified  | Detail semester     |
| GET    | `/semester/{semester}/edit` | semester.edit | auth, verified | Form edit semester  |
| PUT    | `/semester/{semester}` | semester.update   | auth, verified  | Update semester     |
| DELETE | `/semester/{semester}` | semester.destroy  | auth, verified  | Hapus semester      |

---

## 1.12 Routes Web - Program

| Method | URL                    | Route Name      | Middleware | Keterangan          |
|--------|------------------------|-----------------|------------|---------------------|
| GET    | `/program`             | program.index   | -          | Daftar program      |
| GET    | `/program/create`      | program.create  | -          | Form tambah program |
| POST   | `/program`             | program.store   | -          | Simpan program baru |
| GET    | `/program/{program}`   | program.show    | -          | Detail program      |
| GET    | `/program/{program}/edit` | program.edit | -          | Form edit program   |
| PUT    | `/program/{program}`   | program.update  | -          | Update program      |
| DELETE | `/program/{program}`   | program.destroy | -          | Hapus program       |
| POST   | `/program/{id}/restore`| program.restore | -          | Pulihkan program    |

---

## 1.13 Routes Web - Kelas (Admin)

| Method | URL                           | Route Name          | Middleware             | Keterangan            |
|--------|------------------------------|---------------------|------------------------|-----------------------|
| GET    | `/admin/kelas`               | admin.kelas.index   | auth, AdminMiddleware  | Daftar kelas          |
| GET    | `/admin/kelas/create`        | admin.kelas.create  | auth, AdminMiddleware  | Form tambah kelas     |
| POST   | `/admin/kelas`               | admin.kelas.store   | auth, AdminMiddleware  | Simpan kelas baru     |
| GET    | `/admin/kelas/{kelas}`       | admin.kelas.show    | auth, AdminMiddleware  | Detail kelas          |
| GET    | `/admin/kelas/{kelas}/edit`  | admin.kelas.edit    | auth, AdminMiddleware  | Form edit kelas       |
| PUT    | `/admin/kelas/{kelas}`       | admin.kelas.update  | auth, AdminMiddleware  | Update kelas          |
| DELETE | `/admin/kelas/{kelas}`       | admin.kelas.destroy | auth, AdminMiddleware  | Hapus kelas           |
| POST   | `/admin/kelas/{kelas}/restore`| admin.kelas.restore| auth, AdminMiddleware  | Pulihkan kelas        |

---

## 1.14 Routes Web - Sekolah (Admin)

| Method | URL                                  | Route Name                   | Middleware             | Keterangan                      |
|--------|-------------------------------------|------------------------------|------------------------|---------------------------------|
| GET    | `/admin/sekolah`                    | admin.sekolah.index          | auth, AdminMiddleware  | Daftar sekolah                  |
| GET    | `/admin/sekolah/create`             | admin.sekolah.create         | auth, AdminMiddleware  | Form tambah sekolah             |
| POST   | `/admin/sekolah`                    | admin.sekolah.store          | auth, AdminMiddleware  | Simpan sekolah baru             |
| GET    | `/admin/sekolah/{id}`               | admin.sekolah.show           | auth, AdminMiddleware  | Detail sekolah                  |
| GET    | `/admin/sekolah/{id}/edit`          | admin.sekolah.edit           | auth, AdminMiddleware  | Form edit sekolah               |
| PUT    | `/admin/sekolah/{id}`               | admin.sekolah.update         | auth, AdminMiddleware  | Update sekolah                  |
| DELETE | `/admin/sekolah/{id}`               | admin.sekolah.destroy        | auth, AdminMiddleware  | Hapus sekolah                   |
| POST   | `/admin/sekolah/{id}/restore`       | admin.sekolah.restore        | auth, AdminMiddleware  | Pulihkan sekolah                |
| PUT    | `/admin/sekolah/{id}/update-peserta`| admin.sekolah.update-peserta | auth, AdminMiddleware  | Update daftar peserta sekolah   |

---

## 1.15 Routes Web - Kursus (Courses)

### Admin & Karyawan APD

| Method | URL                               | Route Name               | Middleware                        | Keterangan                            |
|--------|----------------------------------|--------------------------|-----------------------------------|---------------------------------------|
| GET    | `/courses`                       | courses.index            | auth, verified, AdminMiddleware   | Daftar kursus (Admin)                 |
| GET    | `/courses/create`                | courses.create           | auth, verified, AdminMiddleware   | Form tambah kursus                    |
| POST   | `/courses`                       | courses.store            | auth, verified, AdminMiddleware   | Simpan kursus baru                    |
| GET    | `/courses/{id}`                  | courses.show             | auth, verified, AdminMiddleware   | Detail kursus                         |
| GET    | `/courses/{course}/edit`         | courses.edit             | auth, verified, AdminMiddleware   | Form edit kursus                      |
| PUT    | `/courses/{course}`              | courses.update           | auth, verified, AdminMiddleware   | Update kursus                         |
| DELETE | `/courses/{course}`              | courses.destroy          | auth, verified, AdminMiddleware   | Hapus kursus                          |
| POST   | `/courses/{id}/restore`          | courses.restore          | auth, verified, AdminMiddleware   | Pulihkan kursus                       |
| GET    | `/courses/search-mentor`         | courses.searchMentor     | auth, verified                    | AJAX search mentor (Select2)          |
| GET    | `/courses/search-peserta`        | courses.searchPeserta    | auth, verified, AdminMiddleware   | AJAX search peserta                   |
| POST   | `/courses/{course}/upload-silabus`| courses.uploadSilabus   | auth, verified, AdminMiddleware   | Upload/simpan link silabus            |
| GET    | `/courses/{course}/silabus`      | courses.showSilabus      | auth, verified, AdminMiddleware   | Tampilkan silabus admin               |
| POST   | `/courses/{course}/upload-rpp`   | courses.uploadRpp        | auth, verified, AdminMiddleware   | Simpan link RPP                       |

### Peserta

| Method | URL                                    | Route Name              | Middleware                           | Keterangan                          |
|--------|---------------------------------------|-------------------------|--------------------------------------|-------------------------------------|
| GET    | `/peserta/kursus`                     | courses.indexpeserta    | PesertaMiddleware                    | Daftar kursus yang diikuti peserta  |
| GET    | `/peserta/kursus/{course}`            | courses.showPeserta     | PesertaMiddleware                    | Detail kursus untuk peserta         |
| GET    | `/peserta/kursus/{courseId}/lesson/{lessonId}` | courses.showLesson | PesertaMiddleware             | Detail materi kursus untuk peserta  |
| GET    | `/peserta/gabung-kursus`              | courses.joinPeserta     | auth, PesertaMiddleware              | Form gabung kursus via kode         |
| POST   | `/peserta/gabung-kursus`              | courses.joinPeserta.submit | auth, PesertaMiddleware           | Proses gabung kursus via kode       |
| GET    | `/peserta/kursus/{course}/overview`   | peserta.kursus.overview | auth, PesertaMiddleware              | Overview kursus peserta             |
| GET    | `/peserta/kursus/{course}/meetings`   | peserta.kursus.meetings | auth, PesertaMiddleware              | Daftar pertemuan untuk peserta      |
| GET    | `/peserta/kursus/{course}/assignments`| peserta.kursus.assignments| auth, PesertaMiddleware            | Daftar tugas untuk peserta          |
| GET    | `/peserta/kursus/{course}/projects`   | peserta.kursus.projects | auth, PesertaMiddleware              | Daftar project untuk peserta        |

### Mentor

| Method | URL                                  | Route Name              | Middleware                          | Keterangan                          |
|--------|-------------------------------------|-------------------------|-------------------------------------|-------------------------------------|
| GET    | `/mentor/kursus`                    | mentor.kursus.index     | auth, MentorMiddleware              | Daftar kursus yang diajar mentor    |
| GET    | `/mentor/kursus/{course}`           | mentor.kursus.show      | auth, MentorMiddleware              | Detail kursus mentor                |
| GET    | `/mentor/kursus/{course}/lesson/{lesson}` | mentor.kursus.lesson.show | auth, MentorMiddleware       | Detail materi kursus mentor         |
| GET    | `/mentor/kursus/{course}/overview`  | kursus.mentor.overview  | auth, MentorOrPesertaMiddleware     | Overview kursus mentor              |
| GET    | `/mentor/kursus/{course}/assignment`| kursus.mentor.assignment| auth, MentorOrPesertaMiddleware     | Halaman tugas mentor                |
| GET    | `/mentor/kursus/{id}/silabus`       | kursus.mentor.silabus   | auth, MentorOrPesertaMiddleware     | Lihat silabus                       |
| GET    | `/mentor/kursus/{id}/silabus-preview`| kursus.mentor.silabus.preview | auth, MentorOrPesertaMiddleware | Preview file silabus PDF           |
| GET    | `/mentor/kursus/{course}/project`   | kursus.mentor.project   | auth, MentorOrPesertaMiddleware     | Project dalam kursus                |
| GET    | `/mentor/kursus/{course}/peserta`   | kursus.mentor.peserta   | auth, MentorOrPesertaMiddleware     | Daftar peserta kursus               |

### Karyawan APD

| Method | URL                               | Route Name              | Middleware                   | Keterangan                |
|--------|----------------------------------|-------------------------|------------------------------|---------------------------|
| GET    | `/karyawan/kursus`               | courses.apd.index       | auth, DivisiMiddleware:APD   | Daftar kursus (APD)       |
| GET    | `/karyawan/kursus/create`        | courses.apd.create      | auth, DivisiMiddleware:APD   | Form tambah kursus (APD)  |
| GET    | `/karyawan/kursus/{id}`          | courses.apd.show        | auth, DivisiMiddleware:APD   | Detail kursus (APD)       |
| GET    | `/karyawan/kursus/{course}/edit` | courses.apd.edit        | auth, DivisiMiddleware:APD   | Form edit kursus (APD)    |
| PUT    | `/karyawan/kursus/{course}`      | courses.apd.update      | auth, DivisiMiddleware:APD   | Update kursus (APD)       |
| DELETE | `/karyawan/kursus/{course}`      | courses.apd.destroy     | auth, DivisiMiddleware:APD   | Hapus kursus (APD)        |
| POST   | `/karyawan/kursus/{id}/restore`  | courses.apd.restore     | auth, DivisiMiddleware:APD   | Pulihkan kursus (APD)     |

---

## 1.16 Routes Web - Peserta Kursus (Participants)

| Method | URL                                              | Route Name                      | Middleware                       | Keterangan                      |
|--------|------------------------------------------------|---------------------------------|----------------------------------|----------------------------------|
| GET    | `/courses/{course}/formparticipant`             | courses.formparticipant         | auth, verified, AdminMiddleware  | Form tambah peserta ke kursus    |
| POST   | `/courses/{course}/participants`                | courses.participants.store      | auth, verified, AdminMiddleware  | Simpan peserta ke kursus         |
| GET    | `/courses/search-peserta`                       | courses.participants.search     | auth, verified, AdminMiddleware  | AJAX search peserta belum daftar |
| PUT    | `/courses/{course}/participants/{user}/status`  | courses.participants.updateStatus | auth, verified, AdminMiddleware| Update status enrollment         |
| DELETE | `/courses/{course}/participants/{user}`         | courses.participants.destroy    | auth, verified, AdminMiddleware  | Hapus peserta dari kursus        |

---

## 1.17 Routes Web - Pertemuan (Meetings)

| Method | URL                                              | Route Name               | Middleware                       | Keterangan                    |
|--------|------------------------------------------------|--------------------------|----------------------------------|-------------------------------|
| GET    | `/admin/courses/{course}/meetings/create`       | meetings.create          | auth, AdminMiddleware            | Form tambah pertemuan         |
| POST   | `/admin/courses/{course}/meetings`              | meetings.store           | auth, AdminMiddleware            | Simpan pertemuan baru         |
| GET    | `/admin/courses/{course}/meetings/{meeting}/edit`| meetings.edit           | auth, AdminMiddleware            | Form edit pertemuan           |
| PUT    | `/admin/courses/{course}/meetings/{meeting}`    | meetings.update          | auth, AdminMiddleware            | Update pertemuan              |
| DELETE | `/admin/courses/{course}/meetings/{meeting}`    | meetings.destroy         | auth, AdminMiddleware            | Hapus pertemuan               |
| GET    | `/courses/{course}/meetings/{meeting}`          | kursus.pertemuan.show    | auth, MentorOrPesertaMiddleware  | Detail/lihat pertemuan        |

---

## 1.18 Routes Web - Materi (Lessons)

| Method | URL                                                 | Route Name                    | Middleware                       | Keterangan              |
|--------|---------------------------------------------------|-------------------------------|----------------------------------|-------------------------|
| GET    | `/courses/{course}/lessons/create`                 | courses.admin.createLessonForm| auth, verified, AdminMiddleware  | Form tambah materi      |
| POST   | `/courses/{course}/lessons`                        | courses.admin.storeLesson     | auth, verified, AdminMiddleware  | Simpan materi baru      |
| GET    | `/courses/{course}/lessons/{lesson}/edit`          | courses.admin.editLesson      | auth, verified, AdminMiddleware  | Form edit materi        |
| PUT    | `/courses/{course}/lessons/{lesson}`               | courses.admin.updateLesson    | auth, verified, AdminMiddleware  | Update materi           |
| DELETE | `/courses/{course}/lessons/{lesson}`               | courses.admin.deleteLesson    | auth, verified, AdminMiddleware  | Hapus materi            |
| GET    | `/courses/{course}/lessons/{lesson}`               | courses.admin.showLesson      | auth, verified, AdminMiddleware  | Detail materi (admin)   |

---

## 1.19 Routes Web - Absensi (Attendance)

### Admin

| Method | URL                            | Route Name                  | Middleware              | Keterangan                    |
|--------|-------------------------------|-----------------------------|--------------------------|---------------------------------|
| GET    | `/admin/attendances`          | attendances.admin.index     | auth, verified          | Rekap semua absensi (admin)   |
| GET    | `/admin/attendances/{attendance}` | attendances.admin.show   | auth, verified          | Detail absensi (admin)        |
| POST   | `/admin/attendances/export`   | attendances.admin.export    | auth, verified          | Export absensi ke Excel       |

### Mentor & Peserta (Absensi Mandiri)

| Method | URL                                    | Route Name                    | Middleware                      | Keterangan                             |
|--------|---------------------------------------|-------------------------------|----------------------------------|----------------------------------------|
| GET    | `/absensi`                            | attendances.index             | auth, MentorOrPesertaMiddleware  | Daftar absensi milik sendiri           |
| GET    | `/absensi/kursus`                     | attendances.courses           | auth, MentorOrPesertaMiddleware  | Pilih kursus untuk absensi             |
| GET    | `/absensi/kegiatan`                   | attendances.activities        | auth, MentorOrPesertaMiddleware  | Daftar kegiatan untuk absensi          |
| GET    | `/absensi/create/{course}`            | attendances.create            | auth, MentorOrPesertaMiddleware  | Form absensi kursus                    |
| GET    | `/absensi/kegiatan/{activity}/buat`   | attendances.activity.create   | auth, MentorOrPesertaMiddleware  | Form absensi kegiatan                  |
| POST   | `/absensi/kegiatan/{activity}/simpan` | attendances.activity.store    | auth, MentorOrPesertaMiddleware  | Simpan absensi kegiatan                |
| POST   | `/absensi/store`                      | attendances.store             | auth, MentorOrPesertaMiddleware  | Simpan absensi kursus                  |
| GET    | `/absensi/rekap`                      | attendances.rekap             | auth, MentorOrPesertaMiddleware  | Rekap absensi pribadi                  |
| GET    | `/absensi/{course}/input`             | attendances.input             | auth, MentorOrPesertaMiddleware  | Form input absensi peserta (by mentor) |
| POST   | `/absensi/{course}/store`             | attendances.storeInput        | auth, MentorOrPesertaMiddleware  | Simpan input absensi peserta           |

### Mentor - Absen per Pertemuan

| Method | URL                                              | Route Name                        | Middleware             | Keterangan                           |
|--------|------------------------------------------------|-----------------------------------|------------------------|--------------------------------------|
| GET    | `/mentor/attendances`                           | mentor.attendances.index          | auth, MentorMiddleware | Daftar kursus mentor untuk absen     |
| GET    | `/mentor/attendances/{course}/select-meeting`   | mentor.attendances.select_meeting | auth, MentorMiddleware | Pilih pertemuan yang akan diabsenkan |
| GET    | `/mentor/attendances/{course}/{meeting}/create` | mentor.attendances.create         | auth, MentorMiddleware | Form absensi peserta per pertemuan   |
| POST   | `/mentor/attendances`                           | mentor.attendances.store          | auth, MentorMiddleware | Simpan absensi peserta per pertemuan |
| GET    | `/mentor/attendances/{course}/history`          | mentor.attendances.history        | auth, MentorMiddleware | Riwayat absensi per kursus           |

### Mentor - Absen Diri Sendiri

| Method | URL                                         | Route Name              | Middleware             | Keterangan                             |
|--------|-------------------------------------------|-------------------------|------------------------|----------------------------------------|
| GET    | `/mentor/absen`                           | mentor.absen.courses    | auth, MentorMiddleware | Pilih kursus untuk absen diri          |
| GET    | `/mentor/absen/{course}/meetings`         | mentor.absen.meetings   | auth, MentorMiddleware | Pilih pertemuan untuk absen diri       |
| GET    | `/mentor/absen/{course}/meetings/{meeting}`| mentor.absen.create    | auth, MentorMiddleware | Form absen diri mentor                 |
| POST   | `/mentor/absen`                           | mentor.absen.store      | auth, MentorMiddleware | Simpan absen diri mentor               |

### Sekolah

| Method | URL                             | Route Name                  | Middleware              | Keterangan                       |
|--------|--------------------------------|-----------------------------|--------------------------|---------------------------------|
| GET    | `/sekolah/attendances`         | attendances.sekolah.index   | auth, SekolahMiddleware  | Daftar absensi peserta sekolah  |
| GET    | `/sekolah/attendances/{attendance}` | attendances.sekolah.show | auth, SekolahMiddleware | Detail absensi peserta sekolah |

---

## 1.20 Routes Web - Penilaian (Scores)

| Method | URL                                              | Route Name              | Middleware                      | Keterangan                          |
|--------|------------------------------------------------|-------------------------|---------------------------------|-------------------------------------|
| GET    | `/mentor/kursus/{course}/scores`               | mentor.scores.index     | auth, MentorOrPesertaMiddleware | Daftar pertemuan untuk input nilai  |
| GET    | `/mentor/{course}/{meeting}/input`             | mentor.scores.input     | auth, MentorOrPesertaMiddleware | Form input nilai per pertemuan      |
| POST   | `/mentor/scores/{course}/{meeting}/store`      | mentor.scores.store     | auth, MentorOrPesertaMiddleware | Simpan nilai                        |
| GET    | `/rekap-nilai/{course}`                        | mentor.scores.recap     | auth, MentorOrPesertaMiddleware | Rekap nilai kursus                  |
| GET    | `/rekap-nilai/{course}/export-excel`           | mentor.scores.export.excel | auth, MentorOrPesertaMiddleware | Export rekap nilai ke Excel      |
| GET    | `/rekap-nilai/{course}/export-pdf`             | mentor.scores.export.pdf | auth, MentorOrPesertaMiddleware | Export rekap nilai ke PDF          |

---

## 1.21 Routes Web - Tugas & Submission

| Method | URL                                   | Route Name                | Middleware                      | Keterangan                    |
|--------|--------------------------------------|---------------------------|---------------------------------|-------------------------------|
| POST   | `/{course}/assignment/store`          | kursus.mentor.assignment.store | auth, MentorOrPesertaMiddleware | Buat/simpan tugas baru    |
| GET    | `/mentor/assignment/{assignment}/submissions` | mentor.assignment.submissions | auth, MentorOrPesertaMiddleware | Lihat submission tugas  |
| GET    | `/assignments`                        | assignments.index         | auth, PesertaMiddleware         | Daftar tugas peserta          |
| GET    | `/assignments/{assignment}/submit`    | assignments.submit.form   | auth, PesertaMiddleware         | Form submit tugas             |
| POST   | `/assignments/{assignment}/submit`    | assignments.submit        | auth, PesertaMiddleware         | Kirim jawaban tugas           |
| POST   | `/assignments/{assignment}/update`    | assignments.update        | auth, PesertaMiddleware         | Update jawaban tugas          |

---

## 1.22 Routes Web - Project

| Method | URL                                       | Route Name                    | Middleware                      | Keterangan                          |
|--------|------------------------------------------|-------------------------------|----------------------------------|------------------------------------|
| GET    | `/admin/projects`                        | admin.projects.index          | auth, AdminMiddleware            | Daftar project (admin)             |
| GET    | `/admin/projects/{project}`              | projects.admin.show           | auth, AdminMiddleware            | Detail project (admin)             |
| GET    | `/projects/peserta`                      | projects.peserta.index        | auth, PesertaMiddleware          | Daftar project peserta             |
| GET    | `/projects/{project}`                    | projects.peserta.show         | auth, PesertaMiddleware          | Detail project peserta             |
| GET    | `/projects/peserta/create`               | projects.peserta.create       | auth, PesertaMiddleware          | Form buat project baru             |
| POST   | `/projects/peserta`                      | projects.peserta.store        | auth, PesertaMiddleware          | Simpan project baru                |
| GET    | `/projects/peserta/{project}/edit`       | projects.peserta.edit         | auth, PesertaMiddleware          | Form edit project                  |
| PUT    | `/projects/peserta/{project}`            | projects.peserta.update       | auth, PesertaMiddleware          | Update project                     |
| DELETE | `/projects/peserta/{project}`            | projects.peserta.destroy      | auth, PesertaMiddleware          | Hapus project                      |
| GET    | `/courses/{course}/projects/create`      | projects.peserta.createCourse | -                                | Form buat project dari kursus      |
| POST   | `/courses/{course}/projects/store`       | projects.peserta.storeCourse  | -                                | Simpan project dari kursus         |
| GET    | `/courses/{course}/projects/{project}/show` | projects.peserta.showCourse | -                                | Detail project dalam kursus        |
| GET    | `/mentor/projects`                       | mentor.projects.index         | auth, MentorMiddleware           | Daftar project (mentor)            |
| GET    | `/mentor/projects/{project}`             | mentor.projects.show          | auth, MentorMiddleware           | Detail project (mentor)            |
| GET    | `/karyawan/projects`                     | karyawan.projects.index       | auth, DivisiMiddleware:APD,MRC   | Daftar project (karyawan)          |
| GET    | `/karyawan/projects/{project}`           | karyawan.projects.show        | auth, DivisiMiddleware:APD,MRC   | Detail project (karyawan)          |

---

## 1.23 Routes Web - Jurnal / Catatan Mentor (Mentor Notes)

| Method | URL                               | Route Name               | Middleware             | Keterangan                          |
|--------|----------------------------------|--------------------------|------------------------|-------------------------------------|
| GET    | `/mentor/notes`                  | mentor.notes.index       | auth, MentorMiddleware | Daftar kursus untuk jurnal          |
| GET    | `/mentor/notes/{course}/meetings`| mentor.notes.meetings    | auth, MentorMiddleware | Daftar pertemuan untuk jurnal       |
| GET    | `/mentor/notes/create/{meeting}` | mentor.notes.create      | auth, MentorMiddleware | Form buat catatan pertemuan         |
| POST   | `/mentor/notes/store/{meeting}`  | mentor.notes.store       | auth, MentorMiddleware | Simpan catatan pertemuan            |
| GET    | `/mentor/notes/show/{meeting}`   | mentor.notes.show        | auth, MentorMiddleware | Detail catatan pertemuan            |
| GET    | `/mentor/notes/edit/{meeting}`   | mentor.notes.edit        | auth, MentorMiddleware | Form edit catatan pertemuan         |
| PUT    | `/mentor/notes/update/{meeting}` | mentor.notes.update      | auth, MentorMiddleware | Update catatan pertemuan            |

### Admin - Lihat Catatan Mentor

| Method | URL                                   | Route Name          | Middleware             | Keterangan                             |
|--------|--------------------------------------|---------------------|------------------------|----------------------------------------|
| GET    | `/admin/mentor-notes`                | admin.notes.index   | AdminMiddleware        | Daftar kursus (lihat catatan mentor)   |
| GET    | `/admin/mentor-notes/course/{course}`| admin.notes.meetings| AdminMiddleware        | Daftar pertemuan dengan catatan        |
| GET    | `/admin/mentor-notes/meeting/{meeting}` | admin.notes.show | AdminMiddleware        | Detail catatan mentor per pertemuan    |

### Sekolah - Lihat Catatan Mentor

| Method | URL                                          | Route Name                      | Middleware              | Keterangan                               |
|--------|---------------------------------------------|---------------------------------|--------------------------|------------------------------------------|
| GET    | `/sekolah/mentor-notes`                     | sekolah.mentor-notes.index      | auth, SekolahMiddleware  | Daftar kursus (lihat catatan mentor)     |
| GET    | `/sekolah/mentor-notes/{course}/meetings`   | sekolah.mentor-notes.meetings   | auth, SekolahMiddleware  | Daftar pertemuan dengan catatan          |
| GET    | `/sekolah/mentor-notes/meeting/{meeting}`   | sekolah.mentor-notes.show       | auth, SekolahMiddleware  | Detail catatan mentor per pertemuan      |

---

## 1.24 Routes Web - Laporan Nilai (Score Reports)

### Mentor

| Method | URL                                              | Route Name                   | Middleware             | Keterangan                        |
|--------|------------------------------------------------|------------------------------|------------------------|-----------------------------------|
| GET    | `/mentor/laporan/nilai`                         | mentor.score.index           | auth, MentorMiddleware | Laporan nilai kursus mentor       |
| GET    | `/mentor/mentor/scores/{course_id}/report`      | mentor.score.showReport      | auth, MentorMiddleware | Detail laporan nilai kursus       |
| GET    | `/mentor/mentor/scores/student/{student}`       | mentor.score.student         | auth, MentorMiddleware | Laporan nilai individual siswa    |
| GET    | `/mentor/mentor/scores/{course}/export-excel`   | mentor.score.exportExcel     | auth, MentorMiddleware | Export nilai ke Excel             |
| GET    | `/mentor/export/pdf/{id}`                       | mentor.score.exportPdf       | auth, MentorMiddleware | Export nilai ke PDF               |

### Admin

| Method | URL                               | Route Name                   | Middleware             | Keterangan                     |
|--------|----------------------------------|------------------------------|------------------------|--------------------------------|
| GET    | `/admin/reports/nilai`           | admin.reports.nilai.index    | auth, AdminMiddleware  | Daftar kursus untuk laporan    |
| GET    | `/admin/reports/nilai/{course}`  | admin.reports.nilai.show     | auth, AdminMiddleware  | Detail laporan nilai kursus    |
| GET    | `/admin/reports/nilai/{course}/edit` | admin.reports.nilai.edit | auth, AdminMiddleware  | Edit nilai kursus              |
| PUT    | `/admin/reports/nilai/{course}`  | admin.reports.nilai.update   | auth, AdminMiddleware  | Simpan perubahan nilai         |
| GET    | `/admin/reports/nilai/{course}/export` | admin.reports.nilai.export | auth, AdminMiddleware | Export nilai Excel (admin)   |
| GET    | `/admin/reports/nilai/{course}/export-pdf` | admin.reports.nilai.export-pdf | auth, AdminMiddleware | Export nilai PDF (admin) |

### Sekolah

| Method | URL                                     | Route Name                   | Middleware              | Keterangan                       |
|--------|-----------------------------------------|------------------------------|--------------------------|----------------------------------|
| GET    | `/sekolah/reports/nilai`                | sekolah.reports.nilai.index  | auth, SekolahMiddleware  | Laporan nilai peserta sekolah    |
| GET    | `/sekolah/reports/nilai/{course}`       | sekolah.reports.nilai.show   | auth, SekolahMiddleware  | Detail laporan nilai             |
| GET    | `/sekolah/reports/nilai/{course}/export`| sekolah.reports.nilai.export | auth, SekolahMiddleware  | Export laporan nilai Excel       |
| GET    | `/sekolah/reports/nilai/{course}/export-pdf` | sekolah.reports.nilai.export-pdf | auth, SekolahMiddleware | Export laporan nilai PDF    |
| GET    | `/sekolah/reports/nilai/{id}`           | sekolah.reports.nilai.index  | auth, SekolahMiddleware  | Tambahan lihat nilai per peserta |
| GET    | `/sekolah/reports/nilai/{id}/export`    | sekolah.reports.nilai.export | auth, SekolahMiddleware  | Export nilai individual          |

---

## 1.25 Routes Web - Laporan Absensi Mentor

| Method | URL                                                      | Route Name                        | Middleware             | Keterangan                            |
|--------|--------------------------------------------------------|-----------------------------------|------------------------|---------------------------------------|
| GET    | `/mentor/laporan/absensi-mentor`                        | mentor.self.attendance            | auth, MentorMiddleware | Laporan absensi diri mentor           |
| GET    | `/mentor/attendance`                                    | mentor.attendance.report.index    | auth, MentorMiddleware | Laporan absensi peserta per kursus    |
| GET    | `/mentor/attendance/recap/{course}`                     | mentor.attendance.show            | auth, MentorMiddleware | Detail rekap absensi peserta          |
| GET    | `/mentor/mentor/courses/{course}/attendance/export-excel`| mentor.attendances.export_excel  | auth, MentorMiddleware | Export rekap absensi ke Excel         |

---

## 1.26 Routes Web - Sertifikat

| Method | URL                               | Route Name                  | Middleware             | Keterangan                          |
|--------|----------------------------------|-----------------------------|------------------------|-------------------------------------|
| GET    | `/certificates`                  | certificates.indexAdmin     | auth, AdminMiddleware  | Daftar sertifikat (admin)           |
| GET    | `/certificates/create`           | certificates.create         | auth, AdminMiddleware  | Form buat sertifikat                |
| GET    | `/certificates/create/{courseId}`| certificates.createCourses  | auth, AdminMiddleware  | Form buat sertifikat dari kursus    |
| POST   | `/certificates`                  | certificates.store          | auth, AdminMiddleware  | Simpan sertifikat baru              |
| GET    | `/certificates/{id}/edit`        | certificates.edit           | auth, AdminMiddleware  | Form edit sertifikat                |
| PUT    | `/certificates/{id}`             | certificates.update         | auth, AdminMiddleware  | Update sertifikat                   |
| GET    | `/certificates/{id}`             | certificates.showAdmin      | auth, AdminMiddleware  | Detail sertifikat (admin)           |
| GET    | `/my-certificates`               | certificates.indexPeserta   | auth, PesertaMiddleware| Daftar sertifikat milik peserta     |
| GET    | `/my-certificates/{id}`          | certificates.showPeserta    | auth, PesertaMiddleware| Detail sertifikat peserta           |

---

## 1.27 Routes Web - Kegiatan (Activities)

| Method | URL                                          | Route Name                      | Middleware             | Keterangan                      |
|--------|---------------------------------------------|----------------------------------|------------------------|---------------------------------|
| GET    | `/admin/activities`                         | activities.index                 | auth, AdminMiddleware  | Daftar kegiatan (admin)         |
| GET    | `/admin/activities/create`                  | activities.create                | auth, AdminMiddleware  | Form tambah kegiatan            |
| POST   | `/admin/activities`                         | activities.store                 | auth, AdminMiddleware  | Simpan kegiatan baru            |
| GET    | `/admin/activities/{activity}`              | activities.show                  | auth, AdminMiddleware  | Detail kegiatan                 |
| GET    | `/admin/activities/{activity}/edit`         | activities.edit                  | auth, AdminMiddleware  | Form edit kegiatan              |
| PUT    | `/admin/activities/{activity}`              | activities.update                | auth, AdminMiddleware  | Update kegiatan                 |
| DELETE | `/admin/activities/{activity}`              | activities.destroy               | auth, AdminMiddleware  | Hapus kegiatan                  |
| GET    | `/admin/activities/{activity}/participants` | activities.participants          | auth, AdminMiddleware  | Kelola peserta kegiatan         |
| GET    | `/admin/activities/{activity}/participants/add` | activities.participants.add  | auth, AdminMiddleware  | Form tambah peserta kegiatan    |
| POST   | `/admin/activities/{activity}/participants` | activities.participants.store    | auth, AdminMiddleware  | Simpan peserta kegiatan         |
| DELETE | `/admin/activities/{activity}/participants/{user}` | activities.participants.remove | auth, AdminMiddleware | Hapus peserta kegiatan        |

---

## 1.28 Routes Web - FAQ

| Method | URL                         | Route Name          | Middleware                       | Keterangan                  |
|--------|----------------------------|---------------------|----------------------------------|-----------------------------|
| GET    | `/admin/faq`               | admin.faq.index     | AdminMiddleware                  | Daftar FAQ (admin)          |
| GET    | `/admin/faq/create`        | admin.faq.create    | AdminMiddleware                  | Form tambah FAQ             |
| POST   | `/admin/faq`               | admin.faq.store     | AdminMiddleware                  | Simpan FAQ baru             |
| GET    | `/admin/faq/{faq}`         | admin.faq.show      | AdminMiddleware                  | Detail FAQ                  |
| GET    | `/admin/faq/{faq}/edit`    | admin.faq.edit      | AdminMiddleware                  | Form edit FAQ               |
| PUT    | `/admin/faq/{faq}`         | admin.faq.update    | AdminMiddleware                  | Update FAQ                  |
| DELETE | `/admin/faq/{faq}`         | admin.faq.destroy   | AdminMiddleware                  | Hapus FAQ                   |
| GET    | `/karyawan/faq`            | faq.mrc.index       | auth, DivisiMiddleware:MRC       | Daftar FAQ (MRC)            |
| GET    | `/karyawan/faq/create`     | faq.mrc.create      | auth, DivisiMiddleware:MRC       | Form tambah FAQ (MRC)       |
| POST   | `/karyawan/faq`            | faq.mrc.store       | auth, DivisiMiddleware:MRC       | Simpan FAQ baru (MRC)       |
| GET    | `/karyawan/faq/{faq}`      | faq.mrc.show        | auth, DivisiMiddleware:MRC       | Detail FAQ (MRC)            |
| GET    | `/karyawan/faq/{faq}/edit` | faq.mrc.edit        | auth, DivisiMiddleware:MRC       | Form edit FAQ (MRC)         |
| PUT    | `/karyawan/faq/{faq}`      | faq.mrc.update      | auth, DivisiMiddleware:MRC       | Update FAQ (MRC)            |
| DELETE | `/karyawan/faq/{faq}`      | faq.mrc.destroy     | auth, DivisiMiddleware:MRC       | Hapus FAQ (MRC)             |

---

## 1.29 Routes Web - Helpdesk Tiket

| Method | URL                                       | Route Name                          | Middleware              | Keterangan                         |
|--------|------------------------------------------|-------------------------------------|-------------------------|------------------------------------|
| GET    | `/admin/helpdesk`                        | admin.helpdesk.tickets.index        | web, AdminMiddleware    | Daftar tiket helpdesk (admin)      |
| GET    | `/admin/helpdesk/ticket/{id}`            | admin.helpdesk.tickets.show         | web, AdminMiddleware    | Detail tiket (admin)               |
| POST   | `/admin/helpdesk/ticket/{id}/message`    | admin.helpdesk.tickets.message.store| web, AdminMiddleware    | Balas tiket (admin)                |
| PUT    | `/admin/helpdesk/ticket/{id}/close`      | admin.helpdesk.tickets.close        | web, AdminMiddleware    | Tutup tiket (admin)                |
| GET    | `/peserta/helpdesk`                      | peserta.helpdesk.index              | web, PesertaMiddleware  | Daftar tiket helpdesk peserta      |
| GET    | `/peserta/helpdesk/create`               | peserta.helpdesk.create             | web, PesertaMiddleware  | Form buat tiket baru               |
| POST   | `/peserta/helpdesk`                      | peserta.helpdesk.store              | web, PesertaMiddleware  | Simpan tiket baru                  |
| GET    | `/peserta/helpdesk/ticket/{id}`          | peserta.helpdesk.tickets.show       | web, PesertaMiddleware  | Detail tiket peserta               |
| POST   | `/peserta/helpdesk/ticket/{id}/message`  | peserta.helpdesk.message.store      | web, PesertaMiddleware  | Balas tiket peserta                |
| POST   | `/peserta/helpdesk/ticket-with-message`  | peserta.helpdesk.store.with.message | web, PesertaMiddleware  | Buat tiket sekaligus pesan         |
| GET    | `/peserta/helpdesk/faq/{id}`             | peserta.helpdesk.faq.show           | web, PesertaMiddleware  | Lihat FAQ dari helpdesk            |

---

## 1.30 Routes Web - Dokumen Sekolah

| Method | URL                                                 | Route Name                                    | Middleware              | Keterangan                                 |
|--------|---------------------------------------------------|-----------------------------------------------|-------------------------|--------------------------------------------|
| GET    | `/sekolah/documents`                               | sekolah.documents.index                       | auth, SekolahMiddleware | Daftar dokumen sekolah yang diupload        |
| POST   | `/sekolah/documents`                               | sekolah.documents.store                       | auth, SekolahMiddleware | Upload dokumen baru                         |
| DELETE | `/sekolah/documents/{document}`                    | sekolah.documents.destroy                     | auth, SekolahMiddleware | Hapus dokumen                               |
| GET    | `/sekolah/documents/{document}/download`           | sekolah.documents.download                    | auth, SekolahMiddleware | Download dokumen                            |
| GET    | `/sekolah/documents/download-participant-template` | sekolah.documents.download_participant_template | auth, SekolahMiddleware | Download template Excel peserta            |
| GET    | `/admin/school-documents`                          | admin.school_documents.index                  | auth, AdminMiddleware   | Daftar dokumen sekolah (admin lihat semua) |
| GET    | `/admin/school-documents/{document}/download`      | admin.school_documents.download               | auth, AdminMiddleware   | Download dokumen (admin)                   |

---

## 1.31 Routes Web - E-Raport

| Method | URL                                           | Route Name                           | Middleware              | Keterangan                                 |
|--------|----------------------------------------------|--------------------------------------|-------------------------|--------------------------------------------|
| GET    | `/admin/eraport/templates`                   | admin.eraport.templates.index        | auth, verified, AdminMiddleware | Daftar template e-raport         |
| GET    | `/admin/eraport/templates/create`            | admin.eraport.templates.create       | auth, verified, AdminMiddleware | Form buat template               |
| POST   | `/admin/eraport/templates`                   | admin.eraport.templates.store        | auth, verified, AdminMiddleware | Simpan template baru             |
| GET    | `/admin/eraport/templates/{id}/edit`         | admin.eraport.templates.edit         | auth, verified, AdminMiddleware | Form edit template               |
| PUT    | `/admin/eraport/templates/{id}`              | admin.eraport.templates.update       | auth, verified, AdminMiddleware | Update template                  |
| DELETE | `/admin/eraport/templates/{id}`              | admin.eraport.templates.destroy      | auth, verified, AdminMiddleware | Hapus template                   |
| GET    | `/admin/eraport/batches`                     | admin.eraport.batches.index          | auth, verified, AdminMiddleware | Daftar batch e-raport            |
| GET    | `/admin/eraport/batches/create`              | admin.eraport.batches.create         | auth, verified, AdminMiddleware | Form buat batch e-raport         |
| POST   | `/admin/eraport/batches`                     | admin.eraport.batches.store          | auth, verified, AdminMiddleware | Simpan batch baru                |
| GET    | `/admin/eraport/batches/{batch}`             | admin.eraport.batches.show           | auth, verified, AdminMiddleware | Detail batch & list entry        |
| POST   | `/admin/eraport/batches/{batch}/validate`    | admin.eraport.batches.validate       | auth, verified, AdminMiddleware | Validasi/sinkronisasi batch      |
| POST   | `/admin/eraport/batches/{batch}/publish`     | admin.eraport.batches.publish        | auth, verified, AdminMiddleware | Publish e-raport                 |
| POST   | `/admin/eraport/batches/{batch}/reopen`      | admin.eraport.batches.reopen         | auth, verified, AdminMiddleware | Reopen batch untuk revisi        |
| GET    | `/admin/eraport/batches/{batch}/export-zip`  | admin.eraport.batches.exportZip      | auth, verified, AdminMiddleware | Export semua PDF e-raport ke ZIP |
| GET    | `/admin/eraport/batches/{batch}/entries/{entry}/pdf` | admin.eraport.batches.entries.downloadPdf | auth, verified, AdminMiddleware | Download PDF e-raport per siswa |
| GET    | `/mentor/eraport/batches`                    | mentor.eraport.batches.index         | auth, verified, MentorMiddleware | Daftar batch untuk mentor      |
| GET    | `/mentor/eraport/batches/{batch}`            | mentor.eraport.batches.show          | auth, verified, MentorMiddleware | Detail batch (mentor)          |
| GET    | `/mentor/eraport/entries/{entry}/edit`       | mentor.eraport.entries.edit          | auth, verified, MentorMiddleware | Form edit entry e-raport       |
| PUT    | `/mentor/eraport/entries/{entry}`            | mentor.eraport.entries.update        | auth, verified, MentorMiddleware | Update entry e-raport          |
| GET    | `/sekolah/eraport`                           | sekolah.eraport.index                | auth, verified, SekolahMiddleware | Daftar e-raport peserta sekolah |
| GET    | `/sekolah/eraport/{eraport}/download`        | sekolah.eraport.download             | auth, verified, SekolahMiddleware | Download e-raport (sekolah)    |
| GET    | `/peserta/eraport`                           | peserta.eraport.index                | auth, verified, PesertaMiddleware | Daftar e-raport milik peserta  |
| GET    | `/peserta/eraport/{eraport}`                 | peserta.eraport.show                 | auth, verified, PesertaMiddleware | Detail e-raport peserta        |
| GET    | `/peserta/eraport/{eraport}/download`        | peserta.eraport.download             | auth, verified, PesertaMiddleware | Download e-raport peserta      |

---

## 1.32 Routes Web - Infografis

| Method | URL                              | Route Name                    | Middleware             | Keterangan                                   |
|--------|----------------------------------|-------------------------------|------------------------|----------------------------------------------|
| GET    | `/admin/infografis`             | admin.infografis              | throttle:100,1         | Dashboard infografis admin (filter semester) |
| GET    | `/admin/infografis/export`      | admin.infografis.export       | throttle:100,1         | Export infografis ke PDF                     |
| POST   | `/admin/infografis/resume/save` | admin.infografis.resume.save  | auth                   | Simpan draft resume kursus                   |
| POST   | `/admin/infografis/resume/approve` | admin.infografis.resume.approve | auth               | Approve resume kursus                        |
| POST   | `/admin/infografis/resume/unapprove` | admin.infografis.resume.unapprove | auth           | Batalkan approve resume                      |
| GET    | `/sekolah/infografis`           | sekolah.infografis            | throttle:100,1         | Dashboard infografis sekolah                 |
| GET    | `/sekolah/infografis/export`    | sekolah.infografis.export     | throttle:100,1         | Export infografis sekolah ke PDF             |

---

## 1.33 Routes Web - Semester Promote & Snapshot

| Method | URL                              | Route Name                        | Middleware             | Keterangan                               |
|--------|----------------------------------|-----------------------------------|------------------------|------------------------------------------|
| GET    | `/admin/semester-promote`        | admin.semester_promote.index      | auth                   | Halaman semester promote                 |
| POST   | `/admin/semester-promote/preview`| admin.semester_promote.preview    | auth                   | Preview hasil promote naik kelas         |
| POST   | `/admin/semester-promote/run`    | admin.semester_promote.run        | auth                   | Jalankan proses naik kelas               |
| POST   | `/admin/semester-promote/activate`| admin.semester_promote.activate  | auth                   | Aktifkan semester tujuan                 |
| GET    | `/admin/semester-snapshot`       | admin.semester_snapshot.index     | auth                   | Halaman semester snapshot                |
| POST   | `/admin/semester-snapshot/check` | admin.semester_snapshot.check     | auth                   | Cek peserta yang belum punya snapshot    |
| POST   | `/admin/semester-snapshot/apply` | admin.semester_snapshot.apply     | auth                   | Buat/apply snapshot semester             |

---

## 1.34 Routes Web - Sekolah (Silabus)

| Method | URL                         | Route Name             | Middleware              | Keterangan                        |
|--------|-----------------------------|-----------------------|--------------------------|-----------------------------------|
| GET    | `/sekolah/silabus`         | sekolah.silabus.index | auth, SekolahMiddleware  | Daftar kursus beserta silabus     |
| GET    | `/sekolah/silabus/{id}`    | sekolah.silabus.show  | auth, SekolahMiddleware  | Detail silabus kursus             |

---

# 2. DOKUMENTASI FITUR & ROLE

## 2.1 Ringkasan Fitur per Role

| Fitur                          | Admin (1) | Mentor (2) | Peserta (3) | Karyawan APD (4) | Karyawan MRC (4) | Karyawan HD (4) | Sekolah (6) | Tamu |
|-------------------------------|:---------:|:----------:|:-----------:|:----------------:|:----------------:|:---------------:|:-----------:|:----:|
| Dashboard                      | ✅        | ✅         | ✅          | ✅               | ✅               | ✅              | ✅          | ❌   |
| Manajemen User                 | ✅        | ❌         | ❌          | ❌               | ❌               | ❌              | ❌          | ❌   |
| Manajemen Jenjang              | ✅        | ❌         | ❌          | ❌               | ❌               | ❌              | ❌          | ❌   |
| Manajemen Kelas                | ✅        | ❌         | ❌          | ❌               | ❌               | ❌              | ❌          | ❌   |
| Manajemen Kategori             | ✅        | ❌         | ❌          | ❌               | ❌               | ❌              | ❌          | ❌   |
| Manajemen Semester             | ✅        | ❌         | ❌          | ❌               | ❌               | ❌              | ❌          | ❌   |
| Manajemen Program              | ✅        | ❌         | ❌          | ❌               | ❌               | ❌              | ❌          | ❌   |
| Manajemen Sekolah              | ✅        | ❌         | ❌          | ❌               | ❌               | ❌              | ❌          | ❌   |
| Manajemen Kursus               | ✅        | ❌         | ❌          | ✅ (APD)         | ❌               | ❌              | ❌          | ❌   |
| Lihat Kursus                   | ✅        | ✅         | ✅          | ✅               | ✅               | ❌              | ❌          | ❌   |
| Gabung Kursus via Kode         | ❌        | ❌         | ✅          | ❌               | ❌               | ❌              | ❌          | ❌   |
| Manajemen Pertemuan (Meeting)  | ✅        | ❌         | ❌          | ✅ (APD)         | ❌               | ❌              | ❌          | ❌   |
| Lihat Detail Pertemuan         | ✅        | ✅         | ✅          | ❌               | ❌               | ❌              | ❌          | ❌   |
| Manajemen Materi (Lesson)      | ✅        | ❌         | ❌          | ✅ (APD)         | ❌               | ❌              | ❌          | ❌   |
| Absensi Mandiri (Peserta)      | ❌        | ❌         | ✅          | ❌               | ❌               | ❌              | ❌          | ❌   |
| Absensi Mandiri (Mentor)       | ❌        | ✅         | ❌          | ❌               | ❌               | ❌              | ❌          | ❌   |
| Input Absensi Peserta          | ❌        | ✅         | ❌          | ❌               | ❌               | ❌              | ❌          | ❌   |
| Rekap Absensi (Admin)          | ✅        | ❌         | ❌          | ❌               | ❌               | ❌              | ❌          | ❌   |
| Lihat Absensi Peserta          | ✅        | ✅         | ❌          | ❌               | ❌               | ❌              | ✅          | ❌   |
| Input Nilai                    | ❌        | ✅         | ❌          | ❌               | ❌               | ❌              | ❌          | ❌   |
| Rekap Nilai                    | ✅        | ✅         | ❌          | ❌               | ❌               | ❌              | ✅          | ❌   |
| Manajemen Tugas                | ❌        | ✅         | ❌          | ❌               | ❌               | ❌              | ❌          | ❌   |
| Submit Tugas                   | ❌        | ❌         | ✅          | ❌               | ❌               | ❌              | ❌          | ❌   |
| Manajemen Project              | ✅        | ✅         | ✅          | ✅               | ✅               | ❌              | ❌          | ❌   |
| Jurnal/Catatan Mentor          | ✅ (view) | ✅         | ❌          | ❌               | ❌               | ❌              | ✅ (view)   | ❌   |
| Biodata                        | ✅        | ✅         | ✅          | ✅               | ✅               | ✅              | ✅          | ❌   |
| FAQ CRUD                       | ✅        | ❌         | ❌          | ✅ (MRC)         | ❌               | ❌              | ❌          | ❌   |
| Lihat FAQ                      | ✅        | ❌         | ✅          | ✅               | ✅               | ✅              | ❌          | ✅   |
| Helpdesk Tiket                 | ✅        | ❌         | ✅          | ✅ (HD)          | ❌               | ❌              | ❌          | ✅   |
| Sertifikat (CRUD)              | ✅        | ❌         | ❌          | ❌               | ❌               | ❌              | ❌          | ❌   |
| Lihat Sertifikat Sendiri       | ❌        | ❌         | ✅          | ❌               | ❌               | ❌              | ❌          | ❌   |
| Upload Dokumen Sekolah         | ❌        | ❌         | ❌          | ❌               | ❌               | ❌              | ✅          | ❌   |
| Lihat Dokumen Sekolah          | ✅        | ❌         | ❌          | ❌               | ❌               | ❌              | ✅          | ❌   |
| E-Raport (Admin)               | ✅        | ❌         | ❌          | ❌               | ❌               | ❌              | ❌          | ❌   |
| E-Raport Entry (Mentor)        | ❌        | ✅         | ❌          | ❌               | ❌               | ❌              | ❌          | ❌   |
| E-Raport Download (Sekolah)    | ❌        | ❌         | ❌          | ❌               | ❌               | ❌              | ✅          | ❌   |
| E-Raport Download (Peserta)    | ❌        | ❌         | ✅          | ❌               | ❌               | ❌              | ❌          | ❌   |
| Infografis Dashboard           | ✅        | ❌         | ❌          | ❌               | ❌               | ❌              | ✅          | ❌   |
| Semester Promote               | ✅        | ❌         | ❌          | ❌               | ❌               | ❌              | ❌          | ❌   |
| Cek Invoice / Kwitansi         | ❌        | ❌         | ❌          | ❌               | ❌               | ❌              | ❌          | ✅   |
| Cek Pendaftaran KKA PAUD       | ❌        | ❌         | ❌          | ❌               | ❌               | ❌              | ❌          | ✅   |

---

## 2.2 Detail Fitur per Role

### Role: Admin (role_id = 1)

| Kode Fitur | Nama Fitur                    | URL Utama                    | Keterangan                                                  |
|------------|-------------------------------|------------------------------|-------------------------------------------------------------|
| A-01       | Dashboard Admin               | `/admin/dashboard`           | Statistik jumlah kursus, peserta, mentor, kegiatan, dll.    |
| A-02       | Manajemen User                | `/users`                     | CRUD user: tambah, edit, hapus, restore, import CSV         |
| A-03       | Verifikasi Akun User          | `/admin/users/{id}/verify-admin` | Admin memverifikasi akun user secara manual              |
| A-04       | Manajemen Jenjang             | `/jenjang`                   | CRUD data jenjang pendidikan (SD, SMP, SMA, dll.)           |
| A-05       | Manajemen Kelas               | `/admin/kelas`               | CRUD kelas sekolah                                          |
| A-06       | Manajemen Kategori            | `/kategori`                  | CRUD kategori kursus                                        |
| A-07       | Manajemen Semester            | `/semester`                  | CRUD semester belajar                                       |
| A-08       | Manajemen Program             | `/program`                   | CRUD program belajar                                        |
| A-09       | Manajemen Sekolah             | `/admin/sekolah`             | CRUD data sekolah, assign PIC & peserta ke sekolah          |
| A-10       | Manajemen Kursus              | `/courses`                   | CRUD kursus, upload silabus, RPP                            |
| A-11       | Manajemen Peserta Kursus      | `/courses/{course}/formparticipant` | Tambah/hapus peserta dari kursus, update status     |
| A-12       | Manajemen Pertemuan           | `/admin/courses/{course}/meetings` | CRUD jadwal pertemuan kursus                          |
| A-13       | Manajemen Materi              | `/courses/{course}/lessons`  | CRUD materi/lesson untuk pertemuan                          |
| A-14       | Rekap Absensi (Semua)         | `/admin/attendances`         | Lihat & export semua data absensi dengan filter             |
| A-15       | Laporan Nilai (Admin)         | `/admin/reports/nilai`       | Lihat, edit, export nilai peserta per kursus                |
| A-16       | Manajemen Kegiatan            | `/admin/activities`          | CRUD kegiatan non-kursus, tambah/hapus peserta kegiatan     |
| A-17       | Manajemen Sertifikat          | `/certificates`              | CRUD sertifikat peserta                                     |
| A-18       | Manajemen FAQ                 | `/admin/faq`                 | CRUD pertanyaan & jawaban FAQ                               |
| A-19       | Manajemen Helpdesk            | `/admin/helpdesk`            | Lihat, balas, tutup tiket helpdesk                          |
| A-20       | Lihat Catatan Mentor          | `/admin/mentor-notes`        | Lihat jurnal/catatan mengajar dari semua mentor             |
| A-21       | Lihat Dokumen Sekolah         | `/admin/school-documents`    | Lihat & download dokumen yang diupload sekolah              |
| A-22       | Manajemen E-Raport            | `/admin/eraport`             | CRUD template & batch e-raport, publish, export ZIP/PDF     |
| A-23       | Infografis Dashboard          | `/admin/infografis`          | Dashboard statistik absensi & nilai berdasarkan semester    |
| A-24       | Semester Promote              | `/admin/semester-promote`    | Proses kenaikan kelas peserta ke semester berikutnya        |
| A-25       | Semester Snapshot             | `/admin/semester-snapshot`   | Cek & buat snapshot data peserta per semester               |
| A-26       | Biodata (Edit semua)          | `/biodata/{id}/edit`         | Edit biodata semua user                                     |

### Role: Mentor (role_id = 2)

| Kode Fitur | Nama Fitur                     | URL Utama                        | Keterangan                                               |
|------------|--------------------------------|----------------------------------|----------------------------------------------------------|
| M-01       | Dashboard Mentor               | `/mentor/dashboard`              | Ringkasan kursus yang diajar                             |
| M-02       | Daftar Kursus Mentor           | `/mentor/kursus`                 | Lihat kursus yang diajarkan mentor                       |
| M-03       | Detail Kursus                  | `/mentor/kursus/{course}`        | Detail kursus beserta materi, peserta, pertemuan         |
| M-04       | Input Absensi Peserta          | `/mentor/attendances`            | Input absensi peserta per pertemuan                      |
| M-05       | Absen Diri Sendiri             | `/mentor/absen`                  | Mentor mengisi absensi kehadiran dirinya sendiri         |
| M-06       | Laporan Absensi Peserta        | `/mentor/attendance`             | Rekap absensi peserta per kursus, export Excel           |
| M-07       | Laporan Absensi Diri           | `/mentor/laporan/absensi-mentor` | Lihat riwayat absensi diri sendiri                       |
| M-08       | Input Nilai                    | `/mentor/{course}/{meeting}/input` | Input nilai kreativitas, desain, program peserta       |
| M-09       | Rekap Nilai                    | `/rekap-nilai/{course}`          | Lihat rekap nilai semua peserta, export Excel/PDF        |
| M-10       | Laporan Nilai Mentor           | `/mentor/laporan/nilai`          | Laporan nilai per kursus yang diajar                     |
| M-11       | Manajemen Tugas                | `/mentor/kursus/{course}/assignment` | Buat tugas untuk peserta, lihat submission           |
| M-12       | Jurnal Catatan Mengajar        | `/mentor/notes`                  | Buat/edit catatan per pertemuan (jurnal mengajar)        |
| M-13       | Silabus Kursus                 | `/mentor/kursus/{id}/silabus`    | Lihat silabus kursus yang diajar                         |
| M-14       | Peserta Kursus                 | `/mentor/kursus/{course}/peserta`| Lihat daftar semua peserta kursus                        |
| M-15       | Project Kursus                 | `/mentor/kursus/{course}/project`| Lihat project yang dikumpulkan peserta                   |
| M-16       | E-Raport Entry                 | `/mentor/eraport/batches`        | Isi/update data entry e-raport siswa                     |
| M-17       | Biodata                        | `/biodata`                       | Lihat & edit biodata sendiri                             |

### Role: Peserta (role_id = 3)

| Kode Fitur | Nama Fitur              | URL Utama                        | Keterangan                                               |
|------------|-------------------------|----------------------------------|----------------------------------------------------------|
| P-01       | Dashboard Peserta       | `/peserta/dashboard`             | Ringkasan kursus, absensi, dan info peserta              |
| P-02       | Daftar Kursus           | `/peserta/kursus`                | Lihat kursus yang diikuti                                |
| P-03       | Detail Kursus           | `/peserta/kursus/{course}`       | Detail kursus, materi, pertemuan                         |
| P-04       | Gabung Kursus           | `/peserta/gabung-kursus`         | Bergabung ke kursus baru menggunakan kode unik           |
| P-05       | Baca Materi             | `/peserta/kursus/{courseId}/lesson/{lessonId}` | Baca materi/lesson kursus                |
| P-06       | Absensi Kursus          | `/absensi`                       | Isi absensi untuk kursus yang diikuti                    |
| P-07       | Absensi Kegiatan        | `/absensi/kegiatan`              | Isi absensi untuk kegiatan non-kursus                    |
| P-08       | Rekap Absensi           | `/absensi/rekap`                 | Lihat riwayat absensi diri sendiri                       |
| P-09       | Daftar Tugas            | `/assignments`                   | Lihat tugas yang diberikan mentor                        |
| P-10       | Submit Tugas            | `/assignments/{assignment}/submit` | Kirim jawaban/file untuk tugas                         |
| P-11       | Project                 | `/projects/peserta`              | Buat, edit, lihat project coding                         |
| P-12       | Sertifikat              | `/my-certificates`               | Lihat sertifikat yang diterima                           |
| P-13       | Helpdesk                | `/peserta/helpdesk`              | Buat & lihat tiket bantuan helpdesk                      |
| P-14       | E-Raport                | `/peserta/eraport`               | Lihat & download rapor hasil belajar                     |
| P-15       | Biodata                 | `/biodata`                       | Lihat & edit biodata sendiri                             |

### Role: Karyawan APD (role_id = 4, divisi = APD)

| Kode Fitur | Nama Fitur            | URL Utama              | Keterangan                                               |
|------------|-----------------------|------------------------|----------------------------------------------------------|
| K-01       | Dashboard Karyawan    | `/Karyawan/dashboard`  | Dashboard karyawan                                       |
| K-02       | Manajemen Kursus      | `/karyawan/kursus`     | CRUD kursus (setara admin untuk divisi APD)              |
| K-03       | Manajemen Materi      | `/karyawan/kursus/{course}/lessons` | CRUD materi/lesson dalam kursus (APD)        |
| K-04       | Manajemen Peserta     | `/karyawan/kursus/{course}/formparticipant` | Tambah/hapus peserta kursus          |
| K-05       | Manajemen Kegiatan    | `/karyawan/activities` | CRUD kegiatan non-kursus                                 |
| K-06       | Kelola Peserta Kegiatan| `/karyawan/activities/{activity}/participants` | Tambah/hapus peserta kegiatan     |
| K-07       | Lihat Project         | `/karyawan/projects`   | Lihat project yang dibuat peserta                        |
| K-08       | Biodata               | `/biodata`             | Lihat & edit biodata sendiri                             |

### Role: Karyawan MRC (role_id = 4, divisi = MRC)

| Kode Fitur | Nama Fitur          | URL Utama         | Keterangan                             |
|------------|---------------------|-------------------|----------------------------------------|
| MRC-01     | Dashboard Karyawan  | `/Karyawan/dashboard` | Dashboard karyawan                 |
| MRC-02     | Manajemen FAQ       | `/karyawan/faq`   | CRUD FAQ konten edukasi                |
| MRC-03     | Lihat Project       | `/karyawan/projects` | Lihat project peserta               |
| MRC-04     | Biodata             | `/biodata`        | Lihat & edit biodata sendiri           |

### Role: Karyawan Help Desk (role_id = 4, divisi = Help Desk)

| Kode Fitur | Nama Fitur       | URL Utama     | Keterangan                    |
|------------|------------------|---------------|-------------------------------|
| HD-01      | Manajemen Helpdesk | `/helpdesk` | CRUD tiket helpdesk (resource)|

### Role: Sekolah / PIC (role_id = 6)

| Kode Fitur | Nama Fitur              | URL Utama                 | Keterangan                                               |
|------------|-------------------------|---------------------------|----------------------------------------------------------|
| S-01       | Dashboard Sekolah       | `/sekolah/dashboard`      | Statistik peserta dan kursus sekolah                     |
| S-02       | Daftar Peserta Sekolah  | `/sekolah/peserta`        | Lihat semua peserta yang terdaftar di sekolah            |
| S-03       | Catatan Mentor          | `/sekolah/mentor-notes`   | Lihat jurnal/catatan mengajar mentor per kursus          |
| S-04       | Laporan Nilai           | `/sekolah/reports/nilai`  | Lihat & export laporan nilai peserta per kursus          |
| S-05       | Laporan Absensi         | `/sekolah/attendances`    | Lihat rekap absensi peserta sekolah                      |
| S-06       | Silabus Kursus          | `/sekolah/silabus`        | Lihat silabus kursus yang diikuti peserta sekolah        |
| S-07       | Dokumen Sekolah         | `/sekolah/documents`      | Upload, download, hapus dokumen kelengkapan sekolah      |
| S-08       | E-Raport                | `/sekolah/eraport`        | Lihat & download e-raport seluruh peserta sekolah        |
| S-09       | Infografis              | `/sekolah/infografis`     | Dashboard statistik peserta & absensi berbasis semester  |
| S-10       | Biodata                 | `/biodata`                | Lihat & edit biodata sendiri                             |

### Role: Tamu (Tanpa Login)

| Kode Fitur | Nama Fitur              | URL Utama               | Keterangan                                       |
|------------|-------------------------|-------------------------|--------------------------------------------------|
| G-01       | Landing Page            | `/`                     | Halaman utama website                            |
| G-02       | Halaman Koding KA25     | `/koding-ka25`          | Informasi program Koding KA25                    |
| G-03       | Halaman KKA PAUD        | `/kka-paud`             | Informasi program KKA PAUD                       |
| G-04       | Cek Invoice Sekolah     | `/cek-invoice`          | Cek status & download invoice berdasarkan NPSN   |
| G-05       | Cek Invoice PAUD        | `/invoice-paud`         | Cek status invoice PAUD berdasarkan NPSN         |
| G-06       | Cek Kwitansi            | `/cek-recipt`           | Cek kwitansi pembayaran                          |
| G-07       | Cek Pendaftaran KKA PAUD| `/kka-paud/cek-pendaftaran` | Cek status pendaftaran KKA PAUD              |
| G-08       | Helpdesk Tamu           | `/guest/helpdesk/create`| Buat tiket helpdesk tanpa login                  |
| G-09       | Verifikasi E-Raport     | `/eraport/verify/{token}`| Verifikasi keaslian e-raport via token QR code  |
| G-10       | FAQ Publik              | `/faq`                  | Lihat pertanyaan & jawaban FAQ                   |


---

# 3. DOKUMENTASI CLASS & FUNCTION (CONTROLLER)

> Dokumentasi seluruh class dan function pada setiap controller yang digunakan dalam sistem, beserta hubungannya dengan route, middleware, model, dan view.

---

## 3.1 Controller Autentikasi (`app/Http/Controllers/Auth/`)

### `AuthenticatedSessionController`
> File: `app/Http/Controllers/Auth/AuthenticatedSessionController.php`
> Menangani proses login dan logout pengguna.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `create()` | GET | `/login` | Menampilkan halaman form login |
| `store()` | POST | `/login` | Memproses autentikasi & login pengguna |
| `destroy()` | POST | `/logout` | Proses logout & menghapus sesi |

**Model yang digunakan:** `User`
**View:** `auth/login.blade.php`

---

### `RegisteredUserController`
> File: `app/Http/Controllers/Auth/RegisteredUserController.php`
> Menangani pendaftaran pengguna baru.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `create()` | GET | `/register` | Menampilkan halaman form registrasi |
| `store()` | POST | `/register` | Menyimpan pengguna baru ke database |

**Model yang digunakan:** `User`
**View:** `auth/register.blade.php`

---

### `PasswordResetLinkController`
> File: `app/Http/Controllers/Auth/PasswordResetLinkController.php`
> Menangani permintaan reset password via email.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `create()` | GET | `/forgot-password` | Menampilkan form lupa password |
| `store()` | POST | `/forgot-password` | Mengirim link reset password ke email |

**View:** `auth/forgot-password.blade.php`

---

### `NewPasswordController`
> File: `app/Http/Controllers/Auth/NewPasswordController.php`
> Menangani proses pembuatan password baru.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `create()` | GET | `/reset-password/{token}` | Menampilkan form reset password baru |
| `store()` | POST | `/reset-password` | Menyimpan password baru pengguna |

**View:** `auth/reset-password.blade.php`

---

### `EmailVerificationPromptController`
> File: `app/Http/Controllers/Auth/EmailVerificationPromptController.php`
> Menampilkan halaman prompt verifikasi email.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `__invoke()` | GET | `/verify-email` | Menampilkan halaman permintaan verifikasi email |

**View:** `auth/verify-email.blade.php`

---

### `VerifyEmailController`
> File: `app/Http/Controllers/Auth/VerifyEmailController.php`
> Menangani verifikasi email via link.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `__invoke()` | GET | `/verify-email/{id}/{hash}` | Memproses verifikasi email dari link |

---

### `EmailVerificationNotificationController`
> File: `app/Http/Controllers/Auth/EmailVerificationNotificationController.php`
> Mengirim ulang notifikasi verifikasi email.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `store()` | POST | `/email/verification-notification` | Kirim ulang email verifikasi ke pengguna |

---

### `ConfirmablePasswordController`
> File: `app/Http/Controllers/Auth/ConfirmablePasswordController.php`
> Menangani konfirmasi password sebelum aksi sensitif.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `show()` | GET | `/confirm-password` | Tampilkan form konfirmasi password |
| `store()` | POST | `/confirm-password` | Proses konfirmasi password |

---

### `PasswordController`
> File: `app/Http/Controllers/Auth/PasswordController.php`
> Menangani perubahan password dari profil.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `update()` | PUT | `/password` | Update password pengguna yang sedang login |

---

## 3.2 Controller Dashboard

### `DashboardController`
> File: `app/Http/Controllers/DashboardController.php`
> Menampilkan dashboard utama sesuai role pengguna.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/dashboard` | Menampilkan halaman dashboard utama |

**Model yang digunakan:** `User`, `Course`, `Enrollment`, `Attendance`
**View:** `dashboard.blade.php`

---

### `AdminController`
> File: `app/Http/Controllers/AdminController.php`
> Dashboard khusus admin.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/admin/dashboard` | Menampilkan dashboard admin dengan statistik sistem |

**Middleware:** `AdminMiddleware`
**View:** `admin/index.blade.php`

---

### `MentorController`
> File: `app/Http/Controllers/MentorController.php`
> Dashboard khusus mentor.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/mentor/dashboard` | Menampilkan dashboard mentor |

**Middleware:** `MentorMiddleware`

---

### `PesertaController`
> File: `app/Http/Controllers/PesertaController.php`
> Dashboard khusus peserta.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/peserta/dashboard` | Menampilkan dashboard peserta |

**Middleware:** `PesertaMiddleware`, `verified`

---

### `KaryawanController`
> File: `app/Http/Controllers/KaryawanController.php`
> Dashboard khusus karyawan.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/Karyawan/dashboard` | Menampilkan dashboard karyawan |

**Middleware:** `KaryawanMiddleware`

---

### `SekolahController`
> File: `app/Http/Controllers/SekolahController.php`
> Dashboard dan halaman peserta untuk akun sekolah.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/sekolah/dashboard` | Menampilkan dashboard sekolah |
| `peserta()` | GET | `/sekolah/peserta` | Menampilkan daftar peserta dari sekolah tersebut |

**Middleware:** `SekolahMiddleware`, `verified`
**Model yang digunakan:** `Sekolah`, `User`, `Enrollment`

---

## 3.3 Controller Manajemen Pengguna

### `UserController`
> File: `app/Http/Controllers/UserController.php`
> CRUD lengkap manajemen pengguna oleh Admin.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/users` | Daftar semua pengguna, dengan filter & sort |
| `create()` | GET | `/users/create` | Form tambah pengguna baru |
| `store()` | POST | `/users` | Simpan pengguna baru ke database |
| `show()` | GET | `/users/{id}` | Detail data pengguna |
| `edit()` | GET | `/users/{id}/edit` | Form edit data pengguna |
| `update()` | PUT | `/users/{id}` | Update data pengguna |
| `destroy()` | DELETE | `/users/{id}` | Soft delete pengguna |
| `restore()` | POST | `/users/{id}/restore` | Restore pengguna yang ter-soft delete |
| `showImportForm()` | GET | `/users/import/csv` | Form import pengguna via CSV |
| `import()` | POST | `/users/import/csv` | Proses import bulk pengguna dari file CSV |
| `verifyByAdmin()` | POST | `/admin/users/{id}/verify-admin` | Admin memverifikasi akun pengguna secara manual |

**Middleware:** `AdminMiddleware`
**Model yang digunakan:** `User`, `Role`, `Jenjang`, `Kelas`, `Sekolah`
**View:** `users/` (index, create, edit, show)

---

## 3.4 Controller Profil

### `ProfileController`
> File: `app/Http/Controllers/ProfileController.php`
> Mengelola profil pengguna yang sedang login.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `edit()` | GET | `/profile` | Menampilkan form edit profil |
| `update()` | PATCH | `/profile` | Update data profil pengguna |
| `destroy()` | DELETE | `/profile` | Hapus akun pengguna sendiri |

**Middleware:** `auth`, `verified`
**Model yang digunakan:** `User`
**View:** `profile/edit.blade.php`

---

### `BiodataController`
> File: `app/Http/Controllers/BiodataController.php`
> Mengelola data biodata/profil lengkap pengguna.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/biodata` | Menampilkan biodata pengguna yang login |
| `edit()` | GET | `/biodata/{id}/edit` | Form edit biodata |
| `update()` | PUT | `/biodata/{id}` | Update data biodata |
| `getKelasByJenjang()` | GET | `/get-kelas-by-jenjang/{jenjangId}` | AJAX: Ambil daftar kelas berdasarkan jenjang (untuk dropdown) |

**Model yang digunakan:** `Biodata`, `Kelas`, `Jenjang`

---

## 3.5 Controller Master Data (Admin)

### `JenjangController`
> File: `app/Http/Controllers/JenjangController.php`
> CRUD jenjang pendidikan (SD, SMP, SMA, dll).

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/jenjang` | Daftar semua jenjang |
| `create()` | GET | `/jenjang/create` | Form tambah jenjang |
| `store()` | POST | `/jenjang` | Simpan jenjang baru |
| `show()` | GET | `/jenjang/{id}` | Detail jenjang |
| `edit()` | GET | `/jenjang/{id}/edit` | Form edit jenjang |
| `update()` | PUT | `/jenjang/{id}` | Update data jenjang |
| `destroy()` | DELETE | `/jenjang/{id}` | Soft delete jenjang |
| `restore()` | POST | `/jenjang/{id}/restore` | Restore jenjang yang terhapus |

**Middleware:** `AdminMiddleware`
**Model yang digunakan:** `Jenjang`
**View:** `jenjang/` (index, create, edit, show)

---

### `KategoriController`
> File: `app/Http/Controllers/KategoriController.php`
> CRUD kategori kursus.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/kategori` | Daftar semua kategori |
| `create()` | GET | `/kategori/create` | Form tambah kategori |
| `store()` | POST | `/kategori` | Simpan kategori baru |
| `show()` | GET | `/kategori/{id}` | Detail kategori |
| `edit()` | GET | `/kategori/{id}/edit` | Form edit kategori |
| `update()` | PUT | `/kategori/{id}` | Update data kategori |
| `destroy()` | DELETE | `/kategori/{id}` | Soft delete kategori |
| `restore()` | POST | `/kategori/{id}/restore` | Restore kategori yang terhapus |

**Middleware:** `AdminMiddleware`
**Model yang digunakan:** `Kategori`
**View:** `kategori/` (index, create, edit, show)

---

### `SemesterController`
> File: `app/Http/Controllers/SemesterController.php`
> CRUD manajemen semester aktif.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/semester` | Daftar semua semester |
| `create()` | GET | `/semester/create` | Form tambah semester |
| `store()` | POST | `/semester` | Simpan semester baru |
| `edit()` | GET | `/semester/{id}/edit` | Form edit semester |
| `update()` | PUT | `/semester/{id}` | Update data semester |
| `destroy()` | DELETE | `/semester/{id}` | Hapus semester |

**Model yang digunakan:** `Semester`
**View:** `semester/`

---

### `ProgramController`
> File: `app/Http/Controllers/ProgramController.php`
> CRUD program belajar.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/program` | Daftar semua program |
| `create()` | GET | `/program/create` | Form tambah program |
| `store()` | POST | `/program` | Simpan program baru |
| `show()` | GET | `/program/{id}` | Detail program |
| `edit()` | GET | `/program/{id}/edit` | Form edit program |
| `update()` | PUT | `/program/{id}` | Update program |
| `destroy()` | DELETE | `/program/{id}` | Hapus program |
| `restore()` | POST | `/program/{id}/restore` | Restore program yang terhapus |

**Model yang digunakan:** `Program`
**View:** `program/`

---

### `KelasController`
> File: `app/Http/Controllers/KelasController.php`
> CRUD manajemen kelas (sub-level jenjang).

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/admin/kelas` | Daftar semua kelas |
| `create()` | GET | `/admin/kelas/create` | Form tambah kelas |
| `store()` | POST | `/admin/kelas` | Simpan kelas baru |
| `show()` | GET | `/admin/kelas/{kelas}` | Detail kelas |
| `edit()` | GET | `/admin/kelas/{kelas}/edit` | Form edit kelas |
| `update()` | PUT | `/admin/kelas/{kelas}` | Update kelas |
| `destroy()` | DELETE | `/admin/kelas/{kelas}` | Soft delete kelas |
| `restore()` | POST | `/admin/kelas/{kelas}/restore` | Restore kelas yang terhapus |
| `getKelasByJenjang()` | GET | `/api/jenjang/{jenjang}/kelas` | API: Ambil kelas berdasarkan jenjang |

**Middleware:** `AdminMiddleware`
**Model yang digunakan:** `Kelas`, `Jenjang`
**View:** `admin/kelas/` (index, create, edit, show)

---

## 3.6 Controller Sekolah (Admin)

### `Admin\SekolahController`
> File: `app/Http/Controllers/Admin/SekolahController.php`
> CRUD sekolah/mitra oleh Admin.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/admin/sekolah` | Daftar semua sekolah mitra |
| `create()` | GET | `/admin/sekolah/create` | Form tambah sekolah baru |
| `store()` | POST | `/admin/sekolah` | Simpan sekolah baru |
| `show()` | GET | `/admin/sekolah/{id}` | Detail sekolah |
| `edit()` | GET | `/admin/sekolah/{id}/edit` | Form edit sekolah |
| `update()` | PUT | `/admin/sekolah/{id}` | Update data sekolah |
| `destroy()` | DELETE | `/admin/sekolah/{id}` | Soft delete sekolah |
| `restore()` | POST | `/admin/sekolah/{id}/restore` | Restore sekolah yang terhapus |
| `updatePeserta()` | PUT | `/admin/sekolah/{id}/update-peserta` | Update daftar peserta yang terkait sekolah |

**Middleware:** `AdminMiddleware`
**Model yang digunakan:** `Sekolah`, `User`, `Jenjang`
**View:** `admin/sekolah/` (index, create, edit, show)

---

## 3.7 Controller Kursus (Course)

### `CourseController`
> File: `app/Http/Controllers/CourseController.php`
> CRUD kursus & berbagai tampilan per role (Admin, Mentor, Peserta, Karyawan APD).

| Function | HTTP Method | Route | Middleware | Deskripsi |
|----------|-------------|-------|------------|-----------|
| `index()` | GET | `/courses` | AdminMiddleware / APD | Daftar kursus (tampilan berbeda per role) |
| `create()` | GET | `/courses/create` | AdminMiddleware / APD | Form buat kursus baru |
| `store()` | POST | `/courses` | AdminMiddleware / APD | Simpan kursus baru |
| `show()` | GET | `/courses/{id}` | AdminMiddleware / APD | Detail kursus untuk admin/APD |
| `edit()` | GET | `/courses/{course}/edit` | AdminMiddleware / APD | Form edit kursus |
| `update()` | PUT | `/courses/{course}` | AdminMiddleware / APD | Update data kursus |
| `destroy()` | DELETE | `/courses/{course}` | AdminMiddleware / APD | Soft delete kursus |
| `searchPeserta()` | GET | `/courses/search-peserta` | AdminMiddleware | AJAX: Cari peserta untuk ditambahkan ke kursus |
| `searchMentor()` | GET | `/courses/search-mentor` | auth | AJAX: Cari mentor untuk kursus |
| `addParticipant()` | — | — | — | Tambah peserta ke kursus (internal) |
| `removeParticipant()` | — | — | — | Hapus peserta dari kursus (internal) |
| `indexpeserta()` | GET | `/peserta/kursus` | PesertaMiddleware | Daftar kursus yang diikuti peserta |
| `showPeserta()` | GET | `/peserta/kursus/{course}` | PesertaMiddleware | Detail kursus untuk peserta |
| `showLesson()` | GET | `/peserta/kursus/{courseId}/lesson/{lessonId}` | PesertaMiddleware | Tampilkan materi (lesson) untuk peserta |
| `indexMentor()` | GET | `/mentor/kursus` | MentorMiddleware | Daftar kursus yang diajar mentor |
| `showMentor()` | GET | `/mentor/kursus/{course}` | MentorMiddleware | Detail kursus untuk mentor |
| `showLessonMentor()` | GET | `/mentor/kursus/{course}/lesson/{lesson}` | MentorMiddleware | Tampilkan materi untuk mentor |
| `showJoinFormPeserta()` | GET | `/peserta/gabung-kursus` | PesertaMiddleware | Form gabung kursus via kode unik |
| `joinWithCodePeserta()` | POST | `/peserta/gabung-kursus` | PesertaMiddleware | Proses gabung kursus dengan kode |
| `overview()` | GET | `/mentor/kursus/{course}/overview` | MentorOrPeserta | Halaman overview kursus (mentor) |
| `project()` | GET | `/mentor/kursus/{course}/project` | MentorOrPeserta | Daftar project dalam kursus |
| `showSilabus()` | GET | `/mentor/kursus/{id}/silabus` | MentorOrPeserta | Tampilkan silabus kursus |
| `previewSilabus()` | GET | `/mentor/kursus/{id}/silabus-preview` | MentorOrPeserta | Preview PDF silabus |
| `uploadSilabus()` | POST | `/courses/{course}/upload-silabus` | AdminMiddleware | Upload file silabus PDF |
| `uploadRpp()` | POST | `/courses/{course}/upload-rpp` | AdminMiddleware | Upload file RPP PDF |
| `showAllPeserta()` | GET | `/mentor/kursus/{course}/peserta` | MentorOrPeserta | Daftar semua peserta dalam kursus |
| `showAssignment()` | GET | `/mentor/kursus/{course}/assignment` | MentorOrPeserta | Daftar tugas/assignment dalam kursus |
| `listMeetingsForScoring()` | GET | `/mentor/kursus/{course}/scores` | MentorOrPeserta | Daftar pertemuan untuk input nilai |

**Model yang digunakan:** `Course`, `User`, `Enrollment`, `Lesson`, `Meeting`, `Score`, `Project`, `Jenjang`, `Kategori`, `Sekolah`, `Kelas`, `Program`, `Attendance`
**View:** `courses/` (index, create, edit, show, showlesson, showproject, dll)

---

### `ParticipantController`
> File: `app/Http/Controllers/ParticipantController.php`
> Mengelola pendaftaran peserta ke dalam kursus.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `form()` | GET | `/courses/{course}/formparticipant` | Form tambah peserta ke kursus |
| `store()` | POST | `/courses/{course}/participants` | Simpan peserta (single/bulk) ke kursus |
| `updateStatusParticipant()` | PUT | `/courses/{course}/participants/{user}/status` | Update status peserta dalam kursus |
| `destroy()` | DELETE | `/courses/{course}/participants/{user}` | Hapus peserta dari kursus |

**Model yang digunakan:** `Enrollment`, `User`, `Course`
**View:** `courses/formparticipant.blade.php`

---

## 3.8 Controller Pertemuan (Meeting)

### `MeetingController`
> File: `app/Http/Controllers/MeetingController.php`
> CRUD pertemuan/sesi dalam kursus.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `create()` | GET | `/admin/courses/{course}/meetings/create` | Form buat pertemuan baru |
| `store()` | POST | `/admin/courses/{course}/meetings` | Simpan pertemuan baru |
| `edit()` | GET | `/admin/courses/{course}/meetings/{meeting}/edit` | Form edit pertemuan |
| `update()` | PUT | `/admin/courses/{course}/meetings/{meeting}` | Update pertemuan |
| `destroy()` | DELETE | `/admin/courses/{course}/meetings/{meeting}` | Hapus pertemuan |
| `show()` | GET | `/courses/{course}/meetings/{meeting}` | Detail pertemuan (mentor & peserta) |

**Middleware:** `AdminMiddleware` (CRUD), `MentorOrPesertaMiddleware` (show)
**Model yang digunakan:** `Meeting`, `Course`, `Lesson`, `Assignment`
**View:** `courses/formmeetings.blade.php`, `meetings/`

---

## 3.9 Controller Materi (Lesson)

### `LessonController`
> File: `app/Http/Controllers/LessonController.php`
> CRUD materi/konten pembelajaran dalam kursus.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `create()` | GET | `/courses/{course}/lessons/create` | Form tambah materi baru |
| `store()` | POST | `/courses/{course}/lessons` | Simpan materi baru |
| `edit()` | GET | `/courses/{course}/lessons/{lesson}/edit` | Form edit materi |
| `update()` | PUT | `/courses/{course}/lessons/{lesson}` | Update materi |
| `destroy()` | DELETE | `/courses/{course}/lessons/{lesson}` | Hapus materi |
| `show()` | GET | `/courses/{course}/lessons/{lesson}` | Detail materi (admin view) |

**Middleware:** `AdminMiddleware` atau `DivisiMiddleware:APD`
**Model yang digunakan:** `Lesson`, `Course`, `Meeting`
**View:** `courses/formlesson.blade.php`, `courses/showlesson.blade.php`

---

## 3.10 Controller Absensi (Attendance)

### `AttendanceController`
> File: `app/Http/Controllers/AttendanceController.php`
> Mengelola semua fitur absensi (admin, mentor, peserta).

| Function | HTTP Method | Route | Middleware | Deskripsi |
|----------|-------------|-------|------------|-----------|
| `adminIndex()` | GET | `/admin/attendances` | AdminMiddleware | Daftar semua absensi (admin) |
| `exportAttendances()` | POST | `/admin/attendances/export` | AdminMiddleware | Export data absensi |
| `show()` | GET | `/admin/attendances/{attendance}` | AdminMiddleware | Detail absensi |
| `index()` | GET | `/absensi` | MentorOrPeserta | Halaman absensi utama |
| `create()` | GET | `/absensi/create/{course}` | MentorOrPeserta | Form buat absensi kursus |
| `store()` | POST | `/absensi/store` | MentorOrPeserta | Simpan data absensi kursus |
| `activities()` | GET | `/absensi/kegiatan` | MentorOrPeserta | Daftar kegiatan untuk absensi |
| `createActivity()` | GET | `/absensi/kegiatan/{activity}/buat` | MentorOrPeserta | Form absensi kegiatan |
| `storeActivity()` | POST | `/absensi/kegiatan/{activity}/simpan` | MentorOrPeserta | Simpan absensi kegiatan |
| `rekap()` | GET | `/absensi/rekap` | role:2,3 | Rekap absensi personal |
| `input()` | GET | `/absensi/{course}/input` | MentorOrPeserta | Form input absensi per kursus |
| `storeInput()` | POST | `/absensi/{course}/store` | MentorOrPeserta | Simpan input absensi |
| `indexMentor()` | GET | `/mentor/attendances` | MentorMiddleware | Daftar absensi mentor (per kursus) |
| `selectMeeting()` | GET | `/mentor/attendances/{course}/select-meeting` | MentorMiddleware | Pilih pertemuan untuk absensi |
| `createMentor()` | GET | `/mentor/attendances/{course}/{meeting}/create` | MentorMiddleware | Form absensi per pertemuan (mentor) |
| `storeMentor()` | POST | `/mentor/attendances` | MentorMiddleware | Simpan absensi per pertemuan |
| `history()` | GET | `/mentor/attendances/{course}/history` | MentorMiddleware | Riwayat absensi kursus |

**Model yang digunakan:** `Attendance`, `Course`, `Meeting`, `Enrollment`, `User`, `Activity`
**View:** `attendances/admin/`, `attendances/mentor/`, `attendances/peserta/`

---

### `MentorAttendanceController`
> File: `app/Http/Controllers/MentorAttendanceController.php`
> Absensi kehadiran mentor sendiri (self-attendance).

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `courses()` | GET | `/mentor/absen` | Daftar kursus untuk absen diri mentor |
| `meetings()` | GET | `/mentor/absen/{course}/meetings` | Pilih pertemuan untuk absen diri |
| `create()` | GET | `/mentor/absen/{course}/meetings/{meeting}` | Form absen diri mentor |
| `store()` | POST | `/mentor/absen` | Simpan absen diri mentor |

**Middleware:** `MentorMiddleware`
**Model yang digunakan:** `Attendance`, `Course`, `Meeting`, `User`
**View:** `attendances/mentor/mentor_attandances/`

---

### `SekolahAttendanceController`
> File: `app/Http/Controllers/SekolahAttendanceController.php`
> Tampilan absensi untuk akun sekolah.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/sekolah/attendances` | Daftar absensi peserta dari sekolah |
| `show()` | GET | `/sekolah/attendances/{attendance}` | Detail absensi peserta |

**Middleware:** `SekolahMiddleware`
**Model yang digunakan:** `Attendance`, `Enrollment`, `Course`, `Sekolah`
**View:** `attendances/sekolah/`

---

## 3.11 Controller Penilaian (Score)

### `ScoreController`
> File: `app/Http/Controllers/ScoreController.php`
> Input dan simpan nilai peserta per pertemuan oleh mentor.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `input()` | GET | `/mentor/{course}/{meeting}/input` | Form input nilai untuk peserta per pertemuan |
| `store()` | POST | `/mentor/scores/{course}/{meeting}/store` | Simpan nilai peserta |

**Middleware:** `MentorOrPesertaMiddleware`
**Model yang digunakan:** `Score`, `Course`, `Meeting`, `User`, `Enrollment`
**View:** — (form pada halaman meeting)

---

### `ScoreReportController`
> File: `app/Http/Controllers/ScoreReportController.php`
> Rekap laporan nilai per kursus (mentor view).

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/rekap-nilai/{course}` | Tampilkan rekap nilai semua peserta dalam kursus |
| `exportExcel()` | GET | `/rekap-nilai/{course}/export-excel` | Export rekap nilai ke format Excel |
| `exportPdf()` | GET | `/rekap-nilai/{course}/export-pdf` | Export rekap nilai ke format PDF |

**Middleware:** `MentorOrPesertaMiddleware`
**Model yang digunakan:** `Score`, `Course`, `Meeting`, `Enrollment`, `User`
**View:** `laporan/nilai/mentor/`

---

### `MentorScoreReportController`
> File: `app/Http/Controllers/MentorScoreReportController.php`
> Laporan nilai lengkap untuk mentor (per kursus, per siswa, export).

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/mentor/laporan/nilai` | Daftar semua kursus untuk laporan nilai |
| `showReport()` | GET | `/mentor/mentor/scores/{course_id}/report` | Laporan nilai detail per kursus |
| `showStudentScore()` | GET | `/mentor/mentor/scores/student/{student}` | Laporan nilai individual per siswa |
| `exportExcel()` | GET | `/mentor/mentor/scores/{course}/export-excel` | Export nilai ke Excel |
| `exportPdf()` | GET | `/mentor/export/pdf/{id}` | Export nilai ke PDF |

**Middleware:** `MentorMiddleware`
**Model yang digunakan:** `Score`, `Course`, `Enrollment`, `User`, `Meeting`
**View:** `laporan/nilai/mentor/`

---

## 3.12 Controller Tugas & Pengumpulan (Assignment & Submission)

### `AssignmentController`
> File: `app/Http/Controllers/AssignmentController.php`
> Membuat tugas dan melihat hasil pengumpulan tugas.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `store()` | POST | `/{course}/assignment/store` | Simpan tugas baru ke pertemuan |
| `submissions()` | GET | `/mentor/assignment/{assignment}/submissions` | Daftar submission peserta untuk tugas ini |

**Middleware:** `MentorOrPesertaMiddleware`
**Model yang digunakan:** `Assignment`, `Meeting`, `AssignmentSubmission`, `User`

---

### `SubmissionController`
> File: `app/Http/Controllers/SubmissionController.php`
> Pengumpulan tugas oleh peserta.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/assignments` | Daftar tugas yang harus dikerjakan peserta |
| `store()` | POST | `/assignments/{assignment}/submit` | Kumpulkan file tugas |
| `update()` | POST | `/assignments/{assignment}/update` | Update/revisi pengumpulan tugas |

**Middleware:** `PesertaMiddleware`
**Model yang digunakan:** `AssignmentSubmission`, `Assignment`, `User`
**View:** `assignments/peserta/`

---

## 3.13 Controller Project

### `ProjectController`
> File: `app/Http/Controllers/ProjectController.php`
> CRUD project coding peserta (HTML/CSS/JS).

| Function | HTTP Method | Route | Middleware | Deskripsi |
|----------|-------------|-------|------------|-----------|
| `index()` | GET | `/admin/projects` | AdminMiddleware | Daftar semua project (admin) |
| `create()` | GET | `/projects/peserta/create` | PesertaMiddleware | Form buat project baru (peserta) |
| `store()` | POST | `/projects/peserta` | PesertaMiddleware | Simpan project baru |
| `createCourse()` | GET | `/courses/{course}/projects/create` | auth | Form buat project dari kursus |
| `storeCourse()` | POST | `/courses/{course}/projects/store` | auth | Simpan project dari kursus |
| `showPeserta()` | GET | `/projects/{project}` | PesertaMiddleware | Detail project peserta |
| `showCourse()` | GET | `/courses/{course}/projects/{project}/show` | auth | Detail project dalam konteks kursus |
| `showAdmin()` | GET | `/admin/projects/{project}` | AdminMiddleware | Detail project (admin) |
| `showMentor()` | GET | `/mentor/projects/{project}` | MentorMiddleware | Detail project (mentor) |
| `showKaryawan()` | GET | `/karyawan/projects/{project}` | DivisiMiddleware | Detail project (karyawan) |
| `edit()` | GET | `/projects/peserta/{project}/edit` | PesertaMiddleware | Form edit project |
| `update()` | PUT | `/projects/peserta/{project}` | PesertaMiddleware | Update project |
| `destroy()` | DELETE | `/projects/peserta/{project}` | PesertaMiddleware | Hapus project |

**Model yang digunakan:** `Project`, `Course`, `User`
**View:** `courses/showproject.blade.php`, `projects/`

---

## 3.14 Controller Jurnal / Catatan Mentor

### `MentorNoteController`
> File: `app/Http/Controllers/MentorNoteController.php`
> CRUD catatan jurnal pertemuan oleh mentor.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/mentor/notes` | Daftar kursus yang bisa ditulis catatan |
| `meetings()` | GET | `/mentor/notes/{course}/meetings` | Daftar pertemuan dalam kursus |
| `create()` | GET | `/mentor/notes/create/{meeting}` | Form buat catatan pertemuan |
| `store()` | POST | `/mentor/notes/store/{meeting}` | Simpan catatan pertemuan |
| `show()` | GET | `/mentor/notes/show/{meeting}` | Lihat catatan pertemuan |
| `edit()` | GET | `/mentor/notes/edit/{meeting}` | Form edit catatan |
| `update()` | PUT | `/mentor/notes/update/{meeting}` | Update catatan |

**Middleware:** `MentorMiddleware`
**Model yang digunakan:** `MentorNote`, `Meeting`, `Course`
**View:** `jurnal/mentor/`

---

### `AdminMentorNoteController`
> File: `app/Http/Controllers/AdminMentorNoteController.php`
> Melihat catatan mentor (read-only untuk Admin).

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/admin/mentor-notes` | Daftar semua kursus yang ada catatan mentornya |
| `meetings()` | GET | `/admin/mentor-notes/course/{course}` | Daftar pertemuan dalam kursus (admin view) |
| `show()` | GET | `/admin/mentor-notes/meeting/{meeting}` | Detail catatan pertemuan |

**Middleware:** `AdminMiddleware`
**Model yang digunakan:** `MentorNote`, `Meeting`, `Course`
**View:** `jurnal/admin/`

---

### `SekolahMentorNoteController`
> File: `app/Http/Controllers/SekolahMentorNoteController.php`
> Melihat catatan mentor (read-only untuk Sekolah).

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/sekolah/mentor-notes` | Daftar kursus milik sekolah |
| `meetings()` | GET | `/sekolah/mentor-notes/{course}/meetings` | Daftar pertemuan dalam kursus |
| `show()` | GET | `/sekolah/mentor-notes/meeting/{meeting}` | Detail catatan pertemuan |

**Middleware:** `SekolahMiddleware`
**Model yang digunakan:** `MentorNote`, `Meeting`, `Course`, `Sekolah`
**View:** `jurnal/sekolah/`

---

## 3.15 Controller Laporan Absensi Mentor

### `MentorAttendanceReportController`
> File: `app/Http/Controllers/MentorAttendanceReportController.php`
> Laporan kehadiran mentor (rekap per kursus & diri sendiri).

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/mentor/attendance` | Daftar kursus untuk laporan absensi |
| `show()` | GET | `/mentor/attendance/recap/{course}` | Rekap absensi mentor di kursus tersebut |
| `selfAttendance()` | GET | `/mentor/laporan/absensi-mentor` | Laporan absensi diri sendiri (mentor) |
| `exportRecapExcel()` | GET | `/mentor/mentor/courses/{course}/attendance/export-excel` | Export rekap absensi ke Excel |

**Middleware:** `MentorMiddleware`
**Model yang digunakan:** `Attendance`, `Course`, `Meeting`, `User`
**View:** `laporan/absensi/mentor/`

---

## 3.16 Controller Sertifikat

### `CertificateController`
> File: `app/Http/Controllers/CertificateController.php`
> Manajemen sertifikat peserta & kegiatan.

| Function | HTTP Method | Route | Middleware | Deskripsi |
|----------|-------------|-------|------------|-----------|
| `indexAdmin()` | GET | `/certificates` | AdminMiddleware | Daftar semua sertifikat (admin) |
| `indexPeserta()` | GET | `/my-certificates` | PesertaMiddleware | Daftar sertifikat milik peserta |
| `createCourses()` | GET | `/certificates/create/{courseId}` | AdminMiddleware | Form buat sertifikat dari kursus |
| `create()` | GET | `/certificates/create` | AdminMiddleware | Form buat sertifikat bebas |
| `store()` | POST | `/certificates` | AdminMiddleware | Simpan sertifikat baru |
| `showAdmin()` | GET | `/certificates/{id}` | AdminMiddleware | Detail sertifikat (admin) |
| `showPeserta()` | GET | `/my-certificates/{id}` | PesertaMiddleware | Detail sertifikat (peserta) |
| `edit()` | GET | `/certificates/{id}/edit` | AdminMiddleware | Form edit sertifikat |
| `update()` | PUT | `/certificates/{id}` | AdminMiddleware | Update sertifikat |

**Model yang digunakan:** `Certificate`, `User`, `Course`, `Activity`
**View:** `certificates/admin/`, `certificates/peserta/`

---

## 3.17 Controller Kegiatan (Activity)

### `ActivityController`
> File: `app/Http/Controllers/ActivityController.php`
> CRUD kegiatan non-kursus (seminar, workshop, dll) beserta pesertanya.

| Function | HTTP Method | Route | Middleware | Deskripsi |
|----------|-------------|-------|------------|-----------|
| `index()` | GET | `/admin/activities` | AdminMiddleware / APD | Daftar semua kegiatan |
| `create()` | GET | `/admin/activities/create` | AdminMiddleware / APD | Form buat kegiatan baru |
| `store()` | POST | `/admin/activities` | AdminMiddleware / APD | Simpan kegiatan baru |
| `show()` | GET | `/admin/activities/{activity}` | AdminMiddleware / APD | Detail kegiatan |
| `edit()` | GET | `/admin/activities/{activity}/edit` | AdminMiddleware / APD | Form edit kegiatan |
| `update()` | PUT | `/admin/activities/{activity}` | AdminMiddleware / APD | Update kegiatan |
| `destroy()` | DELETE | `/admin/activities/{activity}` | AdminMiddleware / APD | Hapus kegiatan |
| `manageParticipants()` | GET | `/admin/activities/{activity}/participants` | AdminMiddleware / APD | Halaman kelola peserta kegiatan |
| `addParticipantForm()` | GET | `/admin/activities/{activity}/participants/add` | AdminMiddleware / APD | Form tambah peserta kegiatan |
| `addParticipant()` | — | — | — | Tambah peserta (internal) |
| `storeParticipants()` | POST | `/admin/activities/{activity}/participants` | AdminMiddleware / APD | Simpan peserta kegiatan |
| `removeParticipant()` | DELETE | `/admin/activities/{activity}/participants/{user}` | AdminMiddleware / APD | Hapus peserta kegiatan |

**Model yang digunakan:** `Activity`, `ActivityUser`, `User`, `Jenjang`
**View:** `activities/`

---

## 3.18 Controller FAQ

### `FaqController`
> File: `app/Http/Controllers/FaqController.php`
> CRUD FAQ dan tampilan publik FAQ.

| Function | HTTP Method | Route | Middleware | Deskripsi |
|----------|-------------|-------|------------|-----------|
| `redirectBasedOnRole()` | GET | `/faq` | auth | Redirect ke FAQ sesuai role pengguna |
| `showPublicFaqs()` | GET | `/faq` (publik) | — | Tampilkan FAQ publik untuk tamu |
| `index()` | GET | `/admin/faq` | Admin / MRC | Daftar semua FAQ |
| `create()` | GET | `/admin/faq/create` | Admin / MRC | Form buat FAQ baru |
| `store()` | POST | `/admin/faq` | Admin / MRC | Simpan FAQ baru |
| `show()` | GET | `/admin/faq/{faq}` | Admin / MRC | Detail FAQ |
| `edit()` | GET | `/admin/faq/{faq}/edit` | Admin / MRC | Form edit FAQ |
| `update()` | PUT | `/admin/faq/{faq}` | Admin / MRC | Update FAQ |
| `destroy()` | DELETE | `/admin/faq/{faq}` | Admin / MRC | Hapus FAQ |

**Model yang digunakan:** `Faq`, `FaqFeedback`, `User`
**View:** `admin/faq/`, `faq/public.blade.php`

---

### `FaqFeedbackController`
> File: `app/Http/Controllers/FaqFeedbackController.php`
> Simpan feedback pengguna terhadap FAQ.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `store()` | POST | — | Simpan feedback (helpful/not helpful) untuk FAQ |

**Model yang digunakan:** `FaqFeedback`, `Faq`

---

## 3.19 Controller Helpdesk Tiket

### `HelpdeskTicketController`
> File: `app/Http/Controllers/HelpdeskTicketController.php`
> CRUD tiket helpdesk (peserta, tamu, dan admin/HD).

| Function | HTTP Method | Route | Middleware | Deskripsi |
|----------|-------------|-------|------------|-----------|
| `index()` | GET | `/admin/helpdesk` | Admin / HD | Daftar semua tiket helpdesk |
| `create()` | GET | `/peserta/helpdesk/create` | PesertaMiddleware | Form buat tiket (peserta) |
| `store()` | POST | `/peserta/helpdesk` | PesertaMiddleware | Simpan tiket baru |
| `show()` | GET | `/admin/helpdesk/ticket/{id}` | Admin / HD | Detail tiket (admin/HD view) |
| `close()` | PUT | `/admin/helpdesk/ticket/{id}/close` | Admin / HD | Tutup/selesaikan tiket |
| `destroy()` | DELETE | — | Admin | Hapus tiket |
| `guestCreate()` | GET | `/guest/helpdesk/create` | — | Form buat tiket (tamu tanpa login) |
| `guestStore()` | POST | `/guest/helpdesk/store` | — | Simpan tiket tamu |

**Model yang digunakan:** `HelpdeskTicket`, `HelpdeskMessage`, `User`
**View:** `admin/helpdesk/`

---

### `HelpdeskMessageController`
> File: `app/Http/Controllers/HelpdeskMessageController.php`
> Mengirim balasan pesan dalam tiket helpdesk.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `store()` | POST | `/admin/helpdesk/ticket/{id}/message` | Simpan pesan balasan dalam tiket |

**Model yang digunakan:** `HelpdeskMessage`, `HelpdeskTicket`, `User`

---

## 3.20 Controller Dokumen Sekolah

### `SchoolDocumentController` (Sekolah)
> File: `app/Http/Controllers/SchoolDocumentController.php`
> Upload & kelola dokumen oleh akun sekolah.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/sekolah/documents` | Daftar dokumen yang diupload sekolah |
| `store()` | POST | `/sekolah/documents` | Upload dokumen baru |
| `destroy()` | DELETE | `/sekolah/documents/{document}` | Hapus dokumen |
| `download()` | GET | `/sekolah/documents/{document}/download` | Download dokumen |
| `downloadParticipantTemplate()` | GET | `/sekolah/documents/download-participant-template` | Download template Excel import peserta |

**Middleware:** `SekolahMiddleware`
**Model yang digunakan:** `SchoolDocument`, `Sekolah`, `User`
**View:** `admin/document/index.blade.php`

---

### `Admin\SchoolDocumentController` (Admin)
> File: `app/Http/Controllers/Admin/SchoolDocumentController.php`
> Melihat & mendownload dokumen sekolah (admin view).

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/admin/school-documents` | Daftar semua dokumen dari semua sekolah |
| `download()` | GET | `/admin/school-documents/{document}/download` | Download dokumen sekolah |
| `destroy()` | DELETE | — | Hapus dokumen (opsional) |

**Middleware:** `AdminMiddleware`
**Model yang digunakan:** `SchoolDocument`, `Sekolah`

---

## 3.21 Controller E-Raport

### `Admin\EraportTemplateController`
> File: `app/Http/Controllers/Admin/EraportTemplateController.php`
> CRUD template raport digital oleh admin.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/admin/eraport/templates` | Daftar semua template raport |
| `create()` | GET | `/admin/eraport/templates/create` | Form buat template baru |
| `store()` | POST | `/admin/eraport/templates` | Simpan template baru |
| `edit()` | GET | `/admin/eraport/templates/{id}/edit` | Form edit template |
| `update()` | PUT | `/admin/eraport/templates/{id}` | Update template |
| `destroy()` | DELETE | `/admin/eraport/templates/{id}` | Hapus template |

**Middleware:** `AdminMiddleware`
**Model yang digunakan:** `EraportTemplate`, `Jenjang`
**View:** `admin/eraport/templates/`

---

### `Admin\EraportBatchController`
> File: `app/Http/Controllers/Admin/EraportBatchController.php`
> Manajemen batch (batch = sekali penerbitan raport untuk 1 kursus 1 semester) oleh admin.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/admin/eraport/batches` | Daftar semua batch raport |
| `create()` | GET | `/admin/eraport/batches/create` | Form buat batch baru |
| `store()` | POST | `/admin/eraport/batches` | Simpan batch baru + generate entri per siswa |
| `show()` | GET | `/admin/eraport/batches/{batch}` | Detail batch & daftar entri nilai mentor |
| `validateBatch()` | POST | `/admin/eraport/batches/{batch}/validate` | Validasi kelengkapan data batch |
| `publish()` | POST | `/admin/eraport/batches/{batch}/publish` | Publikasikan raport (generate PDF) |
| `reopen()` | POST | `/admin/eraport/batches/{batch}/reopen` | Buka kembali batch untuk revisi |
| `downloadEntryPdf()` | GET | `/admin/eraport/batches/{batch}/entries/{entry}/pdf` | Download PDF raport per siswa |
| `exportZip()` | GET | `/admin/eraport/batches/{batch}/export-zip` | Export semua PDF raport dalam 1 ZIP |

**Middleware:** `AdminMiddleware`
**Model yang digunakan:** `EraportBatch`, `EraportEntry`, `Eraport`, `EraportTemplate`, `Course`, `Semester`, `User`
**View:** `admin/eraport/batches/`

---

### `Mentor\EraportEntryController`
> File: `app/Http/Controllers/Mentor/EraportEntryController.php`
> Input nilai raport per siswa oleh mentor.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/mentor/eraport/batches` | Daftar batch raport yang harus diisi mentor |
| `showBatch()` | GET | `/mentor/eraport/batches/{batch}` | Detail batch & daftar siswa yang harus diisi |
| `edit()` | GET | `/mentor/eraport/entries/{entry}/edit` | Form edit nilai raport per siswa |
| `update()` | PUT | `/mentor/eraport/entries/{entry}` | Update nilai raport siswa |

**Middleware:** `MentorMiddleware`
**Model yang digunakan:** `EraportEntry`, `EraportBatch`, `User`
**View:** — (menggunakan blade batch show)

---

### `School\EraportSchoolController`
> File: `app/Http/Controllers/School/EraportSchoolController.php`
> Akses raport digital untuk akun sekolah.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/sekolah/eraport` | Daftar raport yang tersedia untuk sekolah |
| `download()` | GET | `/sekolah/eraport/{eraport}/download` | Download PDF raport |

**Middleware:** `SekolahMiddleware`
**Model yang digunakan:** `Eraport`, `Sekolah`, `EraportBatch`

---

### `Student\EraportController`
> File: `app/Http/Controllers/Student/EraportController.php`
> Akses raport digital untuk peserta/siswa.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/peserta/eraport` | Daftar raport milik peserta |
| `show()` | GET | `/peserta/eraport/{eraport}` | Detail raport peserta |
| `download()` | GET | `/peserta/eraport/{eraport}/download` | Download PDF raport |

**Middleware:** `PesertaMiddleware`
**Model yang digunakan:** `Eraport`, `EraportBatch`, `User`

---

### `EraportVerifyController`
> File: `app/Http/Controllers/EraportVerifyController.php`
> Verifikasi keaslian raport via QR Code token (publik, tanpa login).

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `__invoke()` | GET | `/eraport/verify/{token}` | Verifikasi raport berdasarkan token unik |

**Model yang digunakan:** `Eraport`
**View:** `eraport/verify.blade.php`

---

## 3.22 Controller Laporan Nilai (Admin & Sekolah)

### `Admin\ReportController`
> File: `app/Http/Controllers/Admin/ReportController.php`
> Laporan nilai per kursus (admin): lihat, edit, dan export.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `nilaiIndex()` | GET | `/admin/reports/nilai` | Daftar kursus untuk laporan nilai |
| `show()` | GET | `/admin/reports/nilai/{course}` | Detail laporan nilai kursus |
| `edit()` | GET | `/admin/reports/nilai/{course}/edit` | Form edit/override nilai |
| `update()` | PUT | `/admin/reports/nilai/{course}` | Update nilai yang diedit |
| `exportNilai()` | GET | `/admin/reports/nilai/{course}/export` | Export nilai ke Excel |
| `exportNilaiPdf()` | GET | `/admin/reports/nilai/{course}/export-pdf` | Export nilai ke PDF |

**Middleware:** `AdminMiddleware`
**Model yang digunakan:** `Score`, `Course`, `Enrollment`, `User`, `Meeting`
**View:** `admin/reports/nilai/`

---

### `Sekolah\ReportController`
> File: `app/Http/Controllers/Sekolah/ReportController.php`
> Laporan nilai untuk akun sekolah (read-only + export).

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `nilaiIndex()` | GET | `/sekolah/reports/nilai` | Daftar kursus untuk laporan nilai sekolah |
| `nilaiShow()` | GET | `/sekolah/reports/nilai/{id}` | Detail laporan nilai |
| `exportNilai()` | GET | `/sekolah/reports/nilai/{id}/export` | Export nilai ke Excel |
| `exportNilaiPdf()` | GET | `/sekolah/reports/nilai/{id}/export-pdf` | Export nilai ke PDF |

**Middleware:** `SekolahMiddleware`
**View:** `laporan/nilai/` (sekolah view)

---

## 3.23 Controller Silabus Sekolah

### `Sekolah\SilabusController`
> File: `app/Http/Controllers/Sekolah/SilabusController.php`
> Akses silabus kursus untuk akun sekolah (read-only).

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/sekolah/silabus` | Daftar kursus yang ada silabus/RPP-nya |
| `show()` | GET | `/sekolah/silabus/{id}` | Detail / tampilkan silabus kursus |

**Middleware:** `SekolahMiddleware`
**Model yang digunakan:** `Course`, `Sekolah`

---

## 3.24 Controller Infografis

### `Admin\InfografisController`
> File: `app/Http/Controllers/Admin/InfografisController.php`
> Halaman infografis statistik untuk admin, dan pengelolaan resume/ringkasan.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/admin/infografis` | Tampilkan halaman infografis (tanpa auth) |
| `export()` | GET | `/admin/infografis/export` | Export infografis ke format PDF |
| `saveResume()` | POST | `/admin/infografis/resume/save` | Simpan ringkasan/resume infografis |
| `approveResume()` | POST | `/admin/infografis/resume/approve` | Approve resume infografis |
| `unapproveResume()` | POST | `/admin/infografis/resume/unapprove` | Batalkan approval resume |
| `boot()` | — | — | Method boot/init controller |

**Model yang digunakan:** `Course`, `Enrollment`, `User`, `Sekolah`
**View:** `admin/infografis/`

---

### `Sekolah\InfografisController`
> File: `app/Http/Controllers/Sekolah/InfografisController.php`
> Infografis khusus untuk akun sekolah.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/sekolah/infografis` | Tampilkan infografis sekolah |
| `export()` | GET | `/sekolah/infografis/export` | Export infografis sekolah ke PDF |

**Model yang digunakan:** `Course`, `Enrollment`, `Sekolah`, `Attendance`

---

## 3.25 Controller Semester Promote & Snapshot

### `Admin\SemesterPromotionController`
> File: `app/Http/Controllers/Admin/SemesterPromotionController.php`
> Proses kenaikan semester (naik kelas) untuk semua peserta aktif.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/admin/semester-promote` | Halaman semester promote |
| `preview()` | POST | `/admin/semester-promote/preview` | Preview data yang akan diproses kenaikan |
| `activate()` | POST | `/admin/semester-promote/activate` | Aktifkan semester baru |
| `run()` | POST | `/admin/semester-promote/run` | Jalankan proses kenaikan semester |

**Middleware:** `AdminMiddleware`
**Model yang digunakan:** `Enrollment`, `Semester`, `User`, `Kelas`, `Jenjang`
**View:** `admin/semester_promote/`

---

### `Admin\SemesterSnapshotController`
> File: `app/Http/Controllers/Admin/SemesterSnapshotController.php`
> Membuat snapshot/backup data nilai & absensi di akhir semester.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/admin/semester-snapshot` | Halaman semester snapshot |
| `check()` | POST | `/admin/semester-snapshot/check` | Cek status data yang akan di-snapshot |
| `apply()` | POST | `/admin/semester-snapshot/apply` | Jalankan proses snapshot |

**Middleware:** `AdminMiddleware`
**Model yang digunakan:** `Enrollment`, `Semester`, `Score`, `Attendance`
**View:** `admin/semester_snapshot/`

---

## 3.26 Controller Peserta Kursus (Tampilan Terstruktur)

### `Peserta\KursusController`
> File: `app/Http/Controllers/Peserta/KursusController.php`
> Tampilan terstruktur halaman kursus untuk peserta (dengan tab navigasi).

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `overview()` | GET | `/peserta/kursus/{course}/overview` | Tab overview/ringkasan kursus |
| `meetings()` | GET | `/peserta/kursus/{course}/meetings` | Tab daftar pertemuan kursus |
| `assignments()` | GET | `/peserta/kursus/{course}/assignments` | Tab daftar tugas kursus |
| `projects()` | GET | `/peserta/kursus/{course}/projects` | Tab daftar project kursus |
| `showLesson()` | GET | — | Tampilkan materi lesson tertentu |

**Middleware:** `PesertaMiddleware`
**Model yang digunakan:** `Course`, `Enrollment`, `Meeting`, `Assignment`, `Project`, `Lesson`

---

## 3.27 Controller Halaman Publik & Invoice

### `InvoiceController`
> File: `app/Http/Controllers/InvoiceController.php`
> Cek dan tampilkan invoice pembayaran Koding KA-25.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `checkInvoice()` | POST | `/cek-invoice` | Proses pencarian invoice berdasarkan NPSN/kode |
| `invoicePaudView()` | GET | `/invoice-paud` | Halaman invoice PAUD |
| `cekInvoicePaud()` | POST | `/cek-invoice-paud` | Proses cek invoice PAUD |

**View:** `koding-ka25/invoice.blade.php`, `kka-paud/invoicepaud.blade.php`

---

### `CekPembayaranPaudController`
> File: `app/Http/Controllers/CekPembayaranPaudController.php`
> Cek status pembayaran & kwitansi untuk program KKA PAUD.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `showInvoiceForm()` | GET | `/invoice-paud` | Tampilkan form cek invoice PAUD |
| `cekInvoicePaud()` | POST | `/cek-invoice-paud` | Proses cek invoice PAUD |
| `showKwitansiForm()` | GET | `/kwitansi-paud` | Tampilkan form cek kwitansi PAUD |
| `cekKwitansiPaud()` | POST | `/cek-kwitansi-paud` | Proses cek kwitansi PAUD |

**View:** `kka-paud/invoicepaud.blade.php`, `kka-paud/kwitansipaud.blade.php`

---

### `CekPendaftaranController`
> File: `app/Http/Controllers/CekPendaftaranController.php`
> Cek status pendaftaran KKA PAUD.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `index()` | GET | `/kka-paud/cek-pendaftaran` | Halaman cek status pendaftaran |

**View:** `kka-paud/cekpendaftaran.blade.php`

---

### `ReciptController`
> File: `app/Http/Controllers/ReciptController.php`
> Cek kwitansi/receipt pembayaran.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `checkReceipt()` | GET/POST | `/cek-recipt` | Cek dan tampilkan kwitansi pembayaran |

**View:** `koding-ka25/recipt.blade.php`

---

### `ChatLogController`
> File: `app/Http/Controllers/ChatLogController.php`
> Simpan log percakapan chatbot/AI assistant.

| Function | HTTP Method | Route | Deskripsi |
|----------|-------------|-------|-----------|
| `store()` | POST | — | Simpan log chat/pertanyaan ke database |

**Model yang digunakan:** `ChatLog`

---

## 3.28 Ringkasan: Controller ↔ Route ↔ Model ↔ View

| Controller | Jumlah Function | Model Utama | Middleware Utama |
|------------|:--------------:|-------------|-----------------|
| `CourseController` | 28 | Course, Enrollment | Admin, Mentor, Peserta, APD |
| `UserController` | 11 | User, Role | Admin |
| `AttendanceController` | 17 | Attendance, Meeting | Admin, Mentor, Peserta |
| `ActivityController` | 12 | Activity, ActivityUser | Admin, APD |
| `CertificateController` | 9 | Certificate, Course | Admin, Peserta |
| `ProjectController` | 13 | Project, Course | Admin, Mentor, Peserta |
| `Admin\EraportBatchController` | 9 | EraportBatch, Eraport | Admin |
| `JenjangController` | 8 | Jenjang | Admin |
| `KategoriController` | 8 | Kategori | Admin |
| `ProgramController` | 8 | Program | Admin |
| `KelasController` | 9 | Kelas, Jenjang | Admin |
| `Admin\SekolahController` | 9 | Sekolah | Admin |
| `MeetingController` | 6 | Meeting, Course | Admin |
| `LessonController` | 6 | Lesson, Course | Admin, APD |
| `MentorNoteController` | 7 | MentorNote, Meeting | Mentor |
| `FaqController` | 9 | Faq | Admin, MRC |
| `HelpdeskTicketController` | 8 | HelpdeskTicket | Admin, Peserta, HD |
| `ScoreController` | 2 | Score | Mentor |
| `ScoreReportController` | 3 | Score, Course | Mentor |
| `MentorScoreReportController` | 5 | Score, Enrollment | Mentor |
| `MentorAttendanceController` | 4 | Attendance | Mentor |
| `MentorAttendanceReportController` | 4 | Attendance | Mentor |
| `Peserta\KursusController` | 5 | Course, Enrollment | Peserta |
| `Admin\EraportTemplateController` | 6 | EraportTemplate | Admin |
| `Mentor\EraportEntryController` | 4 | EraportEntry | Mentor |
| `Student\EraportController` | 3 | Eraport | Peserta |
| `School\EraportSchoolController` | 2 | Eraport | Sekolah |
| `EraportVerifyController` | 1 | Eraport | — |
| `Admin\InfografisController` | 5 | Course, Enrollment | Admin |
| `Sekolah\InfografisController` | 2 | Course, Sekolah | Sekolah |
| `Admin\SemesterPromotionController` | 4 | Enrollment, Semester | Admin |
| `Admin\SemesterSnapshotController` | 3 | Enrollment, Semester | Admin |
| `Admin\ReportController` | 6 | Score, Course | Admin |
| `Sekolah\ReportController` | 4 | Score, Course | Sekolah |
| `Sekolah\SilabusController` | 2 | Course, Sekolah | Sekolah |
| `SchoolDocumentController` | 5 | SchoolDocument | Sekolah |
| `Admin\SchoolDocumentController` | 3 | SchoolDocument | Admin |
| `ProfileController` | 3 | User | auth |
| `BiodataController` | 4 | Biodata, Kelas | auth |
| `SemesterController` | 6 | Semester | auth |
| `AssignmentController` | 2 | Assignment, Submission | Mentor |
| `SubmissionController` | 3 | AssignmentSubmission | Peserta |
| `ParticipantController` | 4 | Enrollment, User | Admin, APD |
| `SekolahAttendanceController` | 2 | Attendance | Sekolah |
| `AdminMentorNoteController` | 3 | MentorNote | Admin |
| `SekolahMentorNoteController` | 3 | MentorNote | Sekolah |

---

---

# 4. DOKUMENTASI MODELS

> Dokumentasi seluruh model Eloquent yang digunakan dalam sistem, termasuk tabel database, field yang dapat diisi (fillable), relasi antar model, traits yang digunakan, serta method khusus yang tersedia.

---

## 4.1 Model: `User`
> File: `app/Models/User.php`  
> Tabel: `users`  
> Implements: `MustVerifyEmail`  
> Traits: `HasFactory`, `Notifiable`, `SoftDeletes`

**Deskripsi:** Model utama pengguna sistem. Mencakup semua role: Admin, Mentor, Peserta, Karyawan, dan Sekolah.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `name` | string | Nama lengkap pengguna |
| `email` | string | Alamat email (unique) |
| `password` | string | Password (hashed) |
| `foto_diri` | string | Path foto profil |
| `tanggal_lahir` | date | Tanggal lahir |
| `tempat_lahir` | string | Kota/tempat lahir |
| `alamat_tempat_tinggal` | string | Alamat lengkap |
| `instansi` | string | Nama instansi/sekolah |
| `jenjang_id` | int FK | Jenjang pendidikan (→ Jenjang) |
| `jabatan` | string | Jabatan/posisi |
| `bidang_pengajaran` | string | Bidang/mata pelajaran |
| `divisi` | string | Divisi karyawan (APD, MRC, Help Desk) |
| `no_telepon` | string | Nomor telepon |
| `tanggal_bergabung` | date | Tanggal bergabung |
| `surat_tugas` | string | Path file surat tugas |
| `role_id` | int FK | Role pengguna (→ Role) |
| `email_is_placeholder` | bool | Flag email placeholder |
| `email_verified_at` | datetime | Waktu verifikasi email |
| `verified_by_admin_at` | datetime | Waktu verifikasi oleh admin |
| `verified_by_admin_id` | int FK | Admin yang memverifikasi |
| `created_by` | int FK | User yang membuat data ini |
| `updated_by` | int FK | User yang update terakhir |
| `jenis_kelamin` | string | L / P |
| `pendidikan_terakhir` | string | Pendidikan terakhir |
| `pekerjaan` | string | Pekerjaan saat ini |
| `media_sosial` | string | Link media sosial |
| `sekolah_id` | int FK | Sekolah peserta (→ Sekolah) |
| `kelas_id` | int FK | Kelas peserta (→ Kelas) |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `role()` | belongsTo | `Role` | Role pengguna |
| `jenjang()` | belongsTo | `Jenjang` | Jenjang pendidikan |
| `kelas()` | belongsTo | `Kelas` | Kelas yang diikuti |
| `sekolah()` | belongsTo | `Sekolah` | Sekolah asal peserta |
| `creator()` | belongsTo | `User` | Pengguna yang membuat akun ini |
| `updater()` | belongsTo | `User` | Pengguna yang update terakhir |
| `biodata()` | hasOne | `Biodata` | Data biodata lengkap |
| `attendances()` | hasMany | `Attendance` | Riwayat absensi |
| `enrolledCourses()` | belongsToMany | `Course` | Kursus yang diikuti (via enrollments) |
| `coursesTaught()` | hasMany | `Course` (mentor_id) | Kursus yang diajar sebagai mentor |
| `taughtCourses()` | hasMany | `Course` | Alias kursus yang diajar |
| `mentorCourses()` | hasMany | `Course` | Kursus sebagai mentor |
| `activities()` | belongsToMany | `Activity` | Kegiatan yang diikuti |
| `courses()` | hasMany | `Course` | Semua kursus terkait |
| `assignmentSubmissions()` | hasMany | `AssignmentSubmission` | Pengumpulan tugas |
| `meetings()` | belongsToMany | `Meeting` | Pertemuan terkait |
| `enrollments()` | hasMany | `Enrollment` | Data pendaftaran kursus |
| `scores()` | hasMany | `Score` | Nilai penilaian |

### Method Khusus
| Method | Deskripsi |
|--------|-----------|
| `deleteUser()` | Soft delete pengguna |
| `restoreUser()` | Restore pengguna yang dihapus |
| `scopeTrashedUsers()` | Query scope: filter pengguna yang di-soft-delete |
| `isVerified()` | Cek apakah pengguna sudah diverifikasi admin |
| `sendEmailVerificationNotification()` | Override: kirim email verifikasi custom |
| `sendPasswordResetNotification($token)` | Override: kirim email reset password custom |

---

## 4.2 Model: `Course`
> File: `app/Models/Course.php`  
> Tabel: `courses`  
> Traits: `HasFactory`, `SoftDeletes`

**Deskripsi:** Model kursus/kelas pembelajaran. Pusat dari sistem LMS ini karena dihubungkan ke hampir semua entitas lain.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `kode_unik` | string | Kode unik untuk bergabung kursus |
| `mentor_id` | int FK | Mentor utama (→ User) |
| `mentor_id_2` | int FK | Mentor kedua (opsional) |
| `mentor_id_3` | int FK | Mentor ketiga (opsional) |
| `sekolah_id` | int FK | Sekolah yang menyelenggarakan |
| `nama_kelas` | string | Nama kursus/kelas |
| `deskripsi` | text | Deskripsi kursus |
| `kategori_id` | int FK | Kategori kursus |
| `jenjang_id` | int FK | Jenjang pendidikan |
| `kelas_id` | int FK | Kelas yang dituju |
| `program_id` | int FK | Program belajar |
| `level` | string | Level kesulitan kursus |
| `status` | string | Aktif / Nonaktif |
| `waktu_mulai` | date | Tanggal mulai kursus |
| `waktu_akhir` | date | Tanggal selesai kursus |
| `harga` | decimal | Biaya kursus |
| `jumlah_peserta` | int | Kapasitas maksimal peserta |
| `kode_kursus` | string | Kode internal kursus |
| `tanggal_mulai` | date | Tanggal mulai (alternatif) |
| `tanggal_selesai` | date | Tanggal selesai (alternatif) |
| `silabus` | string | Path file silabus PDF |
| `rpp` | string | Path file RPP PDF |
| `created_by` | int FK | User pembuat |
| `updated_by` | int FK | User pengupdate |
| `deleted_by` | int FK | User penghapus |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `mentor()` | belongsTo | `User` (role_id=2) | Mentor utama |
| `mentor2()` | belongsTo | `User` (role_id=2) | Mentor kedua |
| `mentor3()` | belongsTo | `User` (role_id=2) | Mentor ketiga |
| `kategori()` | belongsTo | `Kategori` | Kategori kursus |
| `jenjang()` | belongsTo | `Jenjang` | Jenjang kursus |
| `kelas()` | belongsTo | `Kelas` | Kelas target |
| `program()` | belongsTo | `Program` | Program belajar |
| `sekolah()` | belongsTo | `Sekolah` | Sekolah penyelenggara |
| `enrollments()` | hasMany | `Enrollment` | Daftar peserta terdaftar |
| `users()` | belongsToMany | `User` | Peserta (via enrollments) |
| `participants()` | hasMany | `Enrollment` | Alias enrollments |
| `students()` | belongsToMany | `User` | Siswa/peserta |
| `meetings()` | hasMany | `Meeting` | Pertemuan/sesi |
| `lessons()` | hasMany | `Lesson` | Materi pembelajaran |
| `assignments()` | hasMany | `Assignment` (via meetings) | Tugas-tugas |
| `attendances()` | hasMany | `Attendance` | Data absensi |
| `scores()` | hasMany | `Score` | Nilai penilaian |
| `projects()` | hasMany | `Project` | Project peserta |
| `certificates()` | hasMany | `Certificate` | Sertifikat yang diterbitkan |

---

## 4.3 Model: `Enrollment`
> File: `app/Models/Enrollment.php`  
> Tabel: `enrollments`  
> Extends: `Pivot`

**Deskripsi:** Tabel pivot yang menghubungkan User (peserta) dengan Course. Menyimpan informasi pendaftaran kursus termasuk status, tanggal, dan informasi sekolah/kelas.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `user_id` | int FK | Peserta yang mendaftar |
| `mentor_id` | int FK | Mentor yang mengajar |
| `course_id` | int FK | Kursus yang diikuti |
| `tanggal_daftar` | date | Tanggal mendaftar |
| `tanggal_mulai` | date | Tanggal mulai aktif |
| `tanggal_selesai` | date | Tanggal selesai kursus |
| `status` | string | Status pendaftaran (aktif/selesai/dll) |
| `jenjang_id` | int FK | Jenjang saat pendaftaran |
| `sekolah_id` | int FK | Sekolah asal peserta |
| `kelas_id` | int FK | Kelas peserta |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `user()` | belongsTo | `User` | Peserta yang mendaftar |
| `mentor()` | belongsTo | `User` (mentor_id) | Mentor kursus |
| `course()` | belongsTo | `Course` | Kursus yang diikuti |
| `jenjang()` | belongsTo | `Jenjang` | Jenjang pendidikan |
| `sekolah()` | belongsTo | `Sekolah` | Sekolah asal |
| `kelas()` | belongsTo | `Kelas` | Kelas peserta |
| `attendances()` | hasMany | `Attendance` (user_id) | Riwayat absensi peserta |

---

## 4.4 Model: `Meeting`
> File: `app/Models/Meeting.php`  
> Tabel: `meetings`

**Deskripsi:** Setiap pertemuan/sesi dalam sebuah kursus. Satu kursus memiliki banyak pertemuan.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `course_id` | int FK | Kursus induk |
| `judul` | string | Judul pertemuan |
| `description` | text | Deskripsi materi |
| `pertemuan` | int | Nomor urut pertemuan |
| `tanggal_pelaksanaan` | date | Tanggal pertemuan |
| `jam_mulai` | time | Jam mulai |
| `jam_selesai` | time | Jam selesai |
| `schedule_history` | json | Riwayat perubahan jadwal |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `course()` | belongsTo | `Course` | Kursus induk |
| `lesson()` | hasOne | `Lesson` | Materi yang terkait |
| `assignments()` | hasMany | `Assignment` | Tugas dalam pertemuan ini |
| `attendances()` | hasMany | `Attendance` | Absensi pertemuan ini |
| `note()` | hasOne | `MentorNote` | Catatan jurnal mentor |
| `schedule_history()` | — | — | Accessor riwayat jadwal |

---

## 4.5 Model: `Lesson`
> File: `app/Models/Lesson.php`  
> Tabel: `lessons`

**Deskripsi:** Materi/konten pembelajaran yang terkait dengan pertemuan dalam kursus.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `course_id` | int FK | Kursus induk |
| `pertemuan_id` | int FK | Pertemuan terkait |
| `judul` | string | Judul materi |
| `konten` | longtext | Konten/isi materi |
| `video_url1–3` | string | URL video pembelajaran (1-3) |
| `file_materi1–5` | string | Path file materi (1-5) |
| `attachment_url1–3` | string | URL lampiran tambahan (1-3) |
| `pertemuan_ke` | int | Nomor urut pertemuan |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `course()` | belongsTo | `Course` | Kursus induk |
| `meeting()` | belongsTo | `Meeting` | Pertemuan yang memiliki materi ini |

---

## 4.6 Model: `Attendance`
> File: `app/Models/Attendance.php`  
> Tabel: `attendances`

**Deskripsi:** Data kehadiran/absensi peserta atau mentor di suatu kursus, kegiatan, atau pertemuan.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `enrollment_id` | int FK | Data enrollment peserta |
| `meeting_id` | int FK | Pertemuan yang diabsen |
| `user_id` | int FK | Pengguna yang hadir |
| `course_id` | int FK | Kursus terkait |
| `activity_id` | int FK | Kegiatan terkait (jika bukan kursus) |
| `tanggal` | date | Tanggal absensi |
| `waktu_absen` | time | Jam absensi |
| `longitude` | decimal | Koordinat GPS bujur |
| `latitude` | decimal | Koordinat GPS lintang |
| `file_attache` | string | File lampiran (foto) |
| `ttd_digital` | string | Path tanda tangan digital |
| `recorded_by_user_id` | int FK | User yang mencatat absensi |
| `status` | string | Hadir / Sakit / Izin / Alpha |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `user()` | belongsTo | `User` | Pengguna yang hadir |
| `course()` | belongsTo | `Course` | Kursus absensi |
| `activity()` | belongsTo | `Activity` | Kegiatan absensi |
| `meeting()` | belongsTo | `Meeting` | Pertemuan terkait |
| `student()` | belongsTo | `User` | Alias user (sebagai siswa) |
| `mentor()` | belongsTo | `User` | Mentor yang mencatat |
| `recordedByMentor()` | belongsTo | `User` (recorded_by_user_id) | User yang input absensi |

---

## 4.7 Model: `Score`
> File: `app/Models/Score.php`  
> Tabel: `scores`

**Deskripsi:** Nilai penilaian peserta per pertemuan, diinput oleh mentor.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `meeting_id` | int FK | Pertemuan yang dinilai |
| `peserta_id` | int FK | Peserta yang dinilai |
| `mentor_id` | int FK | Mentor yang menilai |
| `creativity_score` | int | Skor kreativitas (0-100) |
| `program_score` | int | Skor programming (0-100) |
| `design_score` | int | Skor desain (0-100) |
| `total_score` | decimal | Total skor rata-rata |
| `feedback` | text | Catatan/feedback untuk peserta |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `meeting()` | belongsTo | `Meeting` | Pertemuan yang dinilai |
| `peserta()` | belongsTo | `User` | Peserta yang dinilai |
| `mentor()` | belongsTo | `User` | Mentor yang menilai |

---

## 4.8 Model: `Assignment`
> File: `app/Models/Assignment.php`  
> Tabel: `assignments`

**Deskripsi:** Tugas/penugasan yang diberikan dalam pertemuan kursus.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `meeting_id` | int FK | Pertemuan yang memberi tugas |
| `judul` | string | Judul tugas |
| `deskripsi` | text | Deskripsi dan instruksi tugas |
| `file_attachment` | string | File lampiran soal (opsional) |
| `deadline` | datetime | Batas waktu pengumpulan |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `meeting()` | belongsTo | `Meeting` | Pertemuan pemberi tugas |
| `submissions()` | hasMany | `AssignmentSubmission` | Pengumpulan dari peserta |
| `submissionBy($userId)` | hasOne | `AssignmentSubmission` | Pengumpulan dari user tertentu |

---

## 4.9 Model: `AssignmentSubmission`
> File: `app/Models/AssignmentSubmission.php`  
> Tabel: `assignment_submissions`

**Deskripsi:** Data pengumpulan tugas oleh peserta.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `assignment_id` | int FK | Tugas yang dikumpulkan |
| `user_id` | int FK | Peserta yang mengumpulkan |
| `file_submission` | string | Path file tugas yang dikumpulkan |
| `catatan` | text | Catatan dari peserta |
| `nilai` | int | Nilai dari mentor (0-100) |
| `feedback` | text | Feedback dari mentor |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `assignment()` | belongsTo | `Assignment` | Tugas yang terkait |
| `user()` | belongsTo | `User` | Peserta yang mengumpulkan |

---

## 4.10 Model: `Project`
> File: `app/Models/Project.php`  
> Tabel: `projects`

**Deskripsi:** Project coding peserta yang berisi kode HTML, CSS, dan JavaScript.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `user_id` | int FK | Peserta pemilik project |
| `course_id` | int FK | Kursus terkait |
| `title` | string | Judul project |
| `html_code` | longtext | Kode HTML |
| `css_code` | longtext | Kode CSS |
| `js_code` | longtext | Kode JavaScript |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `user()` | belongsTo | `User` | Peserta pemilik |
| `course()` | belongsTo | `Course` | Kursus terkait |

---

## 4.11 Model: `MentorNote`
> File: `app/Models/MentorNote.php`  
> Tabel: `mentor_notes`

**Deskripsi:** Catatan jurnal pertemuan yang ditulis oleh mentor setelah sesi pembelajaran.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `meeting_id` | int FK | Pertemuan yang dicatat |
| `materi` | text | Materi yang disampaikan |
| `project` | text | Deskripsi project yang dikerjakan |
| `sikap_siswa` | text | Catatan sikap/perilaku siswa |
| `hambatan` | text | Hambatan yang dihadapi |
| `solusi` | text | Solusi yang diterapkan |
| `masukan` | text | Masukan untuk perbaikan |
| `lain_lain` | text | Catatan tambahan lainnya |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `meeting()` | belongsTo | `Meeting` | Pertemuan yang dicatat |

---

## 4.12 Model: `Activity`
> File: `app/Models/Activity.php`  
> Tabel: `activities`

**Deskripsi:** Kegiatan non-kursus seperti seminar, workshop, atau acara khusus yang pesertanya bisa diabsen dan diberikan sertifikat.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `nama_kegiatan` | string | Nama kegiatan |
| `deskripsi` | text | Deskripsi kegiatan |
| `jenjang_id` | int FK | Jenjang target kegiatan |
| `status` | string | Status kegiatan |
| `waktu_mulai` | datetime | Waktu mulai |
| `waktu_akhir` | datetime | Waktu selesai |
| `jumlah_peserta` | int | Kapasitas peserta |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `jenjang()` | belongsTo | `Jenjang` | Jenjang target |
| `users()` | belongsToMany | `User` | Peserta kegiatan (via activity_users) |
| `attendances()` | hasMany | `Attendance` | Data absensi kegiatan |

---

## 4.13 Model: `ActivityUser`
> File: `app/Models/ActivityUser.php`  
> Tabel: `activity_users`

**Deskripsi:** Tabel pivot yang menghubungkan Activity dengan User (peserta kegiatan).

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `activity_id` | int FK | Kegiatan terkait |
| `user_id` | int FK | Peserta terdaftar |
| `tanggal_mulai` | date | Tanggal mulai kegiatan |
| `tanggal_daftar` | date | Tanggal mendaftar |
| `tanggal_selesai` | date | Tanggal selesai |
| `status` | string | Status pendaftaran |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `activity()` | belongsTo | `Activity` | Kegiatan terkait |
| `user()` | belongsTo | `User` | Peserta |

---

## 4.14 Model: `Certificate`
> File: `app/Models/Certificate.php`  
> Tabel: `certificates`

**Deskripsi:** Sertifikat yang diterbitkan untuk peserta setelah menyelesaikan kursus atau kegiatan.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `user_id` | int FK | Penerima sertifikat |
| `course_id` | int FK | Kursus yang diselesaikan (opsional) |
| `activities_id` | int FK | Kegiatan yang diselesaikan (opsional) |
| `kode_sertifikat` | string | Kode unik sertifikat |
| `file_sertifikat` | string | Path file PDF sertifikat |
| `tanggal_terbit` | date | Tanggal penerbitan |
| `status` | string | Status sertifikat |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `user()` | belongsTo | `User` | Penerima |
| `course()` | belongsTo | `Course` | Kursus terkait |
| `activity()` | belongsTo | `Activity` | Kegiatan terkait |

---

## 4.15 Model: `Sekolah`
> File: `app/Models/Sekolah.php`  
> Tabel: `sekolahs`

**Deskripsi:** Data sekolah mitra yang mengirim peserta ke program kursus.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `nama_sekolah` | string | Nama sekolah |
| `alamat` | text | Alamat sekolah |
| `jenjang_id` | int FK | Jenjang pendidikan sekolah |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `jenjang()` | belongsTo | `Jenjang` | Jenjang sekolah |
| `pic()` | hasMany | `User` (role_id=6, sekolah_id) | Akun PIC/penanggung jawab |
| `peserta()` | hasMany | `User` (role_id=3, sekolah_id) | Daftar peserta dari sekolah |
| `documents()` | hasMany | `SchoolDocument` | Dokumen yang diupload sekolah |

---

## 4.16 Model: `Jenjang`
> File: `app/Models/Jenjang.php`  
> Tabel: `jenjangs`

**Deskripsi:** Master data jenjang pendidikan (SD, SMP, SMA, Mahasiswa, Umum, dll).

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `nama_jenjang` | string | Nama jenjang (SD, SMP, dll) |
| `description` | text | Deskripsi jenjang |

---

## 4.17 Model: `Kelas`
> File: `app/Models/Kelas.php`  
> Tabel: `kelas`

**Deskripsi:** Master data kelas (sub-level dari jenjang, contoh: Kelas 1, Kelas 2, dll).

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `nama` | string | Nama kelas |
| `id_jenjang` | int FK | Jenjang induk |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `jenjang()` | belongsTo | `Jenjang` | Jenjang induk |

### Method Khusus
| Method | Deskripsi |
|--------|-----------|
| `getNamaKelasAttribute()` | Accessor: format nama kelas dengan jenjang |

---

## 4.18 Model: `Kategori`
> File: `app/Models/Kategori.php`  
> Tabel: `kategoris`

**Deskripsi:** Master data kategori kursus (Web Development, Coding, Robotika, dll).

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `nama_kategori` | string | Nama kategori |
| `description` | text | Deskripsi kategori |

---

## 4.19 Model: `Program`
> File: `app/Models/Program.php`  
> Tabel: `programs`

**Deskripsi:** Master data program belajar (contoh: Program Coding Anak, Program Web Basic, dll).

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `nama_program` | string | Nama program |
| `deskripsi` | text | Deskripsi program |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `courses()` | hasMany | `Course` | Kursus yang termasuk program ini |

---

## 4.20 Model: `Semester`
> File: `app/Models/Semester.php`  
> Tabel: `semesters`

**Deskripsi:** Data semester/periode aktif pembelajaran.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `name` | string | Nama semester (Ganjil/Genap 2024) |
| `year` | int | Tahun akademik |
| `is_active` | bool | Status aktif semester |

---

## 4.21 Model: `Role`
> File: `app/Models/Role.php`  
> Tabel: `roles`

**Deskripsi:** Master data role/peran pengguna dalam sistem.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `name` | string | Nama role (Admin, Mentor, Peserta, dll) |
| `description` | text | Deskripsi role |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `users()` | hasMany | `User` | Semua pengguna dengan role ini |

---

## 4.22 Model: `Biodata`
> File: `app/Models/Biodata.php`
> Tabel: `biodatas`

**Deskripsi:** Data biodata lengkap pengguna (terutama karyawan) yang terpisah dari tabel users.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `id_user` | int FK | User pemilik biodata |
| `nip` | string | Nomor Induk Pegawai |
| `nama_lengkap` | string | Nama lengkap |
| `jabatan` | string | Jabatan |
| `divisi` | string | Divisi |
| `nik` | string | Nomor KTP |
| `tempat_lahir` | string | Kota lahir |
| `tanggal_lahir` | date | Tanggal lahir |
| `foto` | string | Path foto profil |
| `data_ktp` | string | Data KTP (encoded) |
| `data_ttd` | string | Data tanda tangan digital |
| `no_hp` | string | Nomor HP |
| `alamat` | text | Alamat lengkap |
| `tanggal_bergabung` | date | Tanggal bergabung |
| `status` | string | Status karyawan |
| `foto_ktp` | string | Path foto KTP |
| `ijazah` | string | Path file ijazah |
| `nama_bank` | string | Nama bank untuk transfer |
| `nama_pemilik_bank` | string | Nama pemilik rekening |
| `no_rekening` | string | Nomor rekening |
| `sertifikat` | string | Path sertifikat kompetensi |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `user()` | belongsTo | `User` | User pemilik biodata |

---

## 4.23 Model: `Faq`
> File: `app/Models/Faq.php`  
> Tabel: `faqs`

**Deskripsi:** Data pertanyaan dan jawaban yang ditampilkan di halaman FAQ.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `question` | text | Pertanyaan |
| `answer` | longtext | Jawaban |
| `category` | string | Kategori FAQ |
| `is_active` | bool | Status tampil/sembunyikan |
| `created_by` | int FK | User yang membuat |
| `updated_by` | int FK | User yang update terakhir |
| `deleted_by` | int FK | User yang menghapus |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `createdBy()` | belongsTo | `User` | Pembuat FAQ |
| `updated_by()` | belongsTo | `User` | Pengupdate terakhir |
| `deleted_by()` | belongsTo | `User` | Yang menghapus |

---

## 4.24 Model: `FaqFeedback`
> File: `app/Models/FaqFeedback.php`  
> Tabel: `faq_feedbacks`

**Deskripsi:** Feedback pengguna atau tamu terhadap FAQ (helpful / not helpful).

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `faq_id` | int FK | FAQ yang diberi feedback |
| `user_id` | int FK | User pemberi feedback (null jika tamu) |
| `guest_email` | string | Email tamu (jika tidak login) |
| `feedback` | string | Jenis feedback (helpful/not_helpful) |

---

## 4.25 Model: `HelpdeskTicket`
> File: `app/Models/HelpdeskTicket.php`  
> Tabel: `helpdesk_tickets`

**Deskripsi:** Tiket permintaan bantuan/support dari peserta atau tamu.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `user_id` | int FK | User yang membuat tiket (null jika tamu) |
| `guest_name` | string | Nama tamu (jika tidak login) |
| `guest_email` | string | Email tamu |
| `guest_phone` | string | Nomor HP tamu |
| `subject` | string | Subjek/topik tiket |
| `status` | string | Open / Closed |
| `closed_at` | datetime | Waktu tiket ditutup |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `messages()` | hasMany | `HelpdeskMessage` | Pesan-pesan dalam tiket |
| `user()` | belongsTo | `User` | User pembuat tiket |

---

## 4.26 Model: `HelpdeskMessage`
> File: `app/Models/HelpdeskMessage.php`  
> Tabel: `helpdesk_messages`

**Deskripsi:** Pesan balasan dalam tiket helpdesk (bisa dari user, admin, atau tamu).

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `ticket_id` | int FK | Tiket induk |
| `user_id` | int FK | User pengirim (null jika tamu) |
| `guest_name` | string | Nama tamu pengirim |
| `sender_type` | string | Tipe pengirim (user/admin/guest) |
| `message` | text | Isi pesan |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `ticket()` | belongsTo | `HelpdeskTicket` | Tiket induk |
| `user()` | belongsTo | `User` | User pengirim |

### Method Khusus
| Method | Deskripsi |
|--------|-----------|
| `getSenderNameAttribute()` | Accessor: nama pengirim (nama user atau nama tamu) |

---

## 4.27 Model: `SchoolDocument`
> File: `app/Models/SchoolDocument.php`  
> Tabel: `school_documents`

**Deskripsi:** Dokumen yang diupload oleh akun sekolah (contoh: surat izin, daftar peserta, dll).

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `sekolah_id` | int FK | Sekolah pemilik dokumen |
| `document_type` | string | Jenis dokumen |
| `file_path` | string | Path file di storage |
| `file_name` | string | Nama asli file |
| `mime_type` | string | Tipe MIME file |
| `file_size` | int | Ukuran file (bytes) |
| `uploaded_by_user_id` | int FK | User yang mengupload |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `sekolah()` | belongsTo | `Sekolah` | Sekolah pemilik |
| `uploadedBy()` | belongsTo | `User` | User yang mengupload |

---

## 4.28 Model: `Payment`
> File: `app/Models/Payment.php`  
> Tabel: `payments`

**Deskripsi:** Data transaksi pembayaran kursus (digunakan untuk pengecekan invoice).

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `user_id` | int FK | Pengguna yang membayar |
| `course_id` | int FK | Kursus yang dibayar |
| `amount` | decimal | Jumlah pembayaran |
| `status` | string | Status pembayaran |
| `payment_method` | string | Metode pembayaran |
| `transaction_id` | string | ID transaksi |
| `payment_date` | datetime | Tanggal/waktu bayar |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `user()` | belongsTo | `User` | Pembayar |
| `course()` | belongsTo | `Course` | Kursus yang dibayar |

---

## 4.29 Model: `ChatLog`
> File: `app/Models/ChatLog.php`  
> Tabel: `chat_logs`

**Deskripsi:** Log percakapan chatbot atau tanya jawab AI di halaman publik.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `user_id` | int FK | User yang bertanya (null jika tamu) |
| `guest_name` | string | Nama tamu |
| `guest_email` | string | Email tamu |
| `question` | text | Pertanyaan yang diajukan |
| `matched_answer` | text | Jawaban yang cocok dari sistem |
| `is_satisfied` | bool | Apakah pengguna puas dengan jawaban |

---

## 4.30 Model: `Log`
> File: `app/Models/Log.php`  
> Tabel: `logs`

**Deskripsi:** Audit log untuk mencatat perubahan data penting dalam sistem.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `user_id` | int FK | User yang melakukan aksi |
| `action` | string | Jenis aksi (create/update/delete) |
| `data_before` | json | Data sebelum perubahan |
| `data_after` | json | Data setelah perubahan |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `user()` | belongsTo | `User` | User yang melakukan aksi |

---

## 4.31 Model: `Eraport`
> File: `app/Models/Eraport.php`  
> Tabel: `eraports`

**Deskripsi:** Raport digital yang sudah digenerate dan dipublikasikan untuk seorang peserta dalam satu batch.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `batch_id` | int FK | Batch raport induk |
| `user_id` | int FK | Peserta penerima raport |
| `sekolah_id` | int FK | Sekolah peserta |
| `report_number` | string | Nomor raport |
| `verify_token` | string | Token unik untuk verifikasi via QR |
| `version` | int | Versi raport (jika ada revisi) |
| `status` | string | Draft / Published |
| `snapshot_json` | json | Snapshot data raport saat publish |
| `pdf_path` | string | Path file PDF raport |
| `published_at` | datetime | Waktu publikasi |
| `published_by` | int FK | Admin yang mempublikasikan |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `batch()` | belongsTo | `EraportBatch` | Batch induk |
| `student()` | belongsTo | `User` | Peserta penerima |
| `publishedBy()` | belongsTo | `User` | Admin publisher |
| `revisions()` | hasMany | `EraportRevision` | Riwayat revisi raport |

---

## 4.32 Model: `EraportBatch`
> File: `app/Models/EraportBatch.php`  
> Tabel: `eraport_batches`

**Deskripsi:** Batch penerbitan raport — satu batch untuk satu kursus dalam satu semester.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `course_id` | int FK | Kursus yang diraport |
| `template_id` | int FK | Template raport yang digunakan |
| `semester_id` | int FK | Semester terkait |
| `semester_label` | string | Label tampil semester |
| `status` | string | Draft / Submitted / Published / Reopened |
| `created_by` | int FK | Admin pembuat batch |
| `published_by` | int FK | Admin yang publish |
| `published_at` | datetime | Waktu publish |
| `reopen_reason` | text | Alasan reopen batch |
| `reopened_by` | int FK | Admin yang reopen |
| `reopened_at` | datetime | Waktu reopen |
| `notes_admin` | text | Catatan admin |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `course()` | belongsTo | `Course` | Kursus terkait |
| `template()` | belongsTo | `EraportTemplate` | Template yang dipakai |
| `entries()` | hasMany | `EraportEntry` | Entri nilai per peserta |
| `raports()` | hasMany | `Eraport` | Raport yang digenerate |
| `createdBy()` | belongsTo | `User` | Pembuat batch |
| `publishedBy()` | belongsTo | `User` | Publisher |
| `reopenedBy()` | belongsTo | `User` | Yang reopen |

### Method Khusus
| Method | Deskripsi |
|--------|-----------|
| `scopePublished($query)` | Query scope: filter batch yang sudah dipublikasikan |

---

## 4.33 Model: `EraportEntry`
> File: `app/Models/EraportEntry.php`  
> Tabel: `eraport_entries`

**Deskripsi:** Entri nilai raport per peserta dalam sebuah batch — diisi oleh mentor.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `batch_id` | int FK | Batch raport induk |
| `user_id` | int FK | Peserta yang dinilai |
| `mentor_id` | int FK | Mentor yang mengisi |
| `platform` | string | Platform yang digunakan (Scratch, Python, dll) |
| `category` | string | Kategori nilai |
| `avg_project_score` | decimal | Rata-rata nilai project |
| `logic_score` | int | Nilai logika |
| `logic_predicate` | string | Predikat logika (A/B/C) |
| `creativity_score` | int | Nilai kreativitas |
| `creativity_predicate` | string | Predikat kreativitas |
| `mentor_note` | text | Catatan akhir dari mentor |
| `hadir_count` | int | Jumlah hadir |
| `sakit_count` | int | Jumlah sakit |
| `izin_count` | int | Jumlah izin |
| `alpha_count` | int | Jumlah tanpa keterangan |
| `locked_at` | datetime | Waktu dikunci (setelah diisi) |
| `locked_by` | int FK | Mentor yang mengunci |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `batch()` | belongsTo | `EraportBatch` | Batch induk |
| `student()` | belongsTo | `User` | Peserta yang dinilai |
| `mentor()` | belongsTo | `User` | Mentor pengisi |
| `lockedBy()` | belongsTo | `User` | Yang mengunci entri |

### Method Khusus
| Method | Deskripsi |
|--------|-----------|
| `isLocked()` | Cek apakah entri sudah dikunci |

---

## 4.34 Model: `EraportTemplate`
> File: `app/Models/EraportTemplate.php`  
> Tabel: `eraport_templates`

**Deskripsi:** Template desain raport digital yang digunakan untuk generate PDF raport.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `name` | string | Nama template |
| `code` | string | Kode unik template |
| `layout_type` | string | Tipe layout (A4/landscape/dll) |
| `view_path` | string | Path file Blade view template |
| `html` | longtext | Konten HTML template |
| `css` | longtext | CSS template |
| `background_path` | string | Path gambar background |
| `field_map` | json | Mapping field data ke variabel template |
| `jenjang_id` | int FK | Jenjang yang menggunakan template ini |
| `is_active` | bool | Status aktif template |
| `config` | json | Konfigurasi tambahan |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `batches()` | hasMany | `EraportBatch` | Batch yang menggunakan template ini |
| `jenjang()` | belongsTo | `Jenjang` | Jenjang target template |

---

## 4.35 Model: `EraportRevision`
> File: `app/Models/EraportRevision.php`  
> Tabel: `eraport_revisions`

**Deskripsi:** Riwayat revisi raport ketika batch di-reopen dan diubah.

### Fillable Fields
| Field | Tipe | Keterangan |
|-------|------|------------|
| `eraport_id` | int FK | Raport yang direvisi |
| `version` | int | Nomor versi revisi |
| `changed_by` | int FK | User yang melakukan revisi |
| `reason` | text | Alasan revisi |
| `diff_json` | json | Perbedaan data antara versi |
| `created_at` | datetime | Waktu revisi |

### Relasi
| Method | Tipe | Target | Keterangan |
|--------|------|--------|------------|
| `eraport()` | belongsTo | `Eraport` | Raport yang direvisi |
| `changedBy()` | belongsTo | `User` | Pelaku revisi |

---

## 4.36 Diagram Relasi Antar Model (Entity Relationship Summary)

```
User ──────────────── belongsTo ────────────────► Role
User ──────────────── belongsTo ────────────────► Jenjang
User ──────────────── belongsTo ────────────────► Kelas
User ──────────────── belongsTo ────────────────► Sekolah
User ──────────────── hasOne ───────────────────► Biodata
User ──────────────── hasMany ──────────────────► Attendance
User ──────────────── hasMany ──────────────────► Score (as peserta)
User ──────────────── hasMany ──────────────────► Score (as mentor)
User ──────────────── hasMany ──────────────────► Course (as mentor)
User ──────────────── hasMany ──────────────────► Enrollment
User ──────────────── hasMany ──────────────────► AssignmentSubmission
User ──────────────── hasMany ──────────────────► Project
User ──────────────── hasMany ──────────────────► Certificate

Course ─────────────── belongsTo ───────────────► User (mentor, mentor2, mentor3)
Course ─────────────── belongsTo ───────────────► Sekolah
Course ─────────────── belongsTo ───────────────► Jenjang
Course ─────────────── belongsTo ───────────────► Kategori
Course ─────────────── belongsTo ───────────────► Kelas
Course ─────────────── belongsTo ───────────────► Program
Course ─────────────── hasMany ─────────────────► Meeting
Course ─────────────── hasMany ─────────────────► Enrollment
Course ─────────────── hasMany ─────────────────► Lesson
Course ─────────────── hasMany ─────────────────► Score
Course ─────────────── hasMany ─────────────────► Project
Course ─────────────── hasMany ─────────────────► Certificate
Course ─────────────── hasMany ─────────────────► Attendance
Course ─────────────── hasMany ─────────────────► EraportBatch

Meeting ────────────── belongsTo ───────────────► Course
Meeting ────────────── hasOne ──────────────────► Lesson
Meeting ────────────── hasMany ─────────────────► Assignment
Meeting ────────────── hasMany ─────────────────► Attendance
Meeting ────────────── hasOne ──────────────────► MentorNote
Meeting ────────────── hasMany ─────────────────► Score

Enrollment ─────────── belongsTo ───────────────► User
Enrollment ─────────── belongsTo ───────────────► Course
Enrollment ─────────── belongsTo ───────────────► Sekolah
Enrollment ─────────── belongsTo ───────────────► Jenjang
Enrollment ─────────── belongsTo ───────────────► Kelas

Assignment ─────────── belongsTo ───────────────► Meeting
Assignment ─────────── hasMany ─────────────────► AssignmentSubmission

EraportBatch ────────── belongsTo ──────────────► Course
EraportBatch ────────── belongsTo ──────────────► EraportTemplate
EraportBatch ────────── hasMany ────────────────► EraportEntry
EraportBatch ────────── hasMany ────────────────► Eraport

Eraport ─────────────── belongsTo ──────────────► EraportBatch
Eraport ─────────────── belongsTo ──────────────► User (student)
Eraport ─────────────── hasMany ────────────────► EraportRevision

Sekolah ─────────────── hasMany ────────────────► User (peserta, PIC)
Sekolah ─────────────── hasMany ────────────────► SchoolDocument
Sekolah ─────────────── belongsTo ──────────────► Jenjang

Activity ────────────── hasMany ────────────────► Attendance
Activity ────────────── belongsToMany ──────────► User (via ActivityUser)
```

---

---

# 5. DOKUMENTASI MODEL PER CONTROLLER

> Dokumentasi mendalam: untuk setiap **controller** dan setiap **function** di dalamnya, dirinci **model Eloquent apa saja yang digunakan** beserta operasi yang dilakukan (query, create, update, delete, relasi eager load, dll).

---

## 5.1 `UserController` → Model yang Digunakan

**File:** `app/Http/Controllers/UserController.php`

### `index()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` | `query()`, `withTrashed()`, `paginate(10)` | Ambil semua user termasuk soft-deleted, dengan filter nama/email/role |
| `Role` | `all()` | Ambil semua role untuk dropdown filter |

### `create()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Role` | `all()` | Populate dropdown pilihan role |
| `Jenjang` | `all()` | Populate dropdown pilihan jenjang |

### `store()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` | `create()` | Buat pengguna baru ke tabel `users` |

### `show()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` | `findOrFail($id)` | Ambil 1 data pengguna berdasarkan ID |

### `edit()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` | `findOrFail($id)` | Ambil data pengguna yang akan diedit |
| `Role` | `all()` | Populate dropdown role |
| `Jenjang` | `all()` | Populate dropdown jenjang |
| `Kelas` | `all()` | Populate dropdown kelas |

### `update()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` | `withTrashed()->findOrFail()`, `update()` | Update data pengguna (termasuk yang soft-deleted) |

### `destroy()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` | `findOrFail()`, `delete()` | Soft delete pengguna |

### `restore()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` | `withTrashed()->findOrFail()`, `restore()` | Pulihkan pengguna yang soft-deleted |

### `showImportForm()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Role` | `all()` | Populate dropdown role |
| `Jenjang` | `whereNull('deleted_at')`, `get()` | Daftar jenjang aktif |
| `Kelas` | `whereNull('deleted_at')`, `get()` | Daftar kelas aktif |

### `import()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` | `whereIn('email')`, `insert()` (bulk) | Cek duplikat email, bulk insert pengguna baru |
| `Jenjang` | `whereNull('deleted_at')->pluck('id')` | Validasi jenjang_id dari CSV |
| `Kelas` | `whereNull('deleted_at')->get()` | Validasi kelas_id dari CSV |
| `DB::table('biodata')` | `whereIn('id_user')`, `insert()` | Buat biodata kosong untuk user baru |

### `verifyByAdmin()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` | `withTrashed()->findOrFail()` | Cari pengguna |
| `DB::table('users')` | `update()` | Update field verifikasi langsung via Query Builder |

---

## 5.2 `CourseController` → Model yang Digunakan

**File:** `app/Http/Controllers/CourseController.php`

### `index()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `with(['mentor','mentor2','mentor3','kategori','jenjang'])`, `paginate(10)` | Daftar kursus aktif dengan filter & eager load |

### `create()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Jenjang` | `all()` | Dropdown jenjang |
| `Kategori` | `all()` | Dropdown kategori |
| `User` | `where('role_id', 2)->get()` | Daftar mentor untuk dipilih |
| `Kelas` | `all()` | Dropdown kelas |
| `Sekolah` | `all()` | Dropdown sekolah |
| `Program` | `all()` | Dropdown program |

### `store()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `generateKodeKelas()`, `create()` | Generate kode unik & simpan kursus baru |

### `edit()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `findOrFail($id)` | Ambil data kursus untuk diedit |
| `Jenjang` | `all()` | Dropdown |
| `Kategori` | `all()` | Dropdown |
| `User` | `where('role_id', 2)->get()` | Dropdown mentor |
| `Kelas` | `all()` | Dropdown |
| `Sekolah` | `all()` | Dropdown |
| `Program` | `all()` | Dropdown |

### `update()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `update($request->only([...]))` | Update data kursus |

### `show()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `with(['mentor','mentor2','mentor3','kategori','jenjang','program','meetings','lessons','projects'])->findOrFail()` | Detail kursus penuh |
| `Enrollment` | `with(['user','jenjang','sekolah','kelas'])->paginate()` | Daftar peserta terdaftar |

### `destroy()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `delete()` | Soft delete kursus |

### `searchPeserta()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `enrollments()->pluck('user_id')` | Ambil ID peserta yang sudah terdaftar |
| `User` | `where('role_id', 4)->whereNotIn('id',...)->where(...)` | Cari peserta yang belum terdaftar |

### `addParticipant()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Enrollment` | `where('course_id')->where('user_id')->first()`, `create()` | Cek duplikat & tambah peserta ke kursus |

### `removeParticipant()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Enrollment` | `where('course_id')->where('user_id')->delete()` | Hapus peserta dari kursus |

### `indexpeserta()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` → `enrolledCourses()` | `with(['kategori','jenjang','mentor'])->where(...)->paginate()` | Kursus aktif yang diikuti peserta via relasi |
| `Course` | Filter berdasarkan `status`, `waktu_mulai`, `waktu_akhir` | Di-query melalui relasi |

### `showPeserta()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `with(['kategori','jenjang','mentor','lessons'])->whereHas('enrollments',...)->findOrFail()` | Detail kursus dengan validasi enrollment aktif |

### `showLesson()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `with('meetings.lesson')->whereHas('enrollments',...)->findOrFail()` | Validasi akses kursus |
| `Lesson` | `with('meeting')->where('course_id',...)->where('id',...)->firstOrFail()` | Ambil materi spesifik |

### `indexMentor()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `with(['mentor','mentor2','mentor3','kategori'])->where(mentor_id OR mentor_id_2 OR mentor_id_3)->paginate()` | Kursus yang diajar mentor |

### `showMentor()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `with(['kategori','jenjang','lessons','enrollments.user','mentor','mentor2','mentor3'])->findOrFail()` | Detail kursus dengan validasi akses mentor |

### `showLessonMentor()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `findOrFail()` | Validasi akses mentor |
| `Lesson` | `lessons()->where('id',...)->firstOrFail()` | Ambil materi via relasi |

### `joinWithCodePeserta()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `where('kode_unik',...)->first()` | Cari kursus berdasarkan kode unik |
| `User` → `courses()` | `where('course_id',...)->exists()`, `attach()` | Cek sudah terdaftar & daftarkan via relasi |

### `searchMentor()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` | `where('role_id', 2)->where(name/email LIKE)->select('id','name')` | AJAX cari mentor |

### `overview()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `with(['mentor','mentor2','mentor3','meetings','lessons'])->findOrFail()` | Data overview kursus |

### `project()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `with(['projects.user'])->findOrFail()` | Daftar project dalam kursus beserta user-nya |

### `showAllPeserta()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `with('participants')->findOrFail()` | Kursus dengan daftar peserta |

### `showAssignment()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `with(['meetings.assignments'])->findOrFail()` | Kursus dengan semua pertemuan & tugasnya |

### `listMeetingsForScoring()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `with(['kategori','jenjang','lessons','enrollments.user','meetings'])->findOrFail()` | Data lengkap untuk input nilai |

### `uploadSilabus()` / `uploadRpp()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `findOrFail()`, `save()` | Update link silabus/RPP |

---

## 5.3 `AttendanceController` → Model yang Digunakan

**File:** `app/Http/Controllers/AttendanceController.php`

### `adminIndex()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Attendance` | `with(['user.kelas','user.sekolah','user.jenjang','course','activity','recordedByMentor'])->paginate(10)` | Daftar absensi dengan eager load kompleks |
| `Kelas` | `all()` | Dropdown filter |
| `Sekolah` | `all()` | Dropdown filter |
| `Jenjang` | `all()` | Dropdown filter |
| `Course` | `all()` | Dropdown filter |

### `exportAttendances()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `find($selectedCourseId)` | Ambil nama kursus untuk nama file |
| `Sekolah` | `find($selectedSchoolId)` | Ambil nama sekolah untuk nama file |
| `AttendancesExport` (Export class) | via Excel | Menggunakan query ke `Attendance`, `Course`, `Sekolah` |

### `show()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Attendance` | Route Model Binding | Tampilkan 1 data absensi |

### `create()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | Route Model Binding | Data kursus untuk form |

### `store()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Attendance` | `where('user_id',...)->whereDate(...)->exists()`, `create()` | Cek sudah absen hari ini, lalu buat baru |

### `rekap()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Attendance` | `with('course')->where('user_id',...)->orderByDesc('tanggal')->paginate(20)` | Riwayat absensi personal |

### `activities()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` → `activities()` | `wherePivot('status','Aktif')->where(waktu...)` | Kegiatan aktif yang diikuti user |
| `Attendance` | `where('user_id',...)->whereNotNull('activity_id')->with('activity')` | Riwayat absensi kegiatan |

### `createActivity()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Activity` | Route Model Binding | Data kegiatan untuk form |

### `storeActivity()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Attendance` | `create()` | Simpan absensi kegiatan |
| `Activity` | Route Model Binding | Validasi kegiatan |

### `index()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` → `enrolledCourses` | Relasi | Ambil kursus yang diikuti |
| `Attendance` | `where('user_id',...)->whereDate(...)->pluck('course_id')` | Cek sudah absen hari ini |
| `Attendance` | `with('course')->orderByDesc('tanggal')` | Riwayat absensi |

### `input()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | Route Model Binding | Data kursus |
| `Enrollment` → `participants` | Relasi `Course->participants` | Daftar peserta kursus |

### `storeInput()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Attendance` | `create()` (foreach peserta) | Bulk simpan absensi semua peserta |

### `indexMentor()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` → `mentorCourses()` | `whereDate(...)->withCount(['meetings','enrollments'])` | Kursus aktif yang diajar mentor |

### `selectMeeting()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | Route Model Binding | Data kursus |
| `Meeting` | `course->meetings()->orderBy()->withCount('attendances')` | Daftar pertemuan dengan hitungan absensi |

### `createMentor()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | Route Model Binding | Data kursus |
| `Meeting` | Route Model Binding | Data pertemuan |
| `Enrollment` | `course->enrollments()->with(['user','attendances'])` | Daftar peserta beserta status absensi mereka |

### `storeMentor()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Enrollment` | `findOrFail($enrollmentId)` | Validasi enrollment setiap peserta |
| `Attendance` | `updateOrCreate(['meeting_id','enrollment_id'],[...])` | Upsert absensi per peserta per pertemuan |

### `history()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Attendance` | `where('course_id',...)->where('mentor_id',...)->with(['meeting','user'])->paginate()` | Riwayat absensi mentor |

---

## 5.4 `ScoreController` → Model yang Digunakan

**File:** `app/Http/Controllers/ScoreController.php`

### `input()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | Route Model Binding | Data kursus |
| `Meeting` | Route Model Binding | Data pertemuan |
| `Enrollment` | `course->enrollments()->with('user')` | Daftar peserta untuk dinilai |
| `Score` | `where('meeting_id',...)->get()->keyBy('peserta_id')` | Nilai yang sudah ada (jika pernah diisi) |

### `store()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Score` | `updateOrCreate(['peserta_id','meeting_id'],[...])` | Upsert nilai setiap peserta |

---

## 5.5 `ScoreReportController` → Model yang Digunakan

**File:** `app/Http/Controllers/ScoreReportController.php`

### `index()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | Route Model Binding | Data kursus |
| `Meeting` | `course->meetings()->orderBy('pertemuan')` | Daftar pertemuan urut |
| `Enrollment` | `course->enrollments()->with('user')` | Daftar peserta |
| `Score` | `whereIn('meeting_id',...)->groupBy(peserta_id-meeting_id)` | Semua nilai dikelompokkan |

### `exportExcel()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | Route Model Binding | Data untuk nama file |
| `ScoreRecapExport` | via Excel | Query: `Course`, `Meeting`, `Score`, `Enrollment` |

### `exportPdf()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | Route Model Binding | Data kursus |
| `Meeting` | `course->meetings()->orderBy()` | Pertemuan |
| `Enrollment` | `course->enrollments()->with('user')` | Peserta |
| `Score` | `whereIn('meeting_id',...)->groupBy()` | Nilai semua peserta |

---

## 5.6 `MentorScoreReportController` → Model yang Digunakan

**File:** `app/Http/Controllers/MentorScoreReportController.php`

### `index()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` → `taughtCourses()` | `whereDate('waktu_mulai',...)->whereDate('waktu_akhir',...)` | Kursus aktif yang diajar mentor |

### `showReport()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `findOrFail($course_id)` | Validasi akses mentor |
| `Meeting` | `course->meetings()->orderBy('pertemuan')` | Semua pertemuan |
| `Enrollment` | `course->enrollments()->with('user')` | Daftar peserta |
| `Score` | Query nilai per meeting | Semua nilai dalam kursus |

### `showStudentScore()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` | Ambil data siswa | Data personal siswa |
| `Score` | Query nilai siswa | Semua nilai siswa tersebut |
| `Course` | Relasi via enrollment | Kursus yang diikuti |

### `exportExcel()` / `exportPdf()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `findOrFail()` | Data kursus |
| `Score` | Query via `ScoreRecapExport` | Semua nilai |
| `Enrollment` | Via relasi | Daftar peserta |

---

## 5.7 `MeetingController` → Model yang Digunakan

**File:** `app/Http/Controllers/MeetingController.php`

### `create()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | Route Model Binding | Data kursus induk |

### `store()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Meeting` | `create()` | Simpan pertemuan baru |
| `Course` | Route Model Binding | Validasi kursus |

### `edit()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | Route Model Binding | Data kursus |
| `Meeting` | Route Model Binding | Data pertemuan yang diedit |

### `update()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Meeting` | `update()` | Update data pertemuan |

### `destroy()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Meeting` | `delete()` | Hapus pertemuan |

### `show()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | Route Model Binding | Data kursus |
| `Meeting` | Route Model Binding dengan relasi `lesson`, `assignments` | Detail pertemuan dengan materi & tugas |

---

## 5.8 `LessonController` → Model yang Digunakan

**File:** `app/Http/Controllers/LessonController.php`

### `create()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | Route Model Binding | Data kursus induk |
| `Meeting` | `course->meetings()->get()` | Dropdown pilihan pertemuan |

### `store()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Lesson` | `create()` | Simpan materi baru |
| `Course` | Route Model Binding | Validasi kursus |

### `edit()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | Route Model Binding | Data kursus |
| `Lesson` | Route Model Binding | Data materi yang diedit |
| `Meeting` | `course->meetings()` | Dropdown pertemuan |

### `update()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Lesson` | `update()` | Update data materi |

### `destroy()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Lesson` | `delete()` | Hapus materi |

### `show()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Lesson` | Route Model Binding dengan `with('course','meeting')` | Detail materi |

---

## 5.9 `AssignmentController` → Model yang Digunakan

**File:** `app/Http/Controllers/AssignmentController.php`

### `store()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Assignment` | `create()` | Buat tugas baru, dikaitkan ke meeting |

### `submissions()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Assignment` | `with('submissions.user')->findOrFail()` | Tugas beserta semua pengumpulan dan user-nya |
| `AssignmentSubmission` | via relasi `submissions.user` | Data pengumpulan dan profil pengumpul |

---

## 5.10 `SubmissionController` → Model yang Digunakan

**File:** `app/Http/Controllers/SubmissionController.php`

### `index()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` → `enrolledCourses()` | `pluck('courses.id')` | Ambil ID kursus yang diikuti |
| `Assignment` | `with(['meeting.course'])->whereHas('meeting.course', fn => whereIn courses.id)` | Tugas dari kursus yang diikuti peserta |
| `AssignmentSubmission` | `where('user_id',...)->keyBy('assignment_id')` | Pengumpulan peserta untuk masing-masing tugas |

### `store()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Assignment` | Route Model Binding, cek deadline | Validasi tugas |
| `AssignmentSubmission` | `where('assignment_id',...)->where('user_id',...)->first()`, `create()` | Cek sudah kumpul, lalu simpan |

### `update()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Assignment` | Route Model Binding, cek deadline | Validasi batas waktu |
| `AssignmentSubmission` | `where('assignment_id',...)->where('user_id',...)->firstOrFail()`, `save()` | Update pengumpulan tugas |

---

## 5.11 `ProjectController` → Model yang Digunakan

**File:** `app/Http/Controllers/ProjectController.php`

### `index()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Project` | `with('user','course')->latest()->paginate(10)` | Semua project (admin/karyawan/vendor) |
| `Project` | `where('user_id',...)->paginate()` | Project milik peserta sendiri |
| `Course` | `where('mentor_id',...)->get()` | Filter kursus untuk mentor |

### `create()` / `store()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `all()` | Dropdown pilihan kursus |
| `Project` | `create()` | Simpan project baru |

### `createCourse()` / `storeCourse()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `findOrFail($courseId)` | Validasi kursus |
| `Project` | `new Project()`, `save()` | Simpan project dalam konteks kursus |

### `edit()` / `update()` / `destroy()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Project` | `findOrFail()`, `update()` / `delete()` | CRUD project milik peserta |
| `Course` | `all()` | Dropdown kursus untuk form edit |

### `show*()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Project` | Route Model Binding | Tampilkan detail project sesuai role |

---

## 5.12 `MentorNoteController` → Model yang Digunakan

**File:** `app/Http/Controllers/MentorNoteController.php`

### `index()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` → `taughtCourses()` | `whereDate('waktu_mulai',...)->whereDate('waktu_akhir',...)` | Kursus aktif yang diajar mentor |
| `Course` | via relasi | Difilter dari taughtCourses |

### `meetings()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `with('meetings')->findOrFail()` | Kursus dengan semua pertemuan |
| `Meeting` | via relasi `course->meetings` | Daftar pertemuan |

### `create()` / `store()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Meeting` | `findOrFail($meetingId)` | Validasi pertemuan |
| `MentorNote` | `create()` | Simpan catatan jurnal |

### `show()` / `edit()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Meeting` | Route Model Binding | Data pertemuan |
| `MentorNote` | `$meeting->note` (via relasi `hasOne`) | Catatan pertemuan (null jika belum ada) |

### `update()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Meeting` | Route Model Binding | Data pertemuan |
| `MentorNote` | `$meeting->note->update()` | Update catatan via relasi |

---

## 5.13 `AdminMentorNoteController` → Model yang Digunakan

**File:** `app/Http/Controllers/AdminMentorNoteController.php`

### `index()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `with(['mentor','meetings.note'])->paginate()` | Daftar kursus beserta catatan mentornya |

### `meetings()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `with('meetings.note')->findOrFail()` | Kursus dengan pertemuan & catatannya |

### `show()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Meeting` | `with(['note','course'])->findOrFail()` | Detail pertemuan dengan catatan |
| `MentorNote` | via relasi `meeting->note` | Catatan mentor |

---

## 5.14 `SekolahMentorNoteController` → Model yang Digunakan

**File:** `app/Http/Controllers/SekolahMentorNoteController.php`

### `index()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | Filter berdasarkan `sekolah_id` dari user | Kursus milik sekolah |
| `Sekolah` | via `auth()->user()->sekolah_id` | Identitas sekolah |

### `meetings()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `with('meetings.note')->findOrFail()` | Pertemuan & catatan |

### `show()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Meeting` | `with(['note','course'])->findOrFail()` | Detail catatan |
| `MentorNote` | via relasi | Catatan mentor |

---

## 5.15 `CertificateController` → Model yang Digunakan

**File:** `app/Http/Controllers/CertificateController.php`

### `indexAdmin()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Certificate` | `query()->whereHas('user',...)->orderBy()->paginate()` | Semua sertifikat dengan filter |

### `indexPeserta()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Certificate` | `where('user_id', auth()->id())->paginate()` | Sertifikat milik peserta sendiri |
| `Course` | via `whereHas('course',...)` | Filter berdasarkan nama kursus |
| `Activity` | via `whereHas('activity',...)` | Filter berdasarkan nama kegiatan |

### `createCourses()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `findOrFail($courseId)` | Data kursus |
| `Enrollment` | `course->enrollments()->whereNull('tanggal_selesai')->whereDoesntHave('certificates')` | Peserta yang belum punya sertifikat |

### `create()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` | `where('role_id', 3)->get()` | Daftar peserta |
| `Course` | `all()` | Semua kursus |
| `Activity` | `all()` | Semua kegiatan |

### `store()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Certificate` | `create($request->all())` | Buat sertifikat baru |

### `showAdmin()` / `showPeserta()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Certificate` | `with('user','course','activity')->findOrFail()` | Detail sertifikat dengan relasi |

### `edit()` / `update()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Certificate` | `findOrFail()`, `update()` | Ambil & update sertifikat |
| `User` | `where('role_id', 3)->get()` | Dropdown peserta |
| `Course` | `all()` | Dropdown kursus |
| `Activity` | `all()` | Dropdown kegiatan |

---

## 5.16 `ActivityController` → Model yang Digunakan

**File:** `app/Http/Controllers/ActivityController.php`

### `index()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Activity` | `with('jenjang')->latest()->paginate(10)` | Semua kegiatan |

### `create()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Jenjang` | `all()` | Dropdown jenjang |

### `store()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Activity` | `create($request->all())` | Buat kegiatan baru |

### `show()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Activity` | Route Model Binding | Data kegiatan |
| `User` | `activity->users()->with('jenjang')->paginate()` | Peserta kegiatan |

### `edit()` / `update()` / `destroy()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Activity` | Route Model Binding, `update()`, `delete()` | Edit/hapus kegiatan |
| `Jenjang` | `all()` | Dropdown untuk form edit |

### `manageParticipants()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Activity` | Route Model Binding | Data kegiatan |
| `User` | `whereDoesntHave('activities',...)->get()` | User yang belum terdaftar |
| `User` (participants) | `activity->users` via relasi | Peserta yang sudah terdaftar |

### `addParticipantForm()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Activity` | Route Model Binding | Data kegiatan & jenjang_id-nya |
| `User` | `whereHas('jenjang',...)->whereNotIn('id',...)->paginate()` | User yang bisa ditambahkan |

### `addParticipant()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Activity` | Route Model Binding | Data kegiatan |
| `Activity` → `users()` | `count()`, `attach()` | Cek kapasitas & tambahkan peserta |

### `storeParticipants()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Activity` → `users()` | `syncWithoutDetaching()` | Tambah bulk peserta tanpa menghapus yang sudah ada |

### `removeParticipant()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Activity` → `users()` | `detach($user->id)` | Hapus peserta dari kegiatan |
| `User` | Route Model Binding | Identifikasi peserta |

---

## 5.17 `FaqController` → Model yang Digunakan

**File:** `app/Http/Controllers/FaqController.php`

### `redirectBasedOnRole()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` | `auth()->user()->role_id` | Tentukan redirect berdasarkan role |

### `showPublicFaqs()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Faq` | `where('is_active', 1)->get()` | FAQ aktif untuk ditampilkan publik |

### `index()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Faq` | `with('createdBy')->latest()->paginate()` | Semua FAQ untuk admin/MRC |

### `store()` / `update()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Faq` | `create()` / `findOrFail()->update()` | CRUD FAQ |

### `show()` / `edit()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Faq` | `findOrFail()` | Ambil 1 FAQ |

### `destroy()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Faq` | `findOrFail()->delete()` | Hapus FAQ |

---

## 5.18 `HelpdeskTicketController` → Model yang Digunakan

**File:** `app/Http/Controllers/HelpdeskTicketController.php`

### `index()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `HelpdeskTicket` | `with('user','messages')->latest()->paginate()` | Semua tiket (admin) atau tiket milik user (peserta) |

### `create()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Faq` | `where('is_active', 1)->get()` | Daftar FAQ terkait di form |

### `store()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `HelpdeskTicket` | `create()` | Buat tiket baru |
| `HelpdeskMessage` | `create()` (opsional, pesan pertama) | Simpan pesan pembuka |

### `show()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `HelpdeskTicket` | `with('messages.user','user')->findOrFail()` | Tiket dengan semua pesan |
| `HelpdeskMessage` | via relasi | Semua pesan dalam tiket |

### `close()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `HelpdeskTicket` | `findOrFail()->update(['status'=>'Closed','closed_at'=>now()])` | Tutup tiket |

### `destroy()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `HelpdeskTicket` | `findOrFail()->delete()` | Hapus tiket |

---

## 5.19 `HelpdeskMessageController` → Model yang Digunakan

**File:** `app/Http/Controllers/HelpdeskMessageController.php`

### `store()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `HelpdeskTicket` | `findOrFail($id)` | Validasi tiket ada & status |
| `HelpdeskMessage` | `create(['ticket_id','user_id','message','sender_type'])` | Simpan pesan balasan |

---

## 5.20 `SchoolDocumentController` → Model yang Digunakan

**File:** `app/Http/Controllers/SchoolDocumentController.php`

### `index()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `SchoolDocument` | `where('sekolah_id', user->sekolah_id)->with('uploadedBy')->latest()->get()` | Dokumen milik sekolah |

### `store()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `SchoolDocument` | `create()` | Simpan dokumen baru |

### `destroy()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `SchoolDocument` | `findOrFail()->delete()` | Hapus dokumen |

### `download()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `SchoolDocument` | `findOrFail()` | Ambil path file untuk di-download |

### `downloadParticipantTemplate()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| — | Tidak ada query model | Return file Excel template statis |

---

## 5.21 `Admin\EraportBatchController` → Model yang Digunakan

**File:** `app/Http/Controllers/Admin/EraportBatchController.php`

### `index()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `EraportBatch` | `with(['course','template'])->orderByDesc('id')->paginate(20)` | Daftar batch dengan filter |

### `create()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `orderBy('nama_kelas')->get()` | Dropdown kursus |
| `EraportTemplate` | `orderByDesc('id')->get()` | Dropdown template |
| `Semester` | `orderByDesc('year')->get()` | Dropdown semester |

### `store()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `EraportBatch` | `create()` | Buat batch baru |
| `Course` | `find()` dengan `enrollments` | Ambil daftar peserta |
| `EraportEntry` | `create()` (foreach peserta) | Buat entri nilai untuk setiap peserta |

### `show()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `EraportBatch` | `with(['course','template','entries.student','entries.mentor','raports'])->findOrFail()` | Detail batch lengkap |
| `EraportEntry` | via relasi `batch->entries` | Entri nilai per peserta |

### `validateBatch()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `EraportBatch` | `findOrFail()` | Cari batch |
| `EraportEntry` | `where('batch_id',...)->whereNull('locked_at')` | Cek entri yang belum dikunci |

### `publish()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `EraportBatch` | `findOrFail()`, `update(['status'=>'Published'])` | Update status batch |
| `EraportEntry` | `where('batch_id',...)->get()` | Ambil semua entri |
| `Eraport` | `updateOrCreate()` per peserta | Generate/update raport digital |

### `reopen()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `EraportBatch` | `findOrFail()`, `update(['status'=>'Reopened',...])` | Buka kembali batch |
| `EraportEntry` | `where('batch_id',...)->update(['locked_at'=>null])` | Unlock semua entri |

### `downloadEntryPdf()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `EraportBatch` | `findOrFail()` | Data batch |
| `EraportEntry` | `findOrFail()` dengan relasi student, mentor | Data nilai siswa |
| `Eraport` | `where('batch_id','user_id')->first()` | Cari raport yang ada |

### `exportZip()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `EraportBatch` | `with(['raports.student'])->findOrFail()` | Batch dengan semua raport |
| `Eraport` | via relasi `batch->raports` | Semua PDF yang akan di-zip |

---

## 5.22 `Mentor\EraportEntryController` → Model yang Digunakan

**File:** `app/Http/Controllers/Mentor/EraportEntryController.php`

### `index()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `EraportBatch` | `whereHas('entries', fn => where('mentor_id', auth()->id()))` | Batch yang punya entri dari mentor ini |

### `showBatch()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `EraportBatch` | `with(['course','entries.student'])->findOrFail()` | Detail batch |
| `EraportEntry` | `where('batch_id',...)->where('mentor_id',...)` | Entri milik mentor ini |

### `edit()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `EraportEntry` | `with(['student','batch.course'])->findOrFail()` | Entri yang akan diisi nilainya |

### `update()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `EraportEntry` | `findOrFail()`, `update()`, `update(['locked_at'=>now(),'locked_by'=>auth()->id()])` | Simpan nilai & kunci entri |

---

## 5.23 `Admin\ReportController` → Model yang Digunakan

**File:** `app/Http/Controllers/Admin/ReportController.php`

### `nilaiIndex()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `with(['sekolah','kategori','mentor'])->paginate(10)` | Daftar kursus untuk laporan |
| `Sekolah` | `orderBy('nama_sekolah')->get()` | Dropdown filter sekolah |

### `show()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `with(['participants.sekolah.jenjang','meetings','participants.scores'])` | Detail laporan nilai lengkap |
| `Score` | via relasi `participants.scores` | Nilai setiap peserta per pertemuan |
| `Meeting` | via relasi `course.meetings` | Semua pertemuan kursus |

### `edit()` / `update()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `findOrFail()` | Data kursus |
| `Score` | `findOrFail()->update()` | Update/override nilai |

### `exportNilai()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `findOrFail()` dengan relasi meeting & score | Semua data untuk export |
| `Score` | Query via `PhpSpreadsheet` | Nilai semua peserta |

### `exportNilaiPdf()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `findOrFail()` dengan relasi lengkap | Data untuk PDF |
| `Score` | via relasi | Nilai semua peserta |

---

## 5.24 `Sekolah\ReportController` → Model yang Digunakan

**File:** `app/Http/Controllers/Sekolah/ReportController.php`

### `nilaiIndex()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `where('sekolah_id', user->sekolah_id)->with(['mentor','kategori'])->get()` | Kursus milik sekolah ini |

### `nilaiShow()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `with(['meetings','participants.scores','sekolah'])->findOrFail()` | Detail laporan nilai |
| `Score` | via relasi | Nilai peserta |
| `Enrollment` | via `participants` | Daftar peserta |

### `exportNilai()` / `exportNilaiPdf()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `findOrFail()` dengan relasi | Data untuk export |
| `Score` | via relasi | Nilai |

---

## 5.25 `Admin\SemesterPromotionController` → Model yang Digunakan

**File:** `app/Http/Controllers/Admin/SemesterPromotionController.php`

### `index()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Semester` | `all()` atau `where('is_active',1)` | Daftar semester |
| `Enrollment` | Count statistik | Data peserta aktif |

### `preview()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Enrollment` | `where('status','aktif')->with(['user','kelas','jenjang'])` | Preview peserta yang akan diproses |
| `Kelas` | `with('jenjang')` | Data kelas tujuan naik |

### `activate()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Semester` | `where('id',...)->update(['is_active'=>1])` | Aktifkan semester baru |

### `run()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Enrollment` | `where('status','aktif')->update(['status'=>'selesai'])` | Arsipkan enrollment lama |
| `User` | Update `kelas_id` peserta | Naikkan kelas peserta |
| `Semester` | Referensi | Semester baru |

---

## 5.26 `Admin\SemesterSnapshotController` → Model yang Digunakan

**File:** `app/Http/Controllers/Admin/SemesterSnapshotController.php`

### `index()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Semester` | `all()` | Daftar semester |

### `check()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Enrollment` | Count aktif | Peserta aktif yang akan disimpan |
| `Score` | Count | Jumlah nilai yang ada |
| `Attendance` | Count | Jumlah absensi yang ada |

### `apply()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `EraportBatch` | Trigger | Ambil data untuk snapshot |
| `Eraport` | Update `snapshot_json` | Simpan snapshot data semester |
| `Enrollment` | Update status | Tandai sebagai sudah di-snapshot |

---

## 5.27 `Admin\SekolahController` → Model yang Digunakan

**File:** `app/Http/Controllers/Admin/SekolahController.php`

### `index()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Sekolah` | `with('jenjang')->withTrashed()->paginate()` | Semua sekolah (termasuk soft-deleted) |

### `create()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Jenjang` | `all()` | Dropdown jenjang sekolah |

### `store()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Sekolah` | `create()` | Simpan sekolah baru |

### `show()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Sekolah` | `with(['jenjang','peserta','pic','documents'])->findOrFail()` | Detail sekolah lengkap |
| `User` | via relasi `peserta` dan `pic` | Peserta & PIC sekolah |

### `edit()` / `update()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Sekolah` | `findOrFail()`, `update()` | Edit data sekolah |
| `Jenjang` | `all()` | Dropdown |

### `destroy()` / `restore()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Sekolah` | `findOrFail()->delete()` / `withTrashed()->findOrFail()->restore()` | Soft delete & restore |

### `updatePeserta()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Sekolah` | `findOrFail()` | Identifikasi sekolah |
| `User` | `where('sekolah_id',...)->update()` atau `whereIn('id',...)->update(['sekolah_id'=>...])` | Update relasi peserta ke sekolah |

---

## 5.28 `BiodataController` → Model yang Digunakan

**File:** `app/Http/Controllers/BiodataController.php`

### `index()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` | `with('biodata')->findOrFail(auth()->id())` | Data user yang login beserta biodata |
| `Biodata` | via relasi `user->biodata` | Data biodata |

### `edit()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` | `findOrFail($id)` | Data user |
| `Biodata` | `where('id_user',...)->first()` atau `firstOrCreate()` | Biodata untuk diedit |

### `update()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Biodata` | `updateOrCreate(['id_user'=>$id],[...])` | Upsert biodata |

### `getKelasByJenjang()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Kelas` | `where('id_jenjang', $jenjangId)->get()` | Ambil kelas berdasarkan jenjang (AJAX) |

---

## 5.29 `ProfileController` → Model yang Digunakan

**File:** `app/Http/Controllers/ProfileController.php`

### `edit()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` | `auth()->user()` | Data user yang sedang login |

### `update()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` | `$request->user()->fill(...)->save()` | Update data profil pengguna |

### `destroy()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `User` | `$request->user()->delete()` | Hapus akun sendiri |

---

## 5.30 `ParticipantController` → Model yang Digunakan

**File:** `app/Http/Controllers/ParticipantController.php`

### `form()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | Route Model Binding | Data kursus |
| `User` | `where('role_id', 3)->get()` | Daftar peserta untuk dipilih |
| `Enrollment` | `where('course_id',...)->pluck('user_id')` | Peserta yang sudah terdaftar |

### `store()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | Route Model Binding | Identifikasi kursus |
| `User` | `findOrFail($userId)` | Validasi peserta |
| `Enrollment` | `firstOrCreate()` atau `create()` | Daftarkan peserta ke kursus |

### `updateStatusParticipant()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Enrollment` | `where('course_id',...)->where('user_id',...)->update(['status',...])` | Update status pendaftaran |

### `destroy()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Enrollment` | `where('course_id',...)->where('user_id',...)->delete()` | Hapus peserta dari kursus |

---

## 5.31 `MentorAttendanceController` → Model yang Digunakan

**File:** `app/Http/Controllers/MentorAttendanceController.php`

### `courses()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `where(mentor_id OR mentor_id_2 OR mentor_id_3 = auth()->id())` | Kursus yang diajar mentor |

### `meetings()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | Route Model Binding | Data kursus |
| `Meeting` | `course->meetings()->orderBy('pertemuan')` | Daftar pertemuan |

### `create()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | Route Model Binding | Data kursus |
| `Meeting` | Route Model Binding | Data pertemuan |
| `Attendance` | `where('course_id',...)->where('user_id', auth()->id())->where('meeting_id',...)` | Cek sudah absen atau belum |

### `store()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Attendance` | `create()` | Simpan absensi diri mentor |

---

## 5.32 `MentorAttendanceReportController` → Model yang Digunakan

**File:** `app/Http/Controllers/MentorAttendanceReportController.php`

### `index()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `where(mentor_id...)` | Kursus yang diajar mentor |

### `show()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | Route Model Binding | Data kursus |
| `Attendance` | `where('course_id',...)->where('user_id', auth()->id())->with('meeting')` | Rekap absensi mentor di kursus tersebut |
| `Meeting` | via relasi | Data pertemuan |

### `selfAttendance()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Attendance` | `where('user_id', auth()->id())->with('course','meeting')` | Seluruh riwayat absensi diri mentor |
| `Course` | via relasi | Kursus terkait |

### `exportRecapExcel()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | Route Model Binding | Data kursus untuk nama file |
| `Attendance` | Query via Export class | Data absensi untuk Excel |
| `Meeting` | via relasi | Pertemuan terkait |

---

## 5.33 `SekolahAttendanceController` → Model yang Digunakan

**File:** `app/Http/Controllers/SekolahAttendanceController.php`

### `index()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Attendance` | `whereHas('user', fn => where('sekolah_id', user->sekolah_id))->with(['user','course','meeting'])->paginate()` | Absensi peserta dari sekolah ini |
| `Course` | via relasi | Kursus terkait |
| `User` | via relasi | Peserta |

### `show()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Attendance` | `with(['user','course','meeting'])->findOrFail()` | Detail absensi satu peserta |

---

## 5.34 `EraportVerifyController` → Model yang Digunakan

**File:** `app/Http/Controllers/EraportVerifyController.php`

### `__invoke()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Eraport` | `with(['student','batch.course','batch.template'])->where('verify_token', $token)->firstOrFail()` | Cari raport berdasarkan token QR Code |

---

## 5.35 `Sekolah\InfografisController` → Model yang Digunakan

**File:** `app/Http/Controllers/Sekolah/InfografisController.php`

### `index()` / `export()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `where('sekolah_id', user->sekolah_id)->with(['enrollments','mentor'])` | Kursus milik sekolah |
| `Enrollment` | via relasi & `count()` | Statistik jumlah peserta |
| `Attendance` | `whereHas('user', fn => where('sekolah_id',...))` | Statistik kehadiran |

---

## 5.36 `Admin\InfografisController` → Model yang Digunakan

**File:** `app/Http/Controllers/Admin/InfografisController.php`

### `index()` / `export()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` | `with(['enrollments','sekolah','mentor'])` | Semua kursus |
| `Enrollment` | Count total peserta | Statistik |
| `User` | Count per role | Statistik pengguna |
| `Sekolah` | Count | Jumlah sekolah mitra |
| `Attendance` | Count & statistik | Data kehadiran |

### `saveResume()` / `approveResume()` / `unapproveResume()`
| Model | Operasi | Keterangan |
|-------|---------|------------|
| `Course` (atau model khusus resume) | Update field resume | Simpan/approve/unapprove ringkasan infografis |

---

## 5.37 Tabel Ringkasan: Controller → Models yang Digunakan

| Controller | Model Utama | Model Pendukung |
|------------|------------|-----------------|
| `UserController` | `User` | `Role`, `Jenjang`, `Kelas`, `DB::table('biodata')` |
| `CourseController` | `Course`, `Enrollment` | `User`, `Jenjang`, `Kategori`, `Kelas`, `Sekolah`, `Program`, `Lesson`, `Meeting`, `Score`, `Project` |
| `AttendanceController` | `Attendance` | `Course`, `Meeting`, `Enrollment`, `User`, `Activity`, `Kelas`, `Sekolah`, `Jenjang` |
| `ScoreController` | `Score` | `Course`, `Meeting`, `Enrollment` |
| `ScoreReportController` | `Score`, `Course` | `Meeting`, `Enrollment` |
| `MentorScoreReportController` | `Score`, `Course` | `Meeting`, `Enrollment`, `User` |
| `MeetingController` | `Meeting` | `Course`, `Lesson`, `Assignment` |
| `LessonController` | `Lesson` | `Course`, `Meeting` |
| `AssignmentController` | `Assignment` | `AssignmentSubmission`, `Meeting` |
| `SubmissionController` | `AssignmentSubmission`, `Assignment` | `Course`, `Enrollment` |
| `ProjectController` | `Project` | `Course`, `User` |
| `MentorNoteController` | `MentorNote` | `Course`, `Meeting` |
| `AdminMentorNoteController` | `MentorNote` | `Course`, `Meeting` |
| `SekolahMentorNoteController` | `MentorNote` | `Course`, `Meeting`, `Sekolah` |
| `CertificateController` | `Certificate` | `User`, `Course`, `Activity`, `Enrollment` |
| `ActivityController` | `Activity`, `ActivityUser` | `User`, `Jenjang` |
| `FaqController` | `Faq` | `User`, `FaqFeedback` |
| `HelpdeskTicketController` | `HelpdeskTicket`, `HelpdeskMessage` | `User`, `Faq` |
| `HelpdeskMessageController` | `HelpdeskMessage` | `HelpdeskTicket` |
| `SchoolDocumentController` | `SchoolDocument` | `Sekolah`, `User` |
| `Admin\SchoolDocumentController` | `SchoolDocument` | `Sekolah` |
| `Admin\EraportBatchController` | `EraportBatch`, `EraportEntry`, `Eraport` | `Course`, `EraportTemplate`, `Semester`, `User` |
| `Mentor\EraportEntryController` | `EraportEntry` | `EraportBatch`, `User`, `Course` |
| `School\EraportSchoolController` | `Eraport` | `EraportBatch`, `Sekolah` |
| `Student\EraportController` | `Eraport` | `EraportBatch`, `User` |
| `EraportVerifyController` | `Eraport` | `EraportBatch`, `Course`, `EraportTemplate` |
| `Admin\EraportTemplateController` | `EraportTemplate` | `Jenjang`, `EraportBatch` |
| `Admin\ReportController` | `Score`, `Course` | `Sekolah`, `Enrollment`, `Meeting` |
| `Sekolah\ReportController` | `Score`, `Course` | `Enrollment`, `Meeting`, `Sekolah` |
| `Sekolah\SilabusController` | `Course` | `Sekolah` |
| `Admin\InfografisController` | `Course`, `Enrollment` | `User`, `Sekolah`, `Attendance` |
| `Sekolah\InfografisController` | `Course`, `Enrollment` | `Sekolah`, `Attendance` |
| `Admin\SemesterPromotionController` | `Enrollment`, `Semester` | `User`, `Kelas`, `Jenjang` |
| `Admin\SemesterSnapshotController` | `Enrollment`, `Semester` | `Score`, `Attendance`, `Eraport` |
| `Admin\SekolahController` | `Sekolah` | `User`, `Jenjang` |
| `BiodataController` | `Biodata` | `User`, `Kelas`, `Jenjang` |
| `ProfileController` | `User` | — |
| `ParticipantController` | `Enrollment` | `Course`, `User` |
| `MentorAttendanceController` | `Attendance` | `Course`, `Meeting` |
| `MentorAttendanceReportController` | `Attendance` | `Course`, `Meeting` |
| `SekolahAttendanceController` | `Attendance` | `User`, `Course`, `Meeting` |
| `SekolahController` | `Sekolah`, `User` | `Enrollment` |
| `JenjangController` | `Jenjang` | — |
| `KategoriController` | `Kategori` | — |
| `KelasController` | `Kelas` | `Jenjang` |
| `ProgramController` | `Program` | — |
| `SemesterController` | `Semester` | — |
| `Peserta\KursusController` | `Course`, `Enrollment` | `Meeting`, `Assignment`, `Project`, `Lesson` |
| `InvoiceController` | `Payment` (atau query raw) | — |
| `CekPembayaranPaudController` | — (query eksternal/raw) | — |
| `ReciptController` | — (query raw/DB) | — |

---

---

# 6. DOKUMENTASI VIEW

> Pemetaan lengkap setiap file **Blade view** ke **Route**, **Controller**, **Method**, **Model** yang digunakan, dan **Fitur** yang disajikan. Dikelompokkan per modul/role.

---

## 6.1 Halaman Publik & Landing Page

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/welcome.blade.php` | `GET /` | — | Closure | — | Landing page utama sistem |
| `resources/views/dashboard.blade.php` | `GET /dashboard` | `dashboard` | Closure | — | Halaman dashboard umum setelah login |
| `resources/views/koding-ka25/index.blade.php` | `GET /koding-ka25` | `koding-ka25` | Closure | — | Landing page program Koding KA 2025 |
| `resources/views/koding-ka25/invoice.blade.php` | `GET /cek-invoice` | `cek-invoice` | Closure / `InvoiceController@cariInvoice` | `Payment` | Form cek invoice koding KA25 |
| `resources/views/koding-ka25/recipt.blade.php` | `GET/POST /cek-recipt` | `receipt.check` | `ReciptController@checkReceipt` | — | Form cek kwitansi/receipt koding KA25 |
| `resources/views/kka-paud/index.blade.php` | `GET /kka-paud` | `kka-paud` | Closure | — | Landing page program KKA PAUD |
| `resources/views/kka-paud/cekpendaftaran.blade.php` | `GET /kka-paud/cek-pendaftaran` | — | `CekPendaftaranController@index` | — | Form cek status pendaftaran PAUD |
| `resources/views/kka-paud/invoicepaud.blade.php` | `GET /invoice-paud` | `kka-paud.invoice` | `CekPembayaranPaudController@showInvoiceForm` | — | Form cek invoice PAUD |
| `resources/views/kka-paud/kwitansipaud.blade.php` | `GET /kwitansi-paud` | `kka-paud.kwitansi` | `CekPembayaranPaudController@showKwitansiForm` | — | Form cek kwitansi PAUD |
| `resources/views/faq/public.blade.php` | `GET /faq` | `faq` | `FaqController@redirectBasedOnRole` / `showPublicFaqs()` | `Faq` | Halaman FAQ publik (non-login) |
| `resources/views/eraport/verify.blade.php` | `GET /eraport/verify/{token}` | `public.eraport.verify` | `EraportVerifyController@__invoke` | `Eraport`, `EraportBatch`, `User` | Verifikasi e-raport via QR Code/token publik |

---

## 6.2 Autentikasi

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/auth/login.blade.php` | `GET /login` | `login` | `AuthenticatedSessionController@create` | `User` | Form login |
| `resources/views/auth/register.blade.php` | `GET /register` | `register` | `RegisteredUserController@create` | `User` | Form registrasi akun baru |
| `resources/views/auth/forgot-password.blade.php` | `GET /forgot-password` | `password.request` | `PasswordResetLinkController@create` | `User` | Form lupa password |
| `resources/views/auth/reset-password.blade.php` | `GET /reset-password/{token}` | `password.reset` | `NewPasswordController@create` | `User` | Form reset password |
| `resources/views/auth/verify-email.blade.php` | `GET /verify-email` | `verification.notice` | `EmailVerificationPromptController@__invoke` | `User` | Halaman notifikasi verifikasi email |
| `resources/views/auth/confirm-password.blade.php` | `GET /confirm-password` | `password.confirm` | `ConfirmablePasswordController@show` | `User` | Konfirmasi ulang password sebelum aksi sensitif |
| `resources/views/emails/verify-email.blade.php` | — (dikirim via email) | — | `SendEmailVerificationNotification` | `User` | Template email verifikasi akun |
| `resources/views/emails/reset_password.blade.php` | — (dikirim via email) | — | `ResetPassword` Notification | `User` | Template email reset password |

---

## 6.3 Profile Pengguna

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/profile/edit.blade.php` | `GET /profile` | `profile.edit` | `ProfileController@edit` | `User` | Form edit profil (nama, email, foto) |
| `resources/views/profile/partials/update-profile-information-form.blade.php` | `PATCH /profile` | `profile.update` | `ProfileController@update` | `User` | Partial: update informasi profil |
| `resources/views/profile/partials/update-password-form.blade.php` | `PATCH /profile` | `profile.update` | `ProfileController@update` | `User` | Partial: ganti password |
| `resources/views/profile/partials/delete-user-form.blade.php` | `DELETE /profile` | `profile.destroy` | `ProfileController@destroy` | `User` | Partial: hapus akun sendiri |

---

## 6.4 Admin — Dashboard & User Management

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/admin/index.blade.php` | `GET /admin/dashboard` | `admin.dashboard` | `AdminController@index` | `User`, `Course`, `Enrollment`, `Attendance` | Dashboard admin: statistik sistem, grafik |
| `resources/views/users/index.blade.php` | `GET /admin/users` atau `GET /users` | `admin.users.index` / `users.index` | `UserController@index` | `User`, `Role` | Daftar semua pengguna, filter & pencarian |
| `resources/views/users/create.blade.php` | `GET /admin/users/create` | `admin.users.create` | `UserController@create` | `Role`, `Jenjang` | Form tambah pengguna baru |
| `resources/views/users/edit.blade.php` | `GET /admin/users/{id}/edit` | `admin.users.edit` | `UserController@edit` | `User`, `Role`, `Jenjang`, `Kelas` | Form edit data pengguna |
| `resources/views/users/show.blade.php` | `GET /admin/users/{id}` | `admin.users.show` | `UserController@show` | `User` | Detail profil pengguna |
| `resources/views/users/import.blade.php` | `GET /users/import/csv` | `users.import.form` | `UserController@showImportForm` | `Role`, `Jenjang`, `Kelas` | Form import massal user via CSV |

---

## 6.5 Admin — Manajemen Kelas, Jenjang, Kategori, Program, Semester

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/admin/kelas/index.blade.php` | `GET /admin/kelas` | `admin.kelas.index` | `KelasController@index` | `Kelas`, `Jenjang` | Daftar kelas |
| `resources/views/admin/kelas/create.blade.php` | `GET /admin/kelas/create` | `admin.kelas.create` | `KelasController@create` | `Jenjang` | Form tambah kelas |
| `resources/views/admin/kelas/edit.blade.php` | `GET /admin/kelas/{kelas}/edit` | `admin.kelas.edit` | `KelasController@edit` | `Kelas`, `Jenjang` | Form edit kelas |
| `resources/views/admin/kelas/show.blade.php` | `GET /admin/kelas/{kelas}` | `admin.kelas.show` | `KelasController@show` | `Kelas`, `Jenjang` | Detail kelas |
| `resources/views/jenjang/index.blade.php` | `GET /jenjang` | `jenjang.index` | `JenjangController@index` | `Jenjang` | Daftar jenjang pendidikan |
| `resources/views/jenjang/create.blade.php` | `GET /jenjang/create` | `jenjang.create` | `JenjangController@create` | — | Form tambah jenjang |
| `resources/views/jenjang/edit.blade.php` | `GET /jenjang/{id}/edit` | `jenjang.edit` | `JenjangController@edit` | `Jenjang` | Form edit jenjang |
| `resources/views/jenjang/show.blade.php` | `GET /jenjang/{id}` | `jenjang.show` | `JenjangController@show` | `Jenjang` | Detail jenjang |
| `resources/views/kategori/index.blade.php` | `GET /kategori` | `kategori.index` | `KategoriController@index` | `Kategori` | Daftar kategori kursus |
| `resources/views/kategori/create.blade.php` | `GET /kategori/create` | `kategori.create` | `KategoriController@create` | — | Form tambah kategori |
| `resources/views/kategori/edit.blade.php` | `GET /kategori/{id}/edit` | `kategori.edit` | `KategoriController@edit` | `Kategori` | Form edit kategori |
| `resources/views/kategori/show.blade.php` | `GET /kategori/{id}` | `kategori.show` | `KategoriController@show` | `Kategori` | Detail kategori |
| `resources/views/program/index.blade.php` | `GET /program` | `program.index` | `ProgramController@index` | `Program` | Daftar program studi |
| `resources/views/program/create.blade.php` | `GET /program/create` | `program.create` | `ProgramController@create` | — | Form tambah program |
| `resources/views/program/edit.blade.php` | `GET /program/{id}/edit` | `program.edit` | `ProgramController@edit` | `Program` | Form edit program |
| `resources/views/program/show.blade.php` | `GET /program/{id}` | `program.show` | `ProgramController@show` | `Program` | Detail program |
| `resources/views/semester/index.blade.php` | `GET /semester` | `semester.index` | `SemesterController@index` | `Semester` | Daftar semester |
| `resources/views/semester/create.blade.php` | `GET /semester/create` | `semester.create` | `SemesterController@create` | — | Form tambah semester |
| `resources/views/semester/edit.blade.php` | `GET /semester/{semester}/edit` | `semester.edit` | `SemesterController@edit` | `Semester` | Form edit semester |

---

## 6.6 Admin — Manajemen Kursus (Courses)

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/courses/index.blade.php` | `GET /courses` | `courses.index` | `CourseController@index` | `Course`, `Kategori`, `Jenjang`, `User` | Daftar semua kursus, filter & pencarian |
| `resources/views/courses/create.blade.php` | `GET /courses/create` | `courses.create` | `CourseController@create` | `Jenjang`, `Kategori`, `User`, `Kelas`, `Sekolah`, `Program` | Form tambah kursus baru |
| `resources/views/courses/edit.blade.php` | `GET /courses/{course}/edit` | `courses.edit` | `CourseController@edit` | `Course`, `Jenjang`, `Kategori`, `User`, `Kelas`, `Sekolah`, `Program` | Form edit kursus |
| `resources/views/courses/show.blade.php` | `GET /courses/{id}` | `courses.show` | `CourseController@show` | `Course`, `Enrollment`, `Meeting`, `Lesson` | Detail kursus + daftar peserta terdaftar |
| `resources/views/courses/form.blade.php` | — (partial/include) | — | — | — | Partial: form fields kursus (dipakai oleh create & edit) |
| `resources/views/courses/formmeetings.blade.php` | `GET /admin/courses/{course}/meetings/create` | `meetings.create` | `MeetingController@create` | `Course` | Form tambah pertemuan (meeting) ke kursus |
| `resources/views/courses/formlesson.blade.php` | `GET /courses/{course}/lessons/create` | `courses.admin.createLessonForm` | `LessonController@create` | `Course`, `Meeting` | Form tambah materi (lesson) ke kursus |
| `resources/views/courses/formparticipant.blade.php` | `GET /courses/{course}/formparticipant` | `courses.formparticipant` | `ParticipantController@form` | `Course`, `User`, `Enrollment` | Form tambah peserta ke kursus |
| `resources/views/courses/showlesson.blade.php` | `GET /courses/{course}/lessons/{lesson}` | `courses.admin.showLesson` | `LessonController@show` | `Lesson`, `Course`, `Meeting` | Detail materi pelajaran (view admin) |
| `resources/views/courses/showproject.blade.php` | `GET /mentor/kursus/{course}/project` | `kursus.mentor.project` | `CourseController@project` | `Course`, `Project` | Daftar project dalam kursus |

---

## 6.7 Admin — Manajemen Sekolah

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/admin/sekolah/index.blade.php` | `GET /admin/sekolah` | `admin.sekolah.index` | `Admin\SekolahController@index` | `Sekolah`, `Jenjang` | Daftar sekolah mitra (termasuk soft-deleted) |
| `resources/views/admin/sekolah/create.blade.php` | `GET /admin/sekolah/create` | `admin.sekolah.create` | `Admin\SekolahController@create` | `Jenjang` | Form tambah sekolah baru |
| `resources/views/admin/sekolah/edit.blade.php` | `GET /admin/sekolah/{id}/edit` | `admin.sekolah.edit` | `Admin\SekolahController@edit` | `Sekolah`, `Jenjang` | Form edit data sekolah |
| `resources/views/admin/sekolah/show.blade.php` | `GET /admin/sekolah/{id}` | `admin.sekolah.show` | `Admin\SekolahController@show` | `Sekolah`, `User`, `Jenjang`, `SchoolDocument` | Detail sekolah: peserta, PIC, dokumen |

---

## 6.8 Admin — Absensi

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/attendances/admin/index.blade.php` | `GET /admin/attendances` | `attendances.admin.index` | `AttendanceController@adminIndex` | `Attendance`, `User`, `Course`, `Kelas`, `Sekolah`, `Jenjang` | Daftar semua absensi, filter multi-kriteria, export Excel |
| `resources/views/attendances/admin/show.blade.php` | `GET /admin/attendances/{attendance}` | `attendances.admin.show` | `AttendanceController@show` | `Attendance`, `User`, `Course` | Detail 1 record absensi |

---

## 6.9 Admin — Jurnal Mentor (Mentor Notes)

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/jurnal/admin/index.blade.php` | `GET /admin/mentor-notes` | `admin.notes.index` | `AdminMentorNoteController@index` | `Course`, `MentorNote`, `User` | Daftar kursus beserta status jurnal mentornya |
| `resources/views/jurnal/admin/meetings.blade.php` | `GET /admin/mentor-notes/course/{course}` | `admin.notes.meetings` | `AdminMentorNoteController@meetings` | `Course`, `Meeting`, `MentorNote` | Daftar pertemuan dalam 1 kursus + status jurnal |
| `resources/views/jurnal/admin/show.blade.php` | `GET /admin/mentor-notes/meeting/{meeting}` | `admin.notes.show` | `AdminMentorNoteController@show` | `Meeting`, `MentorNote`, `Course` | Detail jurnal/catatan mentor pada 1 pertemuan |

---

## 6.10 Admin — Sertifikat

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/certificates/admin/index.blade.php` | `GET /certificates` | `certificates.indexAdmin` | `CertificateController@indexAdmin` | `Certificate`, `User`, `Course`, `Activity` | Daftar semua sertifikat (view admin) |
| `resources/views/certificates/admin/create.blade.php` | `GET /certificates/create` | `certificates.create` | `CertificateController@create` | `User`, `Course`, `Activity` | Form buat sertifikat manual (peserta/kursus/kegiatan) |
| `resources/views/certificates/admin/createCourses.blade.php` | `GET /certificates/create/{courseId}` | `certificates.createCourses` | `CertificateController@createCourses` | `Course`, `Enrollment`, `User` | Form generate sertifikat massal per kursus |
| `resources/views/certificates/admin/edit.blade.php` | `GET /certificates/{id}/edit` | `certificates.edit` | `CertificateController@edit` | `Certificate`, `User`, `Course`, `Activity` | Form edit sertifikat |
| `resources/views/certificates/admin/show.blade.php` | `GET /certificates/{id}` | `certificates.showAdmin` | `CertificateController@showAdmin` | `Certificate`, `User`, `Course`, `Activity` | Detail sertifikat (view admin) |

---

## 6.11 Admin — Kegiatan (Activities)

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/activities/index.blade.php` | `GET /admin/activities` | `activities.index` | `ActivityController@index` | `Activity`, `Jenjang` | Daftar semua kegiatan |
| `resources/views/activities/create.blade.php` | `GET /admin/activities/create` | `activities.create` | `ActivityController@create` | `Jenjang` | Form tambah kegiatan baru |
| `resources/views/activities/edit.blade.php` | `GET /admin/activities/{activity}/edit` | `activities.edit` | `ActivityController@edit` | `Activity`, `Jenjang` | Form edit kegiatan |
| `resources/views/activities/show.blade.php` | `GET /admin/activities/{activity}` | `activities.show` | `ActivityController@show` | `Activity`, `User`, `Jenjang` | Detail kegiatan + daftar peserta |
| `resources/views/activities/participants.blade.php` | `GET /admin/activities/{activity}/participants` | `activities.participants` | `ActivityController@manageParticipants` / `addParticipantForm` | `Activity`, `User` | Kelola peserta kegiatan: tambah/hapus |

---

## 6.12 Admin — FAQ

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/admin/faq/index.blade.php` | `GET /admin/faq` | `admin.faq.index` | `FaqController@index` | `Faq`, `User` | Daftar semua FAQ |
| `resources/views/admin/faq/create.blade.php` | `GET /admin/faq/create` | `admin.faq.create` | `FaqController@create` | — | Form tambah FAQ baru |
| `resources/views/admin/faq/edit.blade.php` | `GET /admin/faq/{faq}/edit` | `admin.faq.edit` | `FaqController@edit` | `Faq` | Form edit FAQ |
| `resources/views/admin/faq/show.blade.php` | `GET /admin/faq/{faq}` | `admin.faq.show` | `FaqController@show` | `Faq` | Detail FAQ |

---

## 6.13 Admin — Helpdesk

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/admin/helpdesk/index.blade.php` | `GET /admin/helpdesk` | `admin.helpdesk.tickets.index` | `HelpdeskTicketController@index` | `HelpdeskTicket`, `User` | Daftar semua tiket helpdesk |
| `resources/views/admin/helpdesk/show.blade.php` | `GET /admin/helpdesk/ticket/{id}` | `admin.helpdesk.tickets.show` | `HelpdeskTicketController@show` | `HelpdeskTicket`, `HelpdeskMessage`, `User` | Detail tiket + riwayat pesan, form balas |
| `resources/views/admin/helpdesk/close.blade.php` | `PUT /admin/helpdesk/ticket/{id}/close` | `admin.helpdesk.tickets.close` | `HelpdeskTicketController@close` | `HelpdeskTicket` | Konfirmasi tutup tiket |

---

## 6.14 Admin — Dokumen Sekolah

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/admin/document/index.blade.php` | `GET /admin/school-documents` | `admin.school_documents.index` | `Admin\SchoolDocumentController@index` | `SchoolDocument`, `Sekolah` | Daftar semua dokumen yang diunggah sekolah |

---

## 6.15 Admin — Laporan Nilai

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/admin/reports/nilai/index.blade.php` | `GET /admin/reports/nilai` | `admin.reports.nilai.index` | `Admin\ReportController@nilaiIndex` | `Course`, `Sekolah`, `Kategori` | Daftar kursus untuk laporan nilai admin |
| `resources/views/admin/reports/nilai/show.blade.php` | `GET /admin/reports/nilai/{course}` | `admin.reports.nilai.show` | `Admin\ReportController@show` | `Course`, `Score`, `Meeting`, `Enrollment` | Detail rekap nilai semua peserta dalam kursus |
| `resources/views/admin/reports/nilai/edit.blade.php` | `GET /admin/reports/nilai/{course}/edit` | `admin.reports.nilai.edit` | `Admin\ReportController@edit` | `Course`, `Score` | Form override/edit nilai peserta |

---

## 6.16 Admin — E-Raport

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/admin/eraport/templates/index.blade.php` | `GET /admin/eraport/templates` | `admin.eraport.templates.index` | `EraportTemplateController@index` | `EraportTemplate` | Daftar template e-raport |
| `resources/views/admin/eraport/templates/create.blade.php` | `GET /admin/eraport/templates/create` | `admin.eraport.templates.create` | `EraportTemplateController@create` | — | Form buat template e-raport baru |
| `resources/views/admin/eraport/templates/edit.blade.php` | `GET /admin/eraport/templates/{eraport_template}/edit` | `admin.eraport.templates.edit` | `EraportTemplateController@edit` | `EraportTemplate` | Form edit template e-raport |
| `resources/views/admin/eraport/batches/index.blade.php` | `GET /admin/eraport/batches` | `admin.eraport.batches.index` | `EraportBatchController@index` | `EraportBatch`, `Course`, `EraportTemplate` | Daftar batch e-raport |
| `resources/views/admin/eraport/batches/create.blade.php` | `GET /admin/eraport/batches/create` | `admin.eraport.batches.create` | `EraportBatchController@create` | `Course`, `EraportTemplate`, `Semester` | Form buat batch e-raport baru |
| `resources/views/admin/eraport/batches/show.blade.php` | `GET /admin/eraport/batches/{batch}` | `admin.eraport.batches.show` | `EraportBatchController@show` | `EraportBatch`, `EraportEntry`, `User`, `Course` | Detail batch: daftar entri nilai peserta, kontrol workflow (validate/publish/reopen) |
| `resources/views/admin/eraport/pdf/render_png.blade.php` | `GET /admin/eraport/batches/{batch}/entries/{entry}/pdf` | `admin.eraport.batches.entries.downloadPdf` | `EraportBatchController@downloadEntryPdf` | `EraportBatch`, `EraportEntry`, `Eraport` | Template render PDF e-raport per siswa |
| `resources/views/eraport/pdf/page003_table.blade.php` | — (render internal) | — | — | `Eraport`, `EraportEntry` | Partial template halaman tabel isi e-raport PDF |

---

## 6.17 Admin — Infografis

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/admin/infografis/index.blade.php` | `GET /admin/infografis` | `admin.infografis` | `Admin\InfografisController@index` | `Course`, `Enrollment`, `User`, `Sekolah`, `Attendance` | Dashboard infografis data statistik sistem |
| `resources/views/admin/infografis/pdf.blade.php` | `GET /admin/infografis/export` | `admin.infografis.export` | `Admin\InfografisController@export` | `Course`, `Enrollment`, `Sekolah` | Template PDF export infografis |

---

## 6.18 Admin — Promosi Semester & Snapshot -> Kenaikan Kelas/Semester & Pemindahan Semester Peserta

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/admin/semester_promote/index.blade.php` | `GET /admin/semester-promote` | `admin.semester_promote.index` | `SemesterPromotionController@index` | `Semester`, `Enrollment` | Halaman kontrol promosi/kenaikan kelas semester |
| `resources/views/admin/semester_promote/preview.blade.php` | `POST /admin/semester-promote/preview` | `admin.semester_promote.preview` | `SemesterPromotionController@preview` | `Enrollment`, `User`, `Kelas`, `Jenjang` | Preview daftar peserta yang akan naik kelas |
| `resources/views/admin/semester_snapshot/index.blade.php` | `GET /admin/semester-snapshot` | `admin.semester_snapshot.index` | `SemesterSnapshotController@index` | `Semester`, `Enrollment`, `Score`, `Attendance` | Kontrol snapshot data akhir semester |

---

## 6.19 Mentor — Dashboard & Kursus

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/layouts/mentor/` *(layout)* | — | — | — | — | Layout dasar untuk semua halaman mentor |
| `resources/views/mentor/kursus/index.blade.php` | `GET /mentor/kursus` | `mentor.kursus.index` | `CourseController@indexMentor` | `Course`, `Kategori`, `User` | Daftar kursus yang diajar mentor |
| `resources/views/mentor/kursus/show.blade.php` | `GET /mentor/kursus/{course}` | `mentor.kursus.show` | `CourseController@showMentor` | `Course`, `Enrollment`, `Meeting`, `Lesson`, `User` | Detail kursus dari perspektif mentor |
| `resources/views/mentor/kursus/showLesson.blade.php` | `GET /mentor/kursus/{course}/lesson/{lesson}` | `mentor.kursus.lesson.show` | `CourseController@showLessonMentor` | `Course`, `Lesson`, `Meeting` | Tampilan materi pelajaran untuk mentor |
| `resources/views/mentor/kursus/overview.blade.php` | `GET /mentor/kursus/{course}/overview` | `kursus.mentor.overview` | `CourseController@overview` | `Course`, `Meeting`, `Lesson` | Ringkasan/overview kursus untuk mentor |
| `resources/views/mentor/kursus/peserta.blade.php` | `GET /mentor/kursus/{course}/peserta` | `kursus.mentor.peserta` | `CourseController@showAllPeserta` | `Course`, `User`, `Enrollment` | Daftar semua peserta di kursus (view mentor) |
| `resources/views/mentor/kursus/silabus.blade.php` | `GET /mentor/kursus/{id}/silabus` | `kursus.mentor.silabus` | `CourseController@showSilabus` | `Course` | Tampil silabus kursus untuk mentor |
| `resources/views/mentor/kursus/assignment.blade.php` | `GET /mentor/kursus/{course}/assignment` | `kursus.mentor.assignment` | `CourseController@showAssignment` | `Course`, `Meeting`, `Assignment` | Daftar tugas di kursus, form buat tugas baru |
| `resources/views/mentor/kursus/submission.blade.php` | `GET /mentor/assignment/{assignment}/submissions` | `mentor.assignment.submissions` | `AssignmentController@submissions` | `Assignment`, `AssignmentSubmission`, `User` | Daftar pengumpulan tugas oleh peserta |
| `resources/views/mentor/kursus/score.blade.php` | `GET /mentor/kursus/{course}/scores` | `mentor.scores.index` | `CourseController@listMeetingsForScoring` | `Course`, `Meeting`, `Enrollment` | Daftar pertemuan untuk input nilai |
| `resources/views/mentor/kursus/inputScore.blade.php` | `GET /mentor/{course}/{meeting}/input` | `mentor.scores.input` | `ScoreController@input` | `Course`, `Meeting`, `Enrollment`, `Score` | Form input nilai peserta per pertemuan |
| `resources/views/mentor/kursus/recap.blade.php` | `GET /rekap-nilai/{course}` | `mentor.scores.recap` | `ScoreReportController@index` | `Course`, `Meeting`, `Enrollment`, `Score` | Rekap nilai semua peserta semua pertemuan |
| `resources/views/mentor/kursus/projects.blade.php` | `GET /mentor/kursus/{course}/project` | `kursus.mentor.project` | `CourseController@project` | `Course`, `Project`, `User` | Daftar project peserta dalam kursus |
| `resources/views/mentor/kursus/partials/nav-tabs.blade.php` | — (partial) | — | — | — | Partial: tab navigasi halaman kursus mentor |

---

## 6.20 Mentor — Input Nilai (Score Export)

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/mentor/scores/recap-excel.blade.php` | `GET /rekap-nilai/{course}/export-excel` | `mentor.scores.export.excel` | `ScoreReportController@exportExcel` | `Course`, `Score`, `Enrollment`, `Meeting` | Template Excel rekap nilai (via PhpSpreadsheet/Maatwebsite) |
| `resources/views/mentor/scores/recap-pdf.blade.php` | `GET /rekap-nilai/{course}/export-pdf` | `mentor.scores.export.pdf` | `ScoreReportController@exportPdf` | `Course`, `Score`, `Enrollment`, `Meeting` | Template PDF rekap nilai |

---

## 6.21 Mentor — Absensi (Attendance)

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/attendances/mentor/index.blade.php` | `GET /mentor/attendances` | `mentor.attendances.index` | `AttendanceController@indexMentor` | `Course`, `Enrollment`, `Attendance` | Dashboard absensi untuk mentor |
| `resources/views/attendances/mentor/courses.blade.php` | `GET /mentor/absen` | `mentor.absen.courses` | `MentorAttendanceController@courses` | `Course` | Pilih kursus untuk absen diri mentor |
| `resources/views/attendances/mentor/select_meeting.blade.php` | `GET /mentor/attendances/{course}/select-meeting` | `mentor.attendances.select_meeting` | `AttendanceController@selectMeeting` | `Course`, `Meeting`, `Attendance` | Pilih pertemuan untuk input absensi peserta |
| `resources/views/attendances/mentor/create.blade.php` | `GET /mentor/attendances/{course}/{meeting}/create` | `mentor.attendances.create` | `AttendanceController@createMentor` | `Course`, `Meeting`, `Enrollment` | Form input absensi peserta per pertemuan |
| `resources/views/attendances/mentor/create_attandance.blade.php` | `GET /mentor/attendances/{course}/{meeting}/create` | `mentor.attendances.create` | `AttendanceController@createMentor` | `Course`, `Meeting`, `Enrollment` | Alternatif form input absensi peserta |
| `resources/views/attendances/mentor/input.blade.php` | `GET /absensi/{course}/input` | `attendances.input` | `AttendanceController@input` | `Course`, `Enrollment` | Form input absensi massal oleh mentor |
| `resources/views/attendances/mentor/activities.blade.php` | `GET /absensi/kegiatan` | `attendances.activities` | `AttendanceController@activities` | `Activity`, `Attendance` | Daftar kegiatan untuk absensi |
| `resources/views/attendances/mentor/create-activity.blade.php` | `GET /absensi/kegiatan/{activity}/buat` | `attendances.activity.create` | `AttendanceController@createActivity` | `Activity` | Form absensi kegiatan (oleh mentor) |
| `resources/views/attendances/mentor/mentor_attandances/course.blade.php` | `GET /mentor/absen` | `mentor.absen.courses` | `MentorAttendanceController@courses` | `Course` | Sub-view: daftar kursus untuk absen mentor |
| `resources/views/attendances/mentor/mentor_attandances/meeting.blade.php` | `GET /mentor/absen/{course}/meetings` | `mentor.absen.meetings` | `MentorAttendanceController@meetings` | `Course`, `Meeting` | Sub-view: daftar pertemuan untuk absen mentor |
| `resources/views/attendances/mentor/mentor_attandances/absen.blade.php` | `GET /mentor/absen/{course}/meetings/{meeting}` | `mentor.absen.create` | `MentorAttendanceController@create` | `Course`, `Meeting`, `Attendance` | Form absen diri mentor pada pertemuan |

---

## 6.22 Mentor — Jurnal (Mentor Notes)

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/jurnal/mentor/index.blade.php` | `GET /mentor/notes` | `mentor.notes.index` | `MentorNoteController@index` | `Course`, `User` | Daftar kursus aktif mentor (untuk akses jurnal) |
| `resources/views/jurnal/mentor/meetings.blade.php` | `GET /mentor/notes/{course}/meetings` | `mentor.notes.meetings` | `MentorNoteController@meetings` | `Course`, `Meeting`, `MentorNote` | Daftar pertemuan + status jurnal per pertemuan |
| `resources/views/jurnal/mentor/create.blade.php` | `GET /mentor/notes/create/{meeting}` | `mentor.notes.create` | `MentorNoteController@create` | `Meeting`, `MentorNote` | Form buat jurnal/catatan pertemuan baru |
| `resources/views/jurnal/mentor/edit.blade.php` | `GET /mentor/notes/edit/{meeting}` | `mentor.notes.edit` | `MentorNoteController@edit` | `Meeting`, `MentorNote` | Form edit jurnal pertemuan |
| `resources/views/jurnal/mentor/show.blade.php` | `GET /mentor/notes/show/{meeting}` | `mentor.notes.show` | `MentorNoteController@show` | `Meeting`, `MentorNote`, `Course` | Detail jurnal pertemuan |

---

## 6.23 Mentor — E-Raport

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/mentor/eraport/batches/index.blade.php` | `GET /mentor/eraport/batches` | `mentor.eraport.batches.index` | `Mentor\EraportEntryController@index` | `EraportBatch`, `Course` | Daftar batch e-raport yang perlu diisi mentor |
| `resources/views/mentor/eraport/batches/show.blade.php` | `GET /mentor/eraport/batches/{batch}` | `mentor.eraport.batches.show` | `Mentor\EraportEntryController@showBatch` | `EraportBatch`, `EraportEntry`, `User`, `Course` | Detail batch: daftar entri nilai yang perlu diisi/dikunci |
| `resources/views/mentor/eraport/entries/edit.blade.php` | `GET /mentor/eraport/entries/{entry}/edit` | `mentor.eraport.entries.edit` | `Mentor\EraportEntryController@edit` | `EraportEntry`, `User`, `EraportBatch`, `Course` | Form input/edit nilai e-raport per siswa |

---

## 6.24 Mentor — Laporan Nilai & Absensi

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/laporan/nilai/mentor/index.blade.php` | `GET /mentor/laporan/nilai` | `mentor.score.index` | `MentorScoreReportController@index` | `Course`, `User` | Daftar kursus untuk laporan nilai mentor |
| `resources/views/laporan/nilai/mentor/report.blade.php` | `GET /mentor/mentor/scores/{course_id}/report` | `mentor.score.showReport` | `MentorScoreReportController@showReport` | `Course`, `Meeting`, `Enrollment`, `Score` | Laporan nilai lengkap semua peserta dalam kursus |
| `resources/views/laporan/nilai/mentor/student.blade.php` | `GET /mentor/mentor/scores/student/{student}` | `mentor.score.student` | `MentorScoreReportController@showStudentScore` | `User`, `Score`, `Course` | Laporan nilai personal satu siswa |
| `resources/views/laporan/nilai/mentor/recap-pdf.blade.php` | `GET /mentor/export/pdf/{id}` | `mentor.score.exportPdf` | `MentorScoreReportController@exportPdf` | `Course`, `Score`, `Enrollment` | Template PDF rekap nilai mentor |
| `resources/views/laporan/absensi/mentor/index.blade.php` | `GET /mentor/attendance` | `mentor.attendance.report.index` | `MentorAttendanceReportController@index` | `Course` | Daftar kursus untuk laporan absensi mentor |
| `resources/views/laporan/absensi/mentor/recap.blade.php` | `GET /mentor/attendance/recap/{course}` | `mentor.attendance.show` | `MentorAttendanceReportController@show` | `Course`, `Attendance`, `Meeting` | Rekap absensi mentor pada kursus tertentu |
| `resources/views/laporan/absensi/mentor/self.blade.php` | `GET /mentor/laporan/absensi-mentor` | `mentor.self.attendance` | `MentorAttendanceReportController@selfAttendance` | `Attendance`, `Course`, `Meeting` | Riwayat absensi diri mentor sendiri |
| `resources/views/meetings/mentor/show.blade.php` | `GET /courses/{course}/meetings/{meeting}` | `kursus.pertemuan.show` | `MeetingController@show` | `Course`, `Meeting`, `Lesson`, `Assignment` | Detail pertemuan: materi + tugas (tampilan mentor) |

---

## 6.25 Peserta — Dashboard & Kursus

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/layouts/peserta/` *(layout)* | — | — | — | — | Layout dasar untuk semua halaman peserta |
| `resources/views/peserta/kursus/index.blade.php` | `GET /peserta/kursus` | `courses.indexpeserta` | `CourseController@indexpeserta` | `Course`, `Enrollment`, `Kategori`, `Jenjang` | Daftar kursus aktif yang diikuti peserta |
| `resources/views/peserta/kursus/join.blade.php` | `GET /peserta/gabung-kursus` | `courses.joinPeserta` | `CourseController@showJoinFormPeserta` | — | Form gabung kursus dengan kode unik |
| `resources/views/peserta/kursus/show.blade.php` | `GET /peserta/kursus/{course}` | `courses.showPeserta` | `CourseController@showPeserta` | `Course`, `Enrollment`, `Kategori`, `Jenjang`, `Lesson` | Detail kursus dari perspektif peserta |
| `resources/views/peserta/kursus/showLesson.blade.php` | `GET /peserta/kursus/{courseId}/lesson/{lessonId}` | `courses.showLesson` | `CourseController@showLesson` | `Course`, `Lesson`, `Meeting` | Tampilan materi (lesson) untuk peserta |
| `resources/views/peserta/kursus/overview.blade.php` | `GET /peserta/kursus/{course}/overview` | `peserta.kursus.overview` | `Peserta\KursusController@overview` | `Course`, `Meeting`, `Lesson`, `Enrollment` | Ringkasan/overview kursus untuk peserta |
| `resources/views/peserta/kursus/meetings.blade.php` | `GET /peserta/kursus/{course}/meetings` | `peserta.kursus.meetings` | `Peserta\KursusController@meetings` | `Course`, `Meeting`, `Attendance` | Daftar semua pertemuan dalam kursus |
| `resources/views/peserta/kursus/assignments.blade.php` | `GET /peserta/kursus/{course}/assignments` | `peserta.kursus.assignments` | `Peserta\KursusController@assignments` | `Course`, `Meeting`, `Assignment`, `AssignmentSubmission` | Daftar tugas dalam kursus |
| `resources/views/peserta/kursus/projects.blade.php` | `GET /peserta/kursus/{course}/projects` | `peserta.kursus.projects` | `Peserta\KursusController@projects` | `Course`, `Project` | Daftar project dalam kursus |
| `resources/views/peserta/kursus/partials/nav-tabs.blade.php` | — (partial) | — | — | — | Partial: tab navigasi halaman kursus peserta |

---

## 6.26 Peserta — Tugas (Assignments)

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/assignments/peserta/index.blade.php` | `GET /assignments` | `assignments.index` | `SubmissionController@index` | `Assignment`, `AssignmentSubmission`, `Course`, `Enrollment` | Daftar semua tugas dari kursus yang diikuti peserta + status pengumpulan |
| `resources/views/assignments/peserta/submit.blade.php` | `GET /assignments/{assignment}/submit` | `assignments.submit.form` | `SubmissionController@submissionForm` | `Assignment`, `AssignmentSubmission` | Form kirim/edit pengumpulan tugas |

---

## 6.27 Peserta — Absensi

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/attendances/peserta/index.blade.php` | `GET /absensi` | `attendances.index` | `AttendanceController@index` | `Attendance`, `Course`, `Enrollment` | Dashboard absensi peserta: status hari ini + riwayat |
| `resources/views/attendances/peserta/courses.blade.php` | `GET /absensi/kursus` | `attendances.courses` | `AttendanceController@courses` | `Course`, `Enrollment`, `Attendance` | Pilih kursus untuk melakukan absensi |
| `resources/views/attendances/peserta/create.blade.php` | `GET /absensi/create/{course}` | `attendances.create` | `AttendanceController@create` | `Course` | Form check-in absensi mandiri peserta |
| `resources/views/attendances/peserta/activities.blade.php` | `GET /absensi/kegiatan` | `attendances.activities` | `AttendanceController@activities` | `Activity`, `Attendance` | Daftar kegiatan untuk absensi peserta |
| `resources/views/attendances/peserta/create-activity.blade.php` | `GET /absensi/kegiatan/{activity}/buat` | `attendances.activity.create` | `AttendanceController@createActivity` | `Activity` | Form absensi kegiatan oleh peserta |
| `resources/views/peserta/absensi/index.blade.php` | `GET /absensi/rekap` | `attendances.rekap` | `AttendanceController@rekap` | `Attendance`, `Course` | Rekap/riwayat absensi pribadi peserta |

---

## 6.28 Peserta — Project

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/projects/peserta/index.blade.php` | `GET /projects/peserta` | `projects.peserta.index` | `ProjectController@index` | `Project`, `Course`, `User` | Daftar project milik peserta |
| `resources/views/projects/peserta/create.blade.php` | `GET /projects/peserta/create` | `projects.peserta.create` | `ProjectController@create` | `Course` | Form buat project baru (mandiri) |
| `resources/views/projects/peserta/createproject.blade.php` | `GET /courses/{course}/projects/create` | `projects.peserta.createCourse` | `ProjectController@createCourse` | `Course` | Form buat project dalam konteks kursus |
| `resources/views/projects/peserta/edit.blade.php` | `GET /projects/peserta/{project}/edit` | `projects.peserta.edit` | `ProjectController@edit` | `Project`, `Course` | Form edit project peserta |
| `resources/views/projects/peserta/show.blade.php` | `GET /projects/{project}` | `projects.peserta.show` | `ProjectController@showPeserta` | `Project`, `User`, `Course` | Detail project peserta |

---

## 6.29 Peserta — E-Raport

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/peserta/eraport/index.blade.php` | `GET /peserta/eraport` | `peserta.eraport.index` | `Student\EraportController@index` | `Eraport`, `EraportBatch`, `Course` | Daftar e-raport milik peserta |
| `resources/views/peserta/eraport/show.blade.php` | `GET /peserta/eraport/{eraport}` | `peserta.eraport.show` | `Student\EraportController@show` | `Eraport`, `EraportBatch`, `EraportEntry`, `Course` | Detail e-raport + tombol download PDF |

---

## 6.30 Peserta — FAQ & Helpdesk

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/peserta/faq/index.blade.php` | `GET /faq` | `faq` | `FaqController@redirectBasedOnRole` | `Faq` | Daftar FAQ untuk peserta |
| `resources/views/peserta/faq/show.blade.php` | `GET /peserta/helpdesk/faq/{id}` | `peserta.helpdesk.faq.show` | `FaqController@show` | `Faq` | Detail satu FAQ |
| `resources/views/peserta/helpdesk/index.blade.php` | `GET /peserta/helpdesk` | `peserta.helpdesk.index` | `HelpdeskTicketController@index` | `HelpdeskTicket`, `User` | Daftar tiket helpdesk milik peserta |
| `resources/views/peserta/helpdesk/create.blade.php` | `GET /peserta/helpdesk/create` | `peserta.helpdesk.create` | `HelpdeskTicketController@create` | `Faq` | Form buat tiket helpdesk baru |
| `resources/views/peserta/helpdesk/show.blade.php` | `GET /peserta/helpdesk/ticket/{id}` | `peserta.helpdesk.tickets.show` | `HelpdeskTicketController@show` | `HelpdeskTicket`, `HelpdeskMessage`, `User` | Detail tiket + riwayat percakapan |

---

## 6.31 Peserta — Sertifikat

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/certificates/peserta/index.blade.php` | `GET /my-certificates` | `certificates.indexPeserta` | `CertificateController@indexPeserta` | `Certificate`, `Course`, `Activity` | Daftar sertifikat milik peserta |
| `resources/views/certificates/peserta/show.blade.php` | `GET /my-certificates/{id}` | `certificates.showPeserta` | `CertificateController@showPeserta` | `Certificate`, `User`, `Course`, `Activity` | Detail sertifikat peserta |

---

## 6.32 Sekolah — Dashboard & Peserta

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/layouts/sekolah/` *(layout)* | — | — | — | — | Layout dasar untuk semua halaman akun sekolah |
| `resources/views/sekolah/silabus/index.blade.php` | `GET /sekolah/silabus` | `sekolah.silabus.index` | `Sekolah\SilabusController@index` | `Course`, `Sekolah` | Daftar kursus + link silabus milik sekolah |
| `resources/views/sekolah/silabus/show.blade.php` | `GET /sekolah/silabus/{id}` | `sekolah.silabus.show` | `Sekolah\SilabusController@show` | `Course`, `Sekolah` | Detail silabus 1 kursus (view sekolah) |

---

## 6.33 Sekolah — Jurnal Mentor

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/jurnal/sekolah/index.blade.php` | `GET /sekolah/mentor-notes` | `sekolah.mentor-notes.index` | `SekolahMentorNoteController@index` | `Course`, `Sekolah` | Daftar kursus sekolah untuk pantau jurnal mentor |
| `resources/views/jurnal/sekolah/meetings.blade.php` | `GET /sekolah/mentor-notes/{course}/meetings` | `sekolah.mentor-notes.meetings` | `SekolahMentorNoteController@meetings` | `Course`, `Meeting`, `MentorNote` | Daftar pertemuan + status jurnal mentor (view sekolah) |
| `resources/views/jurnal/sekolah/show.blade.php` | `GET /sekolah/mentor-notes/meeting/{meeting}` | `sekolah.mentor-notes.show` | `SekolahMentorNoteController@show` | `Meeting`, `MentorNote`, `Course` | Detail jurnal mentor (view sekolah, read-only) |

---

## 6.34 Sekolah — Absensi

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/attendances/sekolah/index.blade.php` | `GET /sekolah/attendances` | `attendances.sekolah.index` | `SekolahAttendanceController@index` | `Attendance`, `User`, `Course`, `Meeting` | Rekap absensi seluruh peserta dari sekolah ini |
| `resources/views/attendances/sekolah/show.blade.php` | `GET /sekolah/attendances/{attendance}` | `attendances.sekolah.show` | `SekolahAttendanceController@show` | `Attendance`, `User`, `Course`, `Meeting` | Detail 1 record absensi peserta (view sekolah) |

---

## 6.35 Sekolah — Laporan Nilai

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/sekolah/eraport/index.blade.php` | `GET /sekolah/eraport` | `sekolah.eraport.index` | `School\EraportSchoolController@index` | `Eraport`, `EraportBatch`, `Sekolah` | Daftar e-raport semua peserta dari sekolah ini |

---

## 6.36 Karyawan — Dashboard & Project

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/layouts/karyawan/` *(layout)* | — | — | — | — | Layout dasar untuk semua halaman karyawan |
| `resources/views/projects/karyawan/index.blade.php` | `GET /karyawan/projects` | `karyawan.projects.index` | `ProjectController@index` | `Project`, `Course`, `User` | Daftar semua project (view karyawan divisi APD/MRC) |
| `resources/views/projects/karyawan/show.blade.php` | `GET /karyawan/projects/{project}` | `karyawan.projects.show` | `ProjectController@show` | `Project`, `User`, `Course` | Detail project (view karyawan) |

---

## 6.37 Admin — Project

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/projects/admin/index.blade.php` | `GET /admin/projects` | `admin.projects.index` | `ProjectController@index` | `Project`, `Course`, `User` | Daftar semua project (view admin) |
| `resources/views/projects/admin/show.blade.php` | `GET /admin/projects/{project}` | `projects.admin.show` | `ProjectController@showAdmin` | `Project`, `User`, `Course` | Detail project (view admin) |

---

## 6.38 Mentor — Project

| View File | Route URL | Route Name | Controller / Method | Model | Fitur |
|-----------|-----------|------------|---------------------|-------|-------|
| `resources/views/projects/mentor/index.blade.php` | `GET /mentor/projects` | `mentor.projects.index` | `ProjectController@index` | `Project`, `Course`, `User` | Daftar project peserta di kursus mentor |
| `resources/views/projects/mentor/show.blade.php` | `GET /mentor/projects/{project}` | `mentor.projects.show` | `ProjectController@showMentor` | `Project`, `User`, `Course` | Detail project (view mentor) |

---

## 6.39 Export Views

| View File | Digunakan Oleh | Controller / Method | Model | Fitur |
|-----------|---------------|---------------------|-------|-------|
| `resources/views/exports/course-scores.blade.php` | Export Excel rekap nilai | `ScoreReportController@exportExcel` / `MentorScoreReportController@exportExcel` | `Course`, `Score`, `Meeting`, `Enrollment` | Template Excel rekap nilai kursus |

---

## 6.40 Layout & Komponen Global

| View File | Digunakan Oleh | Keterangan |
|-----------|---------------|------------|
| `resources/views/layouts/app.blade.php` | Semua halaman authenticated (default) | Layout utama dengan navbar |
| `resources/views/layouts/guest.blade.php` | Halaman auth (login, register, dll) | Layout untuk tamu/belum login |
| `resources/views/layouts/template.blade.php` | Halaman umum & peserta | Layout template peserta/umum |
| `resources/views/layouts/navbar.blade.php` | Semua layout | Komponen navigasi atas |
| `resources/views/layouts/navigation.blade.php` | Layout app | Navigasi sidebar/top (Breeze) |
| `resources/views/layouts/sidebar.blade.php` | Layout admin/karyawan | Sidebar navigasi menu |
| `resources/views/layouts/admin/` | Halaman admin | Layout khusus admin dengan sidebar |
| `resources/views/layouts/mentor/` | Halaman mentor | Layout khusus mentor |
| `resources/views/layouts/peserta/` | Halaman peserta | Layout khusus peserta |
| `resources/views/layouts/sekolah/` | Halaman sekolah | Layout khusus akun sekolah |
| `resources/views/layouts/karyawan/` | Halaman karyawan | Layout khusus karyawan |
| `resources/views/pagination/custom.blade.php` | Semua halaman dengan tabel/list | Custom pagination view |
| `resources/views/components/application-logo.blade.php` | Layout | Komponen logo aplikasi |
| `resources/views/components/auth-session-status.blade.php` | Halaman auth | Komponen status sesi (flash message) |
| `resources/views/components/danger-button.blade.php` | Form delete/hapus | Tombol aksi berbahaya (merah) |
| `resources/views/components/dropdown.blade.php` | Navbar, berbagai halaman | Komponen dropdown menu |
| `resources/views/components/dropdown-link.blade.php` | Dropdown | Item link dalam dropdown |
| `resources/views/components/input-error.blade.php` | Semua form | Komponen tampil error validasi form |
| `resources/views/components/input-label.blade.php` | Semua form | Komponen label input |
| `resources/views/components/modal.blade.php` | Konfirmasi hapus, dialog | Komponen modal dialog |
| `resources/views/components/nav-link.blade.php` | Navbar | Komponen link navigasi aktif/non-aktif |
| `resources/views/components/primary-button.blade.php` | Semua form | Tombol submit utama (biru) |
| `resources/views/components/responsive-nav-link.blade.php` | Navbar mobile | Link navigasi responsif (mobile) |
| `resources/views/components/secondary-button.blade.php` | Form, modal | Tombol aksi sekunder |
| `resources/views/components/text-input.blade.php` | Semua form | Komponen input teks terstandar |

---

## 6.41 Ringkasan: Peta View → Route → Controller → Fitur (Per Role)

### 🔴 Admin (role_id = 1)

| Modul | View Utama | Route Prefix | Controller Utama |
|-------|-----------|--------------|-----------------|
| Dashboard | `admin/index` | `/admin/dashboard` | `AdminController` |
| User Management | `users/*` | `/admin/users`, `/users` | `UserController` |
| Kelas | `admin/kelas/*` | `/admin/kelas` | `KelasController` |
| Jenjang | `jenjang/*` | `/jenjang` | `JenjangController` |
| Kategori | `kategori/*` | `/kategori` | `KategoriController` |
| Program | `program/*` | `/program` | `ProgramController` |
| Semester | `semester/*` | `/semester` | `SemesterController` |
| Kursus | `courses/*` | `/courses` | `CourseController` |
| Sekolah | `admin/sekolah/*` | `/admin/sekolah` | `Admin\SekolahController` |
| Kegiatan | `activities/*` | `/admin/activities` | `ActivityController` |
| Sertifikat | `certificates/admin/*` | `/certificates` | `CertificateController` |
| Absensi | `attendances/admin/*` | `/admin/attendances` | `AttendanceController` |
| Jurnal Mentor | `jurnal/admin/*` | `/admin/mentor-notes` | `AdminMentorNoteController` |
| FAQ | `admin/faq/*` | `/admin/faq` | `FaqController` |
| Helpdesk | `admin/helpdesk/*` | `/admin/helpdesk` | `HelpdeskTicketController` |
| Dokumen Sekolah | `admin/document/*` | `/admin/school-documents` | `Admin\SchoolDocumentController` |
| Laporan Nilai | `admin/reports/nilai/*` | `/admin/reports/nilai` | `Admin\ReportController` |
| E-Raport Template | `admin/eraport/templates/*` | `/admin/eraport/templates` | `EraportTemplateController` |
| E-Raport Batch | `admin/eraport/batches/*` | `/admin/eraport/batches` | `EraportBatchController` |
| Infografis | `admin/infografis/*` | `/admin/infografis` | `Admin\InfografisController` |
| Promosi Semester | `admin/semester_promote/*` | `/admin/semester-promote` | `SemesterPromotionController` |
| Snapshot Semester | `admin/semester_snapshot/*` | `/admin/semester-snapshot` | `SemesterSnapshotController` |
| Project | `projects/admin/*` | `/admin/projects` | `ProjectController` |

### 🟢 Mentor (role_id = 2)

| Modul | View Utama | Route Prefix | Controller Utama |
|-------|-----------|--------------|-----------------|
| Kursus Saya | `mentor/kursus/*` | `/mentor/kursus` | `CourseController` |
| Input Nilai | `mentor/kursus/inputScore` | `/mentor/{course}/{meeting}/input` | `ScoreController` |
| Rekap Nilai | `mentor/kursus/recap` | `/rekap-nilai/{course}` | `ScoreReportController` |
| Laporan Nilai | `laporan/nilai/mentor/*` | `/mentor/laporan/nilai` | `MentorScoreReportController` |
| Absensi Peserta | `attendances/mentor/*` | `/mentor/attendances` | `AttendanceController` |
| Absen Diri | `attendances/mentor/mentor_attandances/*` | `/mentor/absen` | `MentorAttendanceController` |
| Laporan Absensi | `laporan/absensi/mentor/*` | `/mentor/attendance` | `MentorAttendanceReportController` |
| Jurnal | `jurnal/mentor/*` | `/mentor/notes` | `MentorNoteController` |
| E-Raport | `mentor/eraport/*` | `/mentor/eraport` | `Mentor\EraportEntryController` |
| Project | `projects/mentor/*` | `/mentor/projects` | `ProjectController` |
| Tugas | `mentor/kursus/assignment` | `/mentor/kursus/{course}/assignment` | `CourseController` + `AssignmentController` |

### 🔵 Peserta (role_id = 3)

| Modul | View Utama | Route Prefix | Controller Utama |
|-------|-----------|--------------|-----------------|
| Kursus Saya | `peserta/kursus/*` | `/peserta/kursus` | `CourseController` + `Peserta\KursusController` |
| Materi | `peserta/kursus/showLesson` | `/peserta/kursus/{id}/lesson/{id}` | `CourseController` |
| Tugas | `assignments/peserta/*` | `/assignments` | `SubmissionController` |
| Absensi | `attendances/peserta/*` | `/absensi` | `AttendanceController` |
| Project | `projects/peserta/*` | `/projects/peserta` | `ProjectController` |
| E-Raport | `peserta/eraport/*` | `/peserta/eraport` | `Student\EraportController` |
| Sertifikat | `certificates/peserta/*` | `/my-certificates` | `CertificateController` |
| FAQ | `peserta/faq/*` | `/faq` | `FaqController` |
| Helpdesk | `peserta/helpdesk/*` | `/peserta/helpdesk` | `HelpdeskTicketController` |

### 🟡 Sekolah/PIC (role_id = 6)

| Modul | View Utama | Route Prefix | Controller Utama |
|-------|-----------|--------------|-----------------|
| Jurnal Mentor | `jurnal/sekolah/*` | `/sekolah/mentor-notes` | `SekolahMentorNoteController` |
| Absensi | `attendances/sekolah/*` | `/sekolah/attendances` | `SekolahAttendanceController` |
| Silabus | `sekolah/silabus/*` | `/sekolah/silabus` | `Sekolah\SilabusController` |
| Laporan Nilai | Redirect ke `sekolah.reports.nilai.index` | `/sekolah/reports/nilai` | `Sekolah\ReportController` |
| E-Raport | `sekolah/eraport/*` | `/sekolah/eraport` | `School\EraportSchoolController` |
| Infografis | `admin/infografis` (shared) | `/sekolah/infografis` | `Sekolah\InfografisController` |
| Dokumen | — | `/sekolah/documents` | `SchoolDocumentController` |

### 🟠 Karyawan (role_id = 4)

| Modul | View Utama | Route Prefix | Controller Utama |
|-------|-----------|--------------|-----------------|
| Kursus (APD) | `courses/*` (shared) | `/karyawan/kursus` | `CourseController` |
| Kegiatan (APD) | `activities/*` (shared) | `/karyawan/activities` | `ActivityController` |
| Project | `projects/karyawan/*` | `/karyawan/projects` | `ProjectController` |
| FAQ (MRC) | `admin/faq/*` (shared) | `/karyawan/faq` | `FaqController` |
| Helpdesk (Help Desk) | — | `/helpdesk` | `HelpdeskTicketController` |

---

## 6.42 Catatan Teknis View

| Keterangan | Detail |
|------------|--------|
| **Template Engine** | Laravel Blade (`*.blade.php`) |
| **Layout Inheritance** | Menggunakan `@extends` dan `@section` / `@yield` |
| **Komponen** | Blade Components di `resources/views/components/` |
| **Partial Views** | Folder `partials/` dalam beberapa modul (nav-tabs, form sections) |
| **PDF Rendering** | View blade di-render ke PDF menggunakan DomPDF / Browsershot (e-raport, rekap nilai, infografis) |
| **Excel Export** | View blade dipakai sebagai template via Maatwebsite Excel (`exports/course-scores.blade.php`, `mentor/scores/recap-excel.blade.php`) |
| **Email Template** | View di `emails/` digunakan oleh Laravel Notification/Mail (`reset_password`, `verify-email`) |
| **Shared Views** | Beberapa view digunakan bersama oleh multi-role (misal: `courses/create`, `activities/index`) dengan kondisi yang dibedakan via `auth()->user()->role_id` |
| **Pagination** | Custom pagination via `resources/views/pagination/custom.blade.php` — dipanggil di `AppServiceProvider` dengan `Paginator::defaultView()` |
