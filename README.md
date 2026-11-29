# SIAK — Sistem Informasi Absensi Karyawan Multi-Departemen

Aplikasi web absensi karyawan untuk 6 departemen (QA, Produksi, PPIC, GA, MTE, HR). Dibangun dengan PHP native (PDO), MySQL, Bootstrap 5, Chart.js, dan dapat dijalankan langsung di **Laragon**.

---

## 1. Fitur

| Fitur | Admin | Kepala Departemen | Karyawan |
|---|:---:|:---:|:---:|
| Login & logout | ✔ | ✔ | ✔ |
| Dashboard (kartu statistik + grafik Chart.js) | Semua departemen | Departemennya | Pribadi |
| Absen masuk & pulang | – | ✔ | ✔ |
| Pengajuan Izin / Sakit | – | ✔ | ✔ |
| Riwayat absensi (search, filter, sort, pagination) | Semua + CRUD | Departemennya | Milik sendiri |
| Rekap kehadiran bulanan | ✔ | Departemennya | – |
| Laporan absensi | ✔ | Departemennya | – |
| Export Excel (.xlsx) / PDF / CSV | ✔ | ✔ | ✔ (data sendiri) |
| CRUD karyawan (+ akun login) | ✔ | Lihat saja | – |
| CRUD departemen, jabatan, jadwal kerja | ✔ | – | – |
| Profil & ganti password | ✔ | ✔ | ✔ |

**Aturan absensi**

- Jam kerja **08:00–17:00**, toleransi keterlambatan **15 menit** (dapat diubah di menu *Jadwal Kerja*).
- Masuk sampai pukul 08:15 → **Hadir**. Masuk setelah 08:15 → **Terlambat**, dan keterlambatan dihitung dalam menit sejak 08:00.
- **Izin** dan **Sakit** diajukan karyawan dengan keterangan, untuk hari ini sampai 14 hari ke depan.
- **Alpha** diberikan otomatis kepada karyawan aktif yang tidak memiliki catatan absensi pada hari kerja. Penandaan berjalan untuk 7 hari ke belakang setiap kali dashboard dibuka. Admin juga bisa menjalankannya manual lewat *Riwayat Absensi → Tandai Alpha*.
- Absen pulang sebelum 17:00 diminta konfirmasi, lalu catatan "Pulang sebelum jam kerja berakhir" ditambahkan.

**Dashboard admin** menampilkan Total Karyawan, Total Departemen, Hadir Hari Ini, Terlambat, Izin, Sakit, dan Alpha. Ada juga grafik batang bertumpuk kehadiran per departemen (hari ini / 30 hari), grafik garis absensi 7 hari terakhir, dan tabel absensi hari ini.

---

## 2. Teknologi

- PHP 8.0+ (PDO MySQL), MySQL 5.7+/8.0 atau MariaDB
- Bootstrap 5.3, Bootstrap Icons, font Inter (Google Fonts)
- Chart.js 4 (grafik), SweetAlert2 (dialog konfirmasi), Toast Bootstrap (notifikasi)
- SheetJS (export .xlsx) dan jsPDF + AutoTable (export PDF)

> Library front-end dimuat dari CDN, sehingga komputer perlu terhubung ke internet saat aplikasi dibuka. Export CSV tetap berjalan tanpa internet karena dibuat di server.

---

## 3. Struktur Folder

```
absensi-karyawan/
├── index.php              # Redirect ke login / dashboard
├── login.php              # Halaman login
├── logout.php
├── dashboard.php          # Dashboard per role + grafik Chart.js
├── attendance.php         # Absen masuk/pulang + pengajuan izin/sakit
├── history.php            # Riwayat absensi (admin: tambah/edit/hapus, tandai Alpha)
├── recap.php              # Rekap kehadiran bulanan per karyawan
├── reports.php            # Laporan absensi + ringkasan per departemen + unduhan
├── export.php             # Endpoint data export (JSON untuk Excel/PDF, CSV langsung)
├── employees.php          # CRUD karyawan & akun login
├── departments.php        # CRUD departemen
├── positions.php          # CRUD jabatan
├── schedules.php          # CRUD jadwal kerja
├── profile.php            # Profil & ganti password
├── config/
│   └── config.php         # Pengaturan database & aplikasi
├── includes/
│   ├── auth.php           # Bootstrap: session, header keamanan, role-based access
│   ├── db.php             # Koneksi PDO + helper prepared statement
│   ├── functions.php      # Escape XSS, CSRF, flash, status absensi, pagination, sorting
│   ├── attendance_filter.php  # Filter & query bersama (riwayat/laporan/rekap/export)
│   ├── header.php         # Layout: head, sidebar, topbar, notifikasi
│   └── footer.php         # Layout: toast, script
├── assets/
│   ├── css/style.css
│   └── js/
│       ├── app.js         # Jam berjalan, sidebar mobile, modal edit, konfirmasi
│       └── export.js      # Pembuat file Excel & PDF
├── database/
│   └── db_absensi_karyawan.sql   # Struktur tabel + data dummy
└── docs/
    ├── erd.png / erd.svg  # Diagram ERD
    └── erd.dot            # Sumber ERD (Graphviz)
```

