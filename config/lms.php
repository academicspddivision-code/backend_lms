<?php

return [
    /*
    | When true, the normal Blade login (/login) sends Peserta, Mentor and
    | Sekolah users to the React dashboard (/app/dashboard) instead of their
    | Blade dashboards (also /peserta|mentor|sekolah/dashboard redirect there;
    | add ?legacy=1 to open the old one). Admin and Karyawan are not affected.
    | Set LMS_SPA_DEFAULT=false to go back to the old Blade dashboards.
    */
    'spa_default' => (bool) env('LMS_SPA_DEFAULT', true),

    // Domain yang dibuka pengguna bila SPA di-host terpisah (mis. https://lms-anda.vercel.app).
    // Dipakai untuk tautan reset password di email; kosong = domain backend ini.
    'frontend_url' => rtrim((string) env('LMS_FRONTEND_URL', ''), '/'),

    // Sertifikat & rapor PDF
    'nama_lembaga' => env('LMS_NAMA_LEMBAGA', 'Anagata Academy'),
    'sertifikat_prefix' => env('LMS_SERTIFIKAT_PREFIX', 'CERT'),
    // Alamat halaman verifikasi pada QR; kosong = /app/verifikasi-sertifikat di domain aplikasi ini
    'verify_url' => env('LMS_VERIFY_URL'),

    // true = siswa yang ditambahkan PIC Sekolah langsung terdaftar; false = menunggu persetujuan Admin
    'pic_auto_enroll' => (bool) env('LMS_PIC_AUTO_ENROLL', false),

    // Batas indikator kelayakan rapor & sertifikat (hanya peringatan untuk admin, tidak memblokir)
    'min_kehadiran' => (float) env('LMS_MIN_KEHADIRAN', 75),
    'min_nilai' => (float) env('LMS_MIN_NILAI', 70),
];
