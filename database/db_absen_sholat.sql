-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: May 26, 2026 at 08:00 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_absen_sholat`
--

-- --------------------------------------------------------

--
-- Table structure for table `tb_absensi`
--

CREATE TABLE `tb_absensi` (
  `id` int NOT NULL,
  `siswa_id` int NOT NULL,
  `tanggal` date NOT NULL,
  `waktu` time NOT NULL,
  `status` enum('Hadir','Terlambat','Izin','Sakit','Haid') COLLATE utf8mb4_unicode_ci NOT NULL,
  `sumber_input` enum('GPS','Submit_Izin','Input_Manual') COLLATE utf8mb4_unicode_ci DEFAULT 'GPS',
  `diinput_oleh` int DEFAULT NULL,
  `diinput_pada` timestamp NULL DEFAULT NULL,
  `perlu_validasi` enum('Ya','Tidak') COLLATE utf8mb4_unicode_ci DEFAULT 'Tidak',
  `divalidasi_admin_oleh` int DEFAULT NULL,
  `divalidasi_admin_pada` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `alasan_tolak` text COLLATE utf8mb4_unicode_ci,
  `latitude` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `longitude` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jarak_meter` int DEFAULT NULL,
  `lokasi_valid` enum('Ya','Tidak') COLLATE utf8mb4_unicode_ci DEFAULT 'Tidak',
  `divalidasi_oleh` int DEFAULT NULL,
  `divalidasi_pada` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_import_log`
--

CREATE TABLE `tb_import_log` (
  `id` int NOT NULL,
  `imported_by` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `imported_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `total_rows` int DEFAULT NULL,
  `success_count` int DEFAULT NULL,
  `failed_count` int DEFAULT NULL,
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_laporan_izin`
--

CREATE TABLE `tb_laporan_izin` (
  `id` int NOT NULL,
  `siswa_id` int NOT NULL,
  `tanggal` date NOT NULL,
  `jenis` enum('Izin','Sakit','Haid') COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `bukti` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('Pending','Disetujui','Ditolak') COLLATE utf8mb4_unicode_ci DEFAULT 'Pending',
  `diproses_oleh` int DEFAULT NULL,
  `diproses_pada` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_petugas`
--

