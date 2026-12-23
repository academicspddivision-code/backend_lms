# Modul admin: pertemuan, absensi, rapor, sertifikat

Semua endpoint di bawah `/api/v1`, memakai sesi login + token CSRF. Data yang salah dijawab `422`, belum login `401`, role salah `403`.
Halaman admin ada di `/app/admin/...`.

## Migrasi

Semua migrasi hanya menambah tabel/kolom. Data lama tidak diubah atau dihapus.

| File | Isi |
| --- | --- |
| `2026_12_23_100000_create_course_sessions_table` | Rincian per pertemuan (1 baris per `meetings`) |
| `2026_12_23_100100_add_catatan_to_attendances_table` | `attendances.catatan` |
| `2026_12_23_100200_add_manual_columns_to_eraport_entries_table` | `eraport_entries.manual_at`, `manual_by` |
| `2026_12_23_100300_add_issue_columns_to_certificates_table` | Kolom terbit/cabut di `certificates`, tabel `certificate_counters` |

Jalankan **satu per satu dengan `--path`**, setelah backup database:

```bash
php artisan migrate --force --path=database/migrations/2026_12_23_100000_create_course_sessions_table.php
php artisan migrate --force --path=database/migrations/2026_12_23_100100_add_catatan_to_attendances_table.php
php artisan migrate --force --path=database/migrations/2026_12_23_100200_add_manual_columns_to_eraport_entries_table.php
php artisan migrate --force --path=database/migrations/2026_12_23_100300_add_issue_columns_to_certificates_table.php
```

`php artisan migrate` tanpa `--path` berhenti dengan "table already exists" pada database hasil impor `u742748395_lms_asn.sql`,
karena migrasi lama di dump itu tidak tercatat. `scripts/00-laravel-deploy.sh` memakai perintah tanpa `--path`.

Jangan jalankan `migrate:fresh`, `db:wipe`, atau **`php artisan test` / `phpunit`** pada database berisi data: `tests/TestCase.php`
memakai `RefreshDatabase`, dan `phpunit.xml` tidak menunjuk database terpisah, jadi database di `.env` akan dikosongkan.

## Pertemuan (admin; mentor, siswa, sekolah hanya membaca)

| Metode | Alamat | Keterangan |
| --- | --- | --- |
| GET, POST | `/admin/kursus/{course}/pertemuan` | Daftar, tambah |
| PUT, DELETE | `/admin/kursus/{course}/pertemuan/{id}` | Ubah, hapus (ditolak bila sudah ada absensi, nilai, catatan, tugas, atau materi) |
| POST | `/admin/kursus/{course}/pertemuan/bulk` | Buat beberapa sekaligus |
| PUT | `/admin/kursus/{course}/pertemuan/reorder` | Ubah urutan |
| POST | `/admin/pertemuan/lampiran` | Unggah lampiran |
| GET | `/mentor/kelas/{course}/pertemuan`, `/peserta/kursus/{course}/pertemuan`, `/sekolah/kursus/{course}/pertemuan` | Catatan mentor hanya untuk admin dan mentor |

## Absensi

| Metode | Alamat | Role | Keterangan |
| --- | --- | --- | --- |
| POST | `/mentor/absen-kursus` | mentor | Kehadiran mengajar. Hadir wajib foto + lokasi. `catatan` opsional |
| POST | `/mentor/kelas/{course}/absensi` | mentor | Absensi siswa: `meeting_id`, `status{userId}`, `catatan{userId}` |
| GET | `/peserta/absen-hari-ini` | siswa | Pilihan per pertemuan hari ini |
| POST | `/peserta/absen` | siswa | `course_id`+`meeting_id` atau `activity_id`, `status`, `catatan`, `photo_capture` |
| GET | `/admin/rekap-absensi` | admin | Filter: `course_id, meeting_id, dari, sampai, status, peran, jenis, sekolah_id, q, page` |
| GET | `/admin/rekap-absensi/export` | admin | CSV dengan filter yang sama |
| GET | `/admin/rekap-absensi/kelayakan?course_id=` | admin | Kehadiran, nilai, status rapor dan sertifikat per siswa |

