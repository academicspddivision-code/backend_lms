# Deploy ke cPanel (shared hosting, tanpa SSH)

Laravel melayani semuanya dari satu domain: API (`/api/v1`), halaman Blade, dan React SPA (`/app`).

## 1. Buat zip di laptop

```
cd ruang_anagata
powershell -ExecutionPolicy Bypass -File deploy\build-cpanel.ps1
```

Hasilnya `deploy\out\lms-cpanel.zip`. Script ini:
- mem-build React SPA dari repo `RedesignLMS` (folder induk) ke `public/spa`,
- menyalin proyek tanpa `.git`, `node_modules`, `.env`, log, cache, dan file Docker,
- menjalankan `composer install --no-dev` di folder salinan (`vendor` lokal tidak berubah).

## 2. PHP di cPanel

Buka **Select PHP Version** / **MultiPHP Manager**, pilih **PHP 8.2 atau lebih baru**, lalu aktifkan ekstensi:
`pdo_mysql`, `mbstring`, `gd`, `zip`, `intl`, `fileinfo`, `bcmath`, `exif`, `xml`, `dom`, `curl`, `openssl`.

## 3. Database

1. **MySQL Databases**: buat database dan user, lalu tambahkan user ke database dengan *ALL PRIVILEGES*.
2. **phpMyAdmin**: pilih database tersebut → **Import** → upload file `.sql` hasil export database lokal.
   Tabel ikut ter-import, jadi `php artisan migrate` tidak perlu dijalankan.

## 4. Upload

**File Manager** → `public_html` → **Upload** `lms-cpanel.zip` → klik kanan → **Extract**.
Isinya harus langsung berada di `public_html` (ada `public_html/.htaccess`, `public_html/artisan`, `public_html/public/`),
bukan `public_html/lms-cpanel/...`. Setelah itu hapus file zip-nya.

> Kalau upload ditolak karena ukuran file, atau ekstrak berhenti di tengah (batas inode), tanyakan batasnya ke hosting.

## 5. File `.env`

Di `public_html`, klik **+ File** → beri nama `.env` → isi seperti ini:

```
APP_NAME="LMS"
APP_ENV=production
APP_KEY=base64:GANTI        # dari: php artisan key:generate --show
APP_DEBUG=false
APP_URL=https://domainmu.com

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=namacpanel_namadb
DB_USERNAME=namacpanel_user
DB_PASSWORD=GANTI

SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
LOG_CHANNEL=single
LOG_LEVEL=error
MAIL_MAILER=log
LMS_SPA_DEFAULT=true
```

`.env` tidak bisa diakses dari browser: `.htaccess` di root memblokirnya (403).

## 6. Permission

Klik kanan folder `storage` dan `bootstrap/cache` → **Change Permissions** → `755`
(pakai `775` kalau masih muncul error "Permission denied" di log).

## 7. SSL

**SSL/TLS Status** → **Run AutoSSL**. Mode production memaksa semua link memakai `https`,
jadi SSL harus sudah aktif sebelum situs dibuka.

## 8. Perintah artisan tanpa SSH (opsional)

Lewat **Cron Jobs**: buat satu cron "Once Per Minute", tunggu sampai jalan, lalu **hapus lagi**:

```
cd /home/USERNAMECPANEL/public_html && php artisan storage:link && php artisan config:cache
```

`storage:link` hanya diperlukan kalau ada fitur yang menyimpan file lewat disk `public`.
Kalau hosting melarang symlink, folder `public/storage` sudah ada sebagai folder biasa di zip.

## Cek setelah deploy

- `https://domainmu.com/up` → harus muncul halaman "Application up"
- `https://domainmu.com/app` → React SPA
- `https://domainmu.com/.env` → harus **403 Forbidden**
- Kalau error 500: lihat `storage/logs/laravel.log` di File Manager
  (untuk sementara bisa set `APP_DEBUG=true`, lalu kembalikan ke `false`).

## Update berikutnya

Jalankan script lagi, upload zip baru, lalu extract dan timpa file lama.
`.env` dan `storage/` di server tidak tertimpa, karena keduanya tidak ada di zip
(kecuali `storage/app/public/uploads` dari laptop, yang ikut ditimpa).
