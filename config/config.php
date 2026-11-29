<?php
/**
 * Konfigurasi aplikasi Sistem Informasi Absensi Karyawan
 * Sesuaikan bagian DATABASE dengan pengaturan MySQL di Laragon Anda.
 */

// ---------- DATABASE ----------
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'db_absensi_karyawan');
define('DB_USER', 'root');
define('DB_PASS', '');          // Laragon default: root tanpa password

// ---------- APLIKASI ----------
define('APP_NAME', 'SIAK');
define('APP_FULLNAME', 'Sistem Informasi Absensi Karyawan');
define('COMPANY_NAME', 'PT Pelita Bangsa Indonesia');
define('APP_TIMEZONE', 'Asia/Jakarta');

// Izinkan absen di hari libur (Sabtu/Minggu) — berguna saat demo/presentasi.
// Set ke false agar absen hanya bisa dilakukan pada hari kerja sesuai jadwal.
define('ALLOW_NON_WORKDAY', true);

// Sesi otomatis berakhir setelah tidak aktif (detik)
define('SESSION_TIMEOUT', 60 * 60 * 2);

date_default_timezone_set(APP_TIMEZONE);

// File opsional untuk override lokal (tidak wajib ada)
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}