---

## 4. Database & ERD

Database: **`db_absensi_karyawan`** dengan 6 tabel utama:

| Tabel | Keterangan | Relasi |
|---|---|---|
| `departments` | Data departemen (kode unik) | 1 departemen → N karyawan |
| `positions` | Data jabatan + level | 1 jabatan → N karyawan |
| `work_schedules` | Jam masuk/pulang, toleransi, hari kerja | 1 jadwal → N karyawan |
| `employees` | Data karyawan (NIK unik) | FK ke departments, positions, work_schedules |
| `users` | Akun login (password bcrypt, role) | FK `employee_id` → employees (1 : 0..1), NULL untuk admin |
| `attendance` | Catatan absensi harian | FK `employee_id` → employees, UNIQUE (`employee_id`, `date`) |

Aturan foreign key:

- `employees` → departments/positions/schedules memakai **ON DELETE RESTRICT**, sehingga departemen, jabatan, atau jadwal yang masih dipakai tidak bisa dihapus.
- `users` dan `attendance` → employees memakai **ON DELETE CASCADE**, sehingga akun dan riwayat absensi ikut terhapus bersama karyawannya.

![ERD](docs/erd.png)

```mermaid
erDiagram
    departments    ||--o{ employees  : "memiliki"
    positions      ||--o{ employees  : "menjabat"
    work_schedules ||--o{ employees  : "mengikuti"
    employees      ||--o| users      : "punya akun"
    employees      ||--o{ attendance : "mencatat"

    departments {
        int id PK
        varchar code UK
        varchar name
        varchar description
    }
    positions {
        int id PK
        varchar name UK
        tinyint level
        varchar description
    }
    work_schedules {
        int id PK
        varchar name
        time start_time
        time end_time
        smallint late_tolerance
        varchar work_days
    }
    employees {
        int id PK
        varchar nik UK
        varchar name
        enum gender
        varchar email UK
        int department_id FK
        int position_id FK
        int schedule_id FK
        date join_date
        enum status
    }
    users {
        int id PK
        int employee_id FK
        varchar username UK
        varchar password
        enum role
        datetime last_login
    }
    attendance {
        int id PK
        int employee_id FK
        date date
        time check_in
        time check_out
        enum status
        smallint late_minutes
        varchar note
    }
```

**Data dummy:** 6 departemen, 7 jabatan, 2 jadwal kerja, 24 karyawan (6 kepala + 18 staf/operator), 1 admin, dan sekitar 550 catatan absensi selama 1 bulan. Tanggal absensi dibuat **relatif terhadap tanggal impor** (30 hari ke belakang sampai hari ini), sehingga dashboard dan grafik langsung terisi kapan pun database diimpor. Baris hanya dibuat untuk hari kerja sesuai jadwal masing-masing karyawan.

---

## 5. Akun Login Dummy

| Role | Username | Password | Departemen |
|---|---|---|---|
| Admin | `admin` | `admin123` | – |
| Kepala Departemen | `kepala.qa` | `kepala123` | QA |
| Kepala Departemen | `kepala.produksi` | `kepala123` | Produksi |
| Kepala Departemen | `kepala.ppic` | `kepala123` | PPIC |
| Kepala Departemen | `kepala.ga` | `kepala123` | GA |
| Kepala Departemen | `kepala.mte` | `kepala123` | MTE |
| Kepala Departemen | `kepala.hr` | `kepala123` | HR |
| Karyawan | `budi.santoso` | `karyawan123` | Produksi |

Akun karyawan lainnya juga memakai password `karyawan123`:

