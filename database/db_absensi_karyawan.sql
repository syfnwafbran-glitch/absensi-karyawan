-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 29 Nov 2026 pada 13.41
-- Versi server: 10.11.16-MariaDB
-- Versi PHP: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Basis data: `db_absensi_karyawan`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `attendance`
--

CREATE TABLE `attendance` (
  `id` int(10) UNSIGNED NOT NULL,
  `employee_id` int(10) UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `check_in` time DEFAULT NULL,
  `check_out` time DEFAULT NULL,
  `status` enum('Hadir','Terlambat','Izin','Sakit','Alpha') NOT NULL,
  `late_minutes` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `note` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `attendance`
--

INSERT INTO `attendance` (`id`, `employee_id`, `date`, `check_in`, `check_out`, `status`, `late_minutes`, `note`, `created_at`, `updated_at`) VALUES
(729, 25, '2026-11-01', '15:30:24', '15:30:42', 'Terlambat', 450, 'Pulang sebelum jam kerja berakhir', '2026-11-01 15:30:24', '2026-11-01 15:30:42'),
(730, 25, '2026-11-03', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-04 20:09:16', '2026-11-04 20:09:16'),
(731, 26, '2026-11-03', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-04 20:09:16', '2026-11-04 20:09:16'),
(732, 27, '2026-11-03', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-04 20:09:16', '2026-11-04 20:09:16'),
(733, 28, '2026-11-03', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-04 20:09:16', '2026-11-04 20:09:16'),
(737, 25, '2026-11-02', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-04 20:09:16', '2026-11-04 20:09:16'),
(738, 26, '2026-11-02', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-04 20:09:16', '2026-11-04 20:09:16'),
(739, 27, '2026-11-02', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-04 20:09:16', '2026-11-04 20:09:16'),
(740, 28, '2026-11-02', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-04 20:09:16', '2026-11-04 20:09:16'),
(741, 25, '2026-11-05', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-06 19:49:43', '2026-11-06 19:49:43'),
(742, 26, '2026-11-05', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-06 19:49:43', '2026-11-06 19:49:43'),
(743, 27, '2026-11-05', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-06 19:49:43', '2026-11-06 19:49:43'),
(744, 28, '2026-11-05', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-06 19:49:43', '2026-11-06 19:49:43'),
(748, 25, '2026-11-04', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-06 19:49:43', '2026-11-06 19:49:43'),
(749, 26, '2026-11-04', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-06 19:49:43', '2026-11-06 19:49:43'),
(750, 27, '2026-11-04', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-06 19:49:43', '2026-11-06 19:49:43'),
(751, 28, '2026-11-04', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-06 19:49:43', '2026-11-06 19:49:43'),
(752, 25, '2026-11-06', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-08 10:52:23', '2026-11-08 10:52:23'),
(753, 26, '2026-11-06', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-08 10:52:23', '2026-11-08 10:52:23'),
(754, 27, '2026-11-06', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-08 10:52:23', '2026-11-08 10:52:23'),
(755, 28, '2026-11-06', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-08 10:52:23', '2026-11-08 10:52:23'),
(756, 25, '2026-11-08', '17:09:46', '18:45:04', 'Terlambat', 579, NULL, '2026-11-08 17:09:46', '2026-11-08 18:45:04'),
(757, 26, '2026-11-08', '18:41:15', '18:41:23', 'Terlambat', 641, NULL, '2026-11-08 18:41:15', '2026-11-08 18:41:23'),
(758, 28, '2026-11-08', '18:43:42', '18:43:47', 'Terlambat', 643, NULL, '2026-11-08 18:43:42', '2026-11-08 18:43:47'),
(759, 26, '2026-11-09', NULL, NULL, 'Izin', 0, 'Sunat', '2026-11-08 18:47:18', '2026-11-08 18:47:18'),
(760, 25, '2026-11-09', NULL, NULL, 'Izin', 0, 'Ada acara keluarga', '2026-11-08 18:49:05', '2026-11-08 18:49:05'),
(761, 25, '2026-11-18', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-19 19:35:40', '2026-11-19 19:35:40'),
(762, 26, '2026-11-18', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-19 19:35:40', '2026-11-19 19:35:40'),
(763, 27, '2026-11-18', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-19 19:35:40', '2026-11-19 19:35:40'),
(764, 28, '2026-11-18', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-19 19:35:40', '2026-11-19 19:35:40'),
(768, 25, '2026-11-17', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-19 19:35:40', '2026-11-19 19:35:40'),
(769, 26, '2026-11-17', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-19 19:35:40', '2026-11-19 19:35:40'),
(770, 27, '2026-11-17', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-19 19:35:40', '2026-11-19 19:35:40'),
(771, 28, '2026-11-17', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-19 19:35:40', '2026-11-19 19:35:40'),
(775, 25, '2026-11-16', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-19 19:35:40', '2026-11-19 19:35:40'),
(776, 26, '2026-11-16', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-19 19:35:40', '2026-11-19 19:35:40'),
(777, 27, '2026-11-16', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-19 19:35:40', '2026-11-19 19:35:40'),
(778, 28, '2026-11-16', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-19 19:35:40', '2026-11-19 19:35:40'),
(782, 25, '2026-11-13', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-19 19:35:40', '2026-11-19 19:35:40'),
(783, 26, '2026-11-13', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-19 19:35:40', '2026-11-19 19:35:40'),
(784, 27, '2026-11-13', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-19 19:35:40', '2026-11-19 19:35:40'),
(785, 28, '2026-11-13', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-19 19:35:40', '2026-11-19 19:35:40'),
(789, 25, '2026-11-12', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-19 19:35:40', '2026-11-19 19:35:40'),
(790, 26, '2026-11-12', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-19 19:35:40', '2026-11-19 19:35:40'),
(791, 27, '2026-11-12', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-19 19:35:40', '2026-11-19 19:35:40'),
(792, 28, '2026-11-12', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-19 19:35:40', '2026-11-19 19:35:40'),
(793, 25, '2026-11-27', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-29 19:02:45', '2026-11-29 19:02:45'),
(794, 26, '2026-11-27', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-29 19:02:45', '2026-11-29 19:02:45'),
(795, 27, '2026-11-27', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-29 19:02:45', '2026-11-29 19:02:45'),
(796, 28, '2026-11-27', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-29 19:02:45', '2026-11-29 19:02:45'),
(800, 25, '2026-11-26', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-29 19:02:45', '2026-11-29 19:02:45'),
(801, 26, '2026-11-26', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-29 19:02:45', '2026-11-29 19:02:45'),
(802, 27, '2026-11-26', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-29 19:02:45', '2026-11-29 19:02:45'),
(803, 28, '2026-11-26', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-29 19:02:45', '2026-11-29 19:02:45'),
(807, 25, '2026-11-25', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-29 19:02:45', '2026-11-29 19:02:45'),
(808, 26, '2026-11-25', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-29 19:02:45', '2026-11-29 19:02:45'),
(809, 27, '2026-11-25', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-29 19:02:45', '2026-11-29 19:02:45'),
(810, 28, '2026-11-25', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-29 19:02:45', '2026-11-29 19:02:45'),
(814, 25, '2026-11-24', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-29 19:02:45', '2026-11-29 19:02:45'),
(815, 26, '2026-11-24', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-29 19:02:45', '2026-11-29 19:02:45'),
(816, 27, '2026-11-24', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-29 19:02:45', '2026-11-29 19:02:45'),
(817, 28, '2026-11-24', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-29 19:02:45', '2026-11-29 19:02:45'),
(821, 25, '2026-11-23', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-29 19:02:45', '2026-11-29 19:02:45'),
(822, 26, '2026-11-23', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-29 19:02:45', '2026-11-29 19:02:45'),
(823, 27, '2026-11-23', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-29 19:02:45', '2026-11-29 19:02:45'),
(824, 28, '2026-11-23', NULL, NULL, 'Alpha', 0, 'Tidak hadir tanpa keterangan (otomatis)', '2026-11-29 19:02:45', '2026-11-29 19:02:45');

-- --------------------------------------------------------

--
-- Struktur dari tabel `departments`
--

CREATE TABLE `departments` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(10) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `departments`
--

INSERT INTO `departments` (`id`, `code`, `name`, `description`, `created_at`, `updated_at`) VALUES
(1, 'QA', 'Quality Assurance', 'Menjamin mutu produk melalui inspeksi incoming, in-process, dan final.', '2026-10-30 20:00:05', NULL),
(2, 'PROD', 'Produksi', 'Menjalankan proses manufaktur sesuai rencana produksi harian.', '2026-10-30 20:00:05', NULL),
(3, 'PPIC', 'Production Planning and Inventory Control', 'Merencanakan jadwal produksi serta mengendalikan stok material dan barang jadi.', '2026-10-30 20:00:05', NULL),
(4, 'GA', 'General Affairs', 'Mengelola fasilitas, aset, kebersihan, keamanan, dan kebutuhan umum perusahaan.', '2026-10-30 20:00:05', NULL),
(5, 'MTE', 'Manufacturing/Mechanical/Technical Engineering', 'Perawatan mesin, perbaikan, dan pengembangan proses teknik manufaktur.', '2026-10-30 20:00:05', NULL),
(6, 'HR', 'Human Resources', 'Rekrutmen, administrasi kepegawaian, penggajian, dan pengembangan SDM.', '2026-10-30 20:00:05', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `employees`
--

CREATE TABLE `employees` (
  `id` int(10) UNSIGNED NOT NULL,
  `nik` varchar(20) NOT NULL,
  `name` varchar(100) NOT NULL,
  `gender` enum('L','P') NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `department_id` int(10) UNSIGNED NOT NULL,
  `position_id` int(10) UNSIGNED NOT NULL,
  `schedule_id` int(10) UNSIGNED NOT NULL,
  `join_date` date NOT NULL,
  `status` enum('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `employees`
--

INSERT INTO `employees` (`id`, `nik`, `name`, `gender`, `email`, `phone`, `address`, `department_id`, `position_id`, `schedule_id`, `join_date`, `status`, `created_at`, `updated_at`) VALUES
(25, '12345', 'Soleh Hudin Al Munawar', 'L', 'solehalmunawar06@gmail.com', '085210990697', 'cikarang', 6, 3, 1, '2026-11-01', 'Aktif', '2026-11-01 14:38:57', '2026-11-01 14:56:45'),
(26, '11111', 'Sona Widyanto', 'L', 'sonawdn70@gmail.com', '08976751807', 'Cikarang', 1, 1, 1, '2026-11-01', 'Aktif', '2026-11-01 14:52:29', '2026-11-01 14:52:29'),
(27, '00000', 'Yudi Saputra', 'L', 'yudisptr316@gmail.com', '089527547593', NULL, 2, 5, 1, '2026-11-01', 'Aktif', '2026-11-01 17:55:22', '2026-11-01 17:55:22'),
(28, '22222', 'Zaed rosyad mahruz', 'L', 'rosyadmahruzzaed@gmail.com', '085884027578', 'Cikarang', 3, 4, 1, '2026-11-01', 'Aktif', '2026-11-01 17:59:38', '2026-11-01 17:59:38');

-- --------------------------------------------------------

--
-- Struktur dari tabel `positions`
--

CREATE TABLE `positions` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `level` tinyint(3) UNSIGNED NOT NULL DEFAULT 5 COMMENT '1 = tertinggi',
  `description` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `positions`
--

INSERT INTO `positions` (`id`, `name`, `level`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Kepala Departemen', 2, 'Memimpin dan bertanggung jawab atas seluruh kegiatan departemen.', '2026-10-30 20:00:05', NULL),
(2, 'Supervisor', 3, 'Mengawasi pekerjaan tim dan memastikan target harian tercapai.', '2026-10-30 20:00:05', NULL),
(3, 'Staf Senior', 4, 'Staf berpengalaman yang menangani pekerjaan teknis/administratif utama.', '2026-10-30 20:00:05', NULL),
(4, 'Staf', 5, 'Melaksanakan pekerjaan operasional departemen.', '2026-10-30 20:00:05', NULL),
(5, 'Operator Produksi', 6, 'Mengoperasikan mesin dan lini produksi.', '2026-10-30 20:00:05', NULL),
(6, 'Teknisi', 6, 'Melakukan perawatan dan perbaikan mesin.', '2026-10-30 20:00:05', NULL),
(7, 'Inspektor QC', 5, 'Melakukan pemeriksaan kualitas produk.', '2026-10-30 20:00:05', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `employee_id` int(10) UNSIGNED DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL COMMENT 'password_hash() bcrypt',
  `role` enum('admin','kepala','karyawan') NOT NULL DEFAULT 'karyawan',
  `full_name` varchar(100) DEFAULT NULL COMMENT 'dipakai jika tidak terhubung ke karyawan',
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `employee_id`, `username`, `password`, `role`, `full_name`, `last_login`, `created_at`) VALUES
(1, NULL, 'admin', '$2y$12$h8NFYAu7QhE5ybnYe49a6OazRlBPV4PO1DI7mROpf3jylUW1Euwqe', 'admin', 'Damar Febrian Adhitya', '2026-11-29 19:21:21', '2026-10-30 20:00:05'),
(26, 25, 'solehalmunawar.', '$2y$12$Kb0oVxRSddVdHLsOTSect.AFRUbk9sZNg61/uAGIJtN9pHH63yldW', 'karyawan', NULL, '2026-11-08 18:58:42', '2026-11-01 14:38:57'),
(27, 26, 'sonawidyanto', '$2y$12$v9GiK1p6KEONe7Cmjyrh8uIt4c3C/aU4KPgmuApfW/XGLtorqkNeG', 'kepala', NULL, '2026-11-08 18:40:40', '2026-11-01 14:52:29'),
(28, 27, 'yudisaputra.', '$2y$12$gz9N3MwRKePxZyetKl2ey.TYlAC87J1bmnGObJBQKY70HCYf9L2NO', 'karyawan', NULL, '2026-11-08 18:58:44', '2026-11-01 17:55:22'),
(29, 28, 'zaed.', '$2y$12$0sYdDp7ylLlg1H6Hd/7OGut5ViQiusUVt8HDqNocCw6zBY2ffpYnO', 'karyawan', NULL, '2026-11-08 18:43:32', '2026-11-01 17:59:38');

-- --------------------------------------------------------

--
-- Struktur dari tabel `work_schedules`
--

CREATE TABLE `work_schedules` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(50) NOT NULL,
  `start_time` time NOT NULL DEFAULT '08:00:00',
  `end_time` time NOT NULL DEFAULT '17:00:00',
  `late_tolerance` smallint(5) UNSIGNED NOT NULL DEFAULT 15 COMMENT 'menit',
  `work_days` varchar(20) NOT NULL DEFAULT '1,2,3,4,5',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `work_schedules`
--

INSERT INTO `work_schedules` (`id`, `name`, `start_time`, `end_time`, `late_tolerance`, `work_days`, `created_at`, `updated_at`) VALUES
(1, 'Shift 1', '08:00:00', '17:00:00', 15, '1,2,3,4,5', '2026-10-30 20:00:05', '2026-11-08 17:34:43');

--
-- Indeks untuk tabel yang dibuang
--

--
-- Indeks untuk tabel `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_attendance_employee_date` (`employee_id`,`date`),
  ADD KEY `idx_attendance_date` (`date`),
  ADD KEY `idx_attendance_status` (`status`);

--
-- Indeks untuk tabel `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_departments_code` (`code`);

--
-- Indeks untuk tabel `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_employees_nik` (`nik`),
  ADD UNIQUE KEY `uq_employees_email` (`email`),
  ADD KEY `idx_employees_department` (`department_id`),
  ADD KEY `idx_employees_position` (`position_id`),
  ADD KEY `idx_employees_schedule` (`schedule_id`);

--
-- Indeks untuk tabel `positions`
--
ALTER TABLE `positions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_positions_name` (`name`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_username` (`username`),
  ADD UNIQUE KEY `uq_users_employee` (`employee_id`);

--
-- Indeks untuk tabel `work_schedules`
--
ALTER TABLE `work_schedules`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=828;

--
-- AUTO_INCREMENT untuk tabel `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT untuk tabel `positions`
--
ALTER TABLE `positions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT untuk tabel `work_schedules`
--
ALTER TABLE `work_schedules`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `fk_attendance_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `employees`
--
ALTER TABLE `employees`
  ADD CONSTRAINT `fk_employees_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_employees_position` FOREIGN KEY (`position_id`) REFERENCES `positions` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_employees_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `work_schedules` (`id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