CREATE TABLE `tb_petugas` (
  `id` int NOT NULL,
  `nip` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kelas_tanggung_jawab` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `jurusan_tanggung_jawab` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `level` enum('admin','petugas') COLLATE utf8mb4_unicode_ci DEFAULT 'petugas',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_login` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tb_petugas`
--

INSERT INTO `tb_petugas` (`id`, `nip`, `nama`, `username`, `password`, `kelas_tanggung_jawab`, `jurusan_tanggung_jawab`, `level`, `created_at`, `last_login`) VALUES
(1, 'P001', 'Penanggung Jawab RPL', 'PJ RPL', '$2y$10$I6uSd3uTPcd2WJyf.AeYk.MRaFzenorumtL1zfg11PYcPAV82.aeS', '', 'RPL', 'petugas', '2026-05-26 07:08:20', NULL),
(2, 'P002', 'Petugas AKL', 'AKL', '$2y$10$u3geq3Aww1eOUMX/ZxRupOuGV9RXoWrGqrthlxzoUD.dgSUPbahi6', '', 'AKL', 'petugas', '2026-05-26 07:46:28', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tb_remember_tokens`
--

CREATE TABLE `tb_remember_tokens` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `token_hash` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` timestamp NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_settings`
--

CREATE TABLE `tb_settings` (
  `id` int NOT NULL,
  `setting_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `setting_value` text COLLATE utf8mb4_unicode_ci,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tb_settings`
--

INSERT INTO `tb_settings` (`id`, `setting_key`, `setting_value`, `updated_at`, `updated_by`) VALUES
(1, 'lokasi_nama', 'Masjid Sekolah', '2026-05-24 11:02:01', 'admin'),
(2, 'lokasi_lat', '-6.55600915056646', '2026-05-24 11:02:01', 'admin'),
(3, 'lokasi_lng', '107.76022467297871', '2026-05-24 11:02:01', 'admin'),
(4, 'lokasi_radius', '30', '2026-05-26 06:43:41', 'admin'),
(5, 'lokasi_keterangan', 'Lokasi default absensi sholat', '2026-05-24 11:02:01', 'admin'),
(86, 'absen_jam_mulai', '10:00', '2026-05-25 03:51:29', 'admin'),
(87, 'absen_jam_selesai', '20:00', '2026-05-24 11:02:01', 'admin'),
(151, 'batas_terlambat', '14:00', '2026-05-24 11:02:01', 'admin');

-- --------------------------------------------------------

--
-- Table structure for table `tb_siswa`
--

CREATE TABLE `tb_siswa` (
  `id` int NOT NULL,
  `nis` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kelas` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_kelamin` enum('L','P') COLLATE utf8mb4_unicode_ci NOT NULL,
  `foto_profil` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `first_login` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tb_siswa`
--

INSERT INTO `tb_siswa` (`id`, `nis`, `username`, `nama`, `kelas`, `jenis_kelamin`, `foto_profil`, `password`, `created_at`, `first_login`) VALUES
(1, '1001', 'Fajar Bahari Supriatna', 'Fajar Bahari Supriatna', 'XI RPL 2', 'L', NULL, '$2y$10$IYngk3uhiGkbArQi6lsCjOSAxuWG0nvWPufONK2fV8H0K2tX5bIVu', '2026-05-26 07:03:19', 0);

-- --------------------------------------------------------

--
-- Table structure for table `tb_user`
--

CREATE TABLE `tb_user` (
  `id` int NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `level` enum('admin','petugas') COLLATE utf8mb4_unicode_ci DEFAULT 'admin'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tb_user`
--

INSERT INTO `tb_user` (`id`, `username`, `password`, `level`) VALUES
(1, 'admin', '$2y$10$/2QDMtli01PHxt4WEYafKOy0puZVqG/zbzmtvmvFIebrYSr/K0NxO', 'admin');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `tb_absensi`
--
ALTER TABLE `tb_absensi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_siswa_absen` (`siswa_id`);

--
-- Indexes for table `tb_import_log`
--
ALTER TABLE `tb_import_log`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tb_laporan_izin`
--
ALTER TABLE `tb_laporan_izin`
  ADD PRIMARY KEY (`id`),
  ADD KEY `siswa_id` (`siswa_id`),
  ADD KEY `diproses_oleh` (`diproses_oleh`);

--
-- Indexes for table `tb_petugas`
--
ALTER TABLE `tb_petugas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nip` (`nip`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `tb_remember_tokens`
--
ALTER TABLE `tb_remember_tokens`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `tb_settings`
--
ALTER TABLE `tb_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `tb_siswa`
--
ALTER TABLE `tb_siswa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nis` (`nis`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `tb_user`
--
ALTER TABLE `tb_user`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `tb_absensi`
--
ALTER TABLE `tb_absensi`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_import_log`
--
ALTER TABLE `tb_import_log`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_laporan_izin`
--
ALTER TABLE `tb_laporan_izin`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_petugas`
--
ALTER TABLE `tb_petugas`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `tb_remember_tokens`
--
ALTER TABLE `tb_remember_tokens`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_settings`
--
ALTER TABLE `tb_settings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=168;

--
-- AUTO_INCREMENT for table `tb_siswa`
--
ALTER TABLE `tb_siswa`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `tb_user`
--
ALTER TABLE `tb_user`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `tb_absensi`
--
ALTER TABLE `tb_absensi`
  ADD CONSTRAINT `fk_siswa_absen` FOREIGN KEY (`siswa_id`) REFERENCES `tb_siswa` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tb_laporan_izin`
--
ALTER TABLE `tb_laporan_izin`
  ADD CONSTRAINT `tb_laporan_izin_ibfk_1` FOREIGN KEY (`siswa_id`) REFERENCES `tb_siswa` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tb_laporan_izin_ibfk_2` FOREIGN KEY (`diproses_oleh`) REFERENCES `tb_petugas` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `tb_remember_tokens`
--
ALTER TABLE `tb_remember_tokens`
  ADD CONSTRAINT `fk_remember_user` FOREIGN KEY (`user_id`) REFERENCES `tb_siswa` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