CSV: UTF-8 dengan BOM, pemisah `;`, sel yang diawali `= + - @` diberi awalan `'`. Persentase = Hadir / semua absensi yang tercatat.

## Rapor (tabel `eraport_*`)

| Metode | Alamat | Keterangan |
| --- | --- | --- |
| GET, POST | `/admin/eraport/batch` | Daftar (filter `course_id, kelas_id, semester_id, status, q`), buat |
| GET | `/admin/eraport/batch/{id}` | Ringkasan dan entri |
| POST | `/admin/eraport/batch/{id}/validasi`, `/publish`, `/reopen` | `publish` menerima `abaikan_absensi=true` |
| GET, PUT | `/admin/eraport/batch/{id}/entry/{entry}` | Lihat, ubah nilai komponen, kehadiran, catatan akhir |
| POST | `/admin/eraport/batch/{id}/entry/{entry}/otomatis` | Kembali ke rekap otomatis |
| GET | `/admin/eraport/batch/{id}/entry/{entry}/preview`, `/pdf` | Pratinjau (tidak menyimpan), unduh setelah terbit |
| GET | `/admin/eraport/batch/{id}/export`, `/zip` | CSV, ZIP PDF |

- Nilai atau kehadiran yang diubah manual (admin atau mentor) tidak ditimpa oleh `validasi` dan `publish`.
- Peserta tanpa nilai memblokir penerbitan. Absensi yang belum lengkap hanya perlu konfirmasi.
- `reopen` menarik rapor dari siswa dan sekolah. Nomor dan tautan verifikasi dipakai lagi saat terbit ulang.
- Latar PDF diambil dari `storage/app/public/eraport/templates/page-003.jpg`. Tanpa file itu, PDF memakai sisi berwarna polos.

## Sertifikat (tabel `certificates`)

| Metode | Alamat | Keterangan |
| --- | --- | --- |
| GET | `/admin/sertifikat` | Filter `course_id, activities_id, status=berlaku\|draf\|dicabut, sumber=sistem\|manual, q` |
| GET | `/admin/sertifikat/opsi`, `/kandidat`, `/contoh` | Pilihan, peserta + kelayakan, contoh PDF |
| POST | `/admin/sertifikat/terbitkan` | `course_id` atau `activities_id`, `user_ids[]`, `tanggal_terbit`, `penandatangan`, `jabatan_penandatangan`, `judul` |
| PUT | `/admin/sertifikat/{id}` | Ubah isi cetak |
| POST | `/admin/sertifikat/{id}/cabut`, `/terbit-ulang` | Cabut (alasan wajib), ganti dengan nomor baru |
| GET | `/admin/sertifikat/{id}/file` | PDF, `?download=1` untuk mengunduh |
| GET | `/sertifikat/verify/{token}` | **Publik**, dipakai halaman `/app/verifikasi-sertifikat?token=` |

- Nomor `CERT/{tahun}/{urut}` diambil dari `certificate_counters` dengan penguncian baris, jadi tidak ganda saat diterbitkan bersamaan.
- Satu siswa hanya punya satu sertifikat berlaku per kursus/kegiatan. Yang sudah punya dilewati.
- Sertifikat lama (`sumber = manual`) tetap ada di tab Unggahan manual.

## Pengaturan `.env` (opsional)

| Kunci | Bawaan | Fungsi |
| --- | --- | --- |
| `LMS_MIN_KEHADIRAN`, `LMS_MIN_NILAI` | 75, 70 | Batas indikator kelayakan. Hanya peringatan, tidak memblokir |
| `LMS_NAMA_LEMBAGA` | Anagata Academy | Nama pada PDF |
| `LMS_SERTIFIKAT_PREFIX` | CERT | Awalan nomor |
| `LMS_VERIFY_URL` | `/app/verifikasi-sertifikat` di domain aplikasi | Alamat pada QR. Isi bila SPA berada di domain lain |