- **QA:** `dimas.pratama`, `sari.wulandari`, `fajar.nugroho`
- **Produksi:** `budi.santoso`, `agus.setiawan`, `wahyu.hidayat`, `rizky.ramadhan`
- **PPIC:** `yoga.permana`, `putri.lestari`, `arief.budiman`
- **GA:** `dewi.rahmawati`, `joko.susilo`
- **MTE:** `andi.saputra`, `eko.kurniawan`, `galih.firmansyah`
- **HR:** `nadia.paramitha`, `ilham.maulana`, `citra.ayuningtyas`

---

## 6. Panduan Instalasi di Laragon

1. **Pasang & jalankan Laragon.** Unduh dari laragon.org (edisi Full sudah berisi Apache, PHP, dan MySQL). Buka Laragon lalu klik **Start All**.
2. **Salin folder proyek.** Ekstrak ZIP, lalu salin folder `absensi-karyawan` ke `C:\laragon\www\`, sehingga menjadi `C:\laragon\www\absensi-karyawan`.
3. **Impor database.** Klik tombol **Database** di Laragon (membuka HeidiSQL), atau buka phpMyAdmin di `http://localhost/phpmyadmin`.
   - HeidiSQL: hubungkan ke sesi MySQL (user `root`, password kosong), lalu buka menu **File → Run SQL file…**, pilih `database/db_absensi_karyawan.sql`, dan jalankan.
   - phpMyAdmin: buka tab **Import**, pilih file `db_absensi_karyawan.sql`, lalu klik **Go**.

   Script akan membuat database `db_absensi_karyawan` beserta seluruh tabel dan datanya sendiri.
4. **Periksa konfigurasi.** Buka `config/config.php`. Pengaturan bawaan sudah cocok dengan Laragon (`root` tanpa password). Ubah `DB_USER`/`DB_PASS` jika MySQL Anda memakai password.
5. **Buka aplikasi.**
   - `http://localhost/absensi-karyawan`, atau
   - `http://absensi-karyawan.test` (fitur *Auto Virtual Hosts* Laragon; klik **Reload** jika belum muncul).
6. **Login** memakai salah satu akun di atas.

**Pengaturan tambahan (opsional)**

- `ALLOW_NON_WORKDAY` di `config/config.php` bernilai `true` agar absen tetap bisa dicoba pada Sabtu/Minggu saat demo. Set ke `false` untuk perilaku produksi.
- Zona waktu memakai `Asia/Jakarta` (WIB). Ubah `APP_TIMEZONE` jika perlu.

**Pemecahan masalah**

- *"Koneksi database gagal"*: pastikan MySQL di Laragon berjalan dan database sudah diimpor.
- *Grafik atau export Excel/PDF tidak muncul*: periksa koneksi internet, karena library dimuat dari CDN. Gunakan unduhan CSV di menu Laporan sebagai alternatif.
- *Error `FIND_IN_SET`/`WEEKDAY` saat impor*: pastikan Anda memakai MySQL/MariaDB, bukan DBMS lain.

---

## 7. Keamanan yang Diterapkan

| Aspek | Implementasi |
|---|---|
| Password hashing | `password_hash()` (bcrypt) dan `password_verify()`, dengan rehash otomatis |
| Session authentication | Cookie `HttpOnly` + `SameSite=Lax`, `session_regenerate_id()` saat login, timeout 2 jam tidak aktif |
| Role-based access | `require_role()` di setiap halaman. Data kepala departemen dibatasi ke departemennya di level query, dan karyawan hanya ke datanya sendiri |
| SQL Injection | Semua query memakai **PDO prepared statement** (`ATTR_EMULATE_PREPARES=false`). Kolom sorting memakai whitelist, dan LIMIT/OFFSET di-cast ke integer |
| XSS | Semua output melewati `e()` (`htmlspecialchars` ENT_QUOTES), dan JSON di dalam `<script>` memakai `JSON_HEX_TAG` |
| CSRF | Token acak per sesi pada setiap form POST, dicek dengan `hash_equals` |
| Validasi input | Validasi sisi server (format NIK, email, tanggal, jam, panjang teks, data unik) dan sisi klien (HTML5 + Bootstrap validation) |
| Lain-lain | Pembatasan percobaan login (5× gagal → kunci 5 menit), header `X-Frame-Options` & `nosniff`, redirect hanya ke halaman internal, pencegahan formula injection pada CSV |
