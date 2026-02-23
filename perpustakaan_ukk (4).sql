-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 13 Feb 2026 pada 13.29
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `perpustakaan_ukk`
--

DELIMITER $$
--
-- Prosedur
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_kembalikan_buku` (IN `p_peminjaman_id` INT)   BEGIN
    DECLARE v_tanggal_harus_kembali DATE;
    DECLARE v_denda_per_hari DECIMAL(10,2) DEFAULT 1000.00; -- denda Rp 1000 per hari
    DECLARE v_hari_terlambat INT;
    DECLARE v_total_denda DECIMAL(10,2);
    
    SELECT tanggal_harus_kembali INTO v_tanggal_harus_kembali
    FROM peminjaman WHERE id = p_peminjaman_id;
    
    SET v_hari_terlambat = DATEDIFF(CURDATE(), v_tanggal_harus_kembali);
    
    IF v_hari_terlambat > 0 THEN
        SET v_total_denda = v_hari_terlambat * v_denda_per_hari;
    ELSE
        SET v_total_denda = 0;
    END IF;
    
    UPDATE peminjaman 
    SET tanggal_kembali = CURDATE(),
        denda = v_total_denda,
        status = 'dikembalikan'
    WHERE id = p_peminjaman_id;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_pinjam_buku` (IN `p_user_id` INT, IN `p_buku_id` INT, IN `p_lama_pinjam` INT)   BEGIN
    DECLARE v_stok INT;
    DECLARE v_current_pinjam INT;
    DECLARE v_max_pinjam INT DEFAULT 3; -- maksimal 3 buku
    
    SELECT stok_tersedia INTO v_stok FROM buku WHERE id = p_buku_id;
    SELECT COUNT(*) INTO v_current_pinjam 
    FROM peminjaman 
    WHERE user_id = p_user_id AND status = 'dipinjam';
    
    IF v_stok <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok buku tidak tersedia';
    ELSEIF v_current_pinjam >= v_max_pinjam THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Maksimal peminjaman tercapai';
    ELSE
        INSERT INTO peminjaman (kode_peminjaman, user_id, buku_id, tanggal_pinjam, tanggal_harus_kembali, lama_pinjam, status)
        VALUES ('', p_user_id, p_buku_id, CURDATE(), DATE_ADD(CURDATE(), INTERVAL p_lama_pinjam DAY), p_lama_pinjam, 'dipinjam');
    END IF;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `anggota`
--

CREATE TABLE `anggota` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nomor_anggota` varchar(20) NOT NULL,
  `alamat` text DEFAULT NULL,
  `telepon` varchar(15) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `jenis_kelamin` enum('L','P') DEFAULT NULL,
  `tanggal_daftar` date NOT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `foto` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `anggota`
--

INSERT INTO `anggota` (`id`, `user_id`, `nomor_anggota`, `alamat`, `telepon`, `email`, `tanggal_lahir`, `jenis_kelamin`, `tanggal_daftar`, `status`, `foto`, `created_at`, `updated_at`) VALUES
(1, 2, 'AGT00001', 'Jl. Merdeka No. 45, Jakarta', '081234567890', 'budi@email.com', '2000-05-15', 'L', '2024-01-10', 'aktif', NULL, '2026-02-03 12:25:14', '2026-02-09 00:34:14'),
(3, 5, 'AGT00003', 'Jl.Seoul', '0812345123', 'drenz@gmail.com', '2008-02-12', 'L', '2026-02-08', 'aktif', NULL, '2026-02-08 03:44:43', '2026-02-08 03:44:43'),
(6, 10, 'AGT00004', 'didin', '0852399852474', 'eko@gmail.com', '2009-02-12', 'L', '2026-02-09', 'aktif', NULL, '2026-02-09 03:30:11', '2026-02-09 03:30:11'),
(7, 11, 'AGT00005', 'Jl.Vetetan', '0865494319', 'jibrantugass@gmail.com', '2009-02-10', 'L', '2026-02-10', 'aktif', NULL, '2026-02-10 03:51:44', '2026-02-10 03:51:44');

--
-- Trigger `anggota`
--
DELIMITER $$
CREATE TRIGGER `before_anggota_insert` BEFORE INSERT ON `anggota` FOR EACH ROW BEGIN
    DECLARE next_number INT;
    
    IF NEW.nomor_anggota = '' OR NEW.nomor_anggota IS NULL THEN
        SELECT COALESCE(MAX(CAST(SUBSTRING(nomor_anggota, 4) AS UNSIGNED)), 0) + 1 
        INTO next_number
        FROM anggota;
        
        SET NEW.nomor_anggota = CONCAT('AGT', LPAD(next_number, 5, '0'));
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `buku`
--

CREATE TABLE `buku` (
  `id` int(11) NOT NULL,
  `kode_buku` varchar(20) NOT NULL,
  `judul` varchar(150) NOT NULL,
  `penulis` varchar(100) DEFAULT NULL,
  `penerbit` varchar(100) DEFAULT NULL,
  `tahun_terbit` year(4) DEFAULT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `jumlah_halaman` int(11) DEFAULT NULL,
  `bahasa` varchar(30) DEFAULT 'Indonesia',
  `deskripsi` text DEFAULT NULL,
  `stok_total` int(11) NOT NULL DEFAULT 0,
  `stok_tersedia` int(11) NOT NULL DEFAULT 0,
  `cover_image` varchar(255) DEFAULT NULL,
  `status` enum('tersedia','habis','rusak') DEFAULT 'tersedia',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `buku`
--

INSERT INTO `buku` (`id`, `kode_buku`, `judul`, `penulis`, `penerbit`, `tahun_terbit`, `kategori`, `jumlah_halaman`, `bahasa`, `deskripsi`, `stok_total`, `stok_tersedia`, `cover_image`, `status`, `created_at`, `updated_at`) VALUES
(1, 'BK001', 'Pemrograman Web dengan PHP & MySQL', 'Andi Prasetyo', 'Informatika', '2022', 'Pemrograman', 350, 'Indonesia', 'Panduan lengkap belajar PHP dan MySQL untuk pemula', 5, 3, NULL, 'tersedia', '2026-02-03 12:25:14', '2026-02-08 14:38:42'),
(2, 'BK002', 'Mastering JavaScript Modern', 'Budi Raharjo', 'Elex Media', '2023', 'Web Development', 420, 'Indonesia', 'Panduan JavaScript ES6+ dengan studi kasus', 3, 3, NULL, 'tersedia', '2026-02-03 12:25:14', '2026-02-03 12:25:14'),
(3, 'BK003', 'Database Management System', 'Citra Dewi', 'Andi Publisher', '2021', 'Database', 280, 'Indonesia', 'Konsep dan implementasi DBMS', 4, 4, NULL, 'tersedia', '2026-02-03 12:25:14', '2026-02-08 11:54:31'),
(4, 'BK004', 'Jaringan Komputer untuk Pemula', 'Doni Setiawan', 'Informatika', '2022', 'Jaringan', 310, 'Indonesia', 'Dasar-dasar jaringan komputer dan protokol', 6, 3, NULL, 'tersedia', '2026-02-03 12:25:14', '2026-02-09 03:31:58'),
(5, 'BK005', 'Mobile App Development dengan Flutter', 'Eka Putri', 'Elex Media', '2023', 'Mobile Development', 390, 'Indonesia', 'Membuat aplikasi mobile cross-platform', 4, 0, NULL, 'tersedia', '2026-02-03 12:25:14', '2026-02-10 03:57:22'),
(7, 'BK006', 'Lookism', 'Park TaeJoon ', 'WebToon ', '2015', 'Manhwa', 501, 'Indonesia', 'Seseorang mc yang memiliki 2 badan ketika bangun tidur ', 15, 14, 'uploads/buku/buku-1770562712905-560459314.jpg', 'tersedia', '2026-02-08 14:53:18', '2026-02-10 03:44:09'),
(8, 'BK007', 'Laravel 12', 'Syaikh', 'PEEL', '2025', 'Web Development', 200, 'Indonesia', 'Belajar Bahasa Pemrograman', 5, 5, 'uploads/buku/buku-1770695969141-680476699.jpg', 'tersedia', '2026-02-10 03:58:53', '2026-02-10 03:59:29');

-- --------------------------------------------------------

--
-- Struktur dari tabel `log_aktivitas`
--

CREATE TABLE `log_aktivitas` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `aktivitas` varchar(255) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `log_aktivitas`
--

INSERT INTO `log_aktivitas` (`id`, `user_id`, `aktivitas`, `deskripsi`, `ip_address`, `created_at`) VALUES
(1, 1, 'Login', 'User admin logged in', '::1', '2026-02-04 01:25:41'),
(2, 2, 'Login', 'User budi01 logged in', '::1', '2026-02-04 01:26:41'),
(3, 1, 'Login', 'User admin logged in', '::1', '2026-02-04 01:31:48'),
(4, NULL, 'Login', 'User dhanislebew logged in', '::1', '2026-02-04 06:46:24'),
(5, 1, 'Login', 'User admin logged in', '::1', '2026-02-04 06:48:25'),
(6, 1, 'Login', 'User admin logged in', '::1', '2026-02-04 06:54:10'),
(7, NULL, 'Login', 'User dhanislebew logged in', '::1', '2026-02-04 07:25:03'),
(8, 1, 'Login', 'User admin logged in', '::1', '2026-02-04 07:25:21'),
(9, 1, 'Login', 'User admin logged in', '::1', '2026-02-04 07:39:21'),
(10, NULL, 'Login', 'User dhanislebew logged in', '::1', '2026-02-04 07:40:01'),
(11, 1, 'Login', 'User admin logged in', '::1', '2026-02-04 07:43:11'),
(12, NULL, 'Login', 'User dhanislebew logged in', '::1', '2026-02-04 07:44:21'),
(13, 1, 'Login', 'User admin logged in', '::1', '2026-02-04 07:47:09'),
(14, 1, 'Login', 'User admin logged in', '::1', '2026-02-07 13:41:34'),
(15, 2, 'Login', 'User budi01 logged in', '::1', '2026-02-07 14:34:03'),
(16, 1, 'Login', 'User admin logged in', '::1', '2026-02-07 14:34:14'),
(17, 1, 'Update User', 'Updated user ID: 3', '::1', '2026-02-07 15:11:25'),
(18, 1, 'Update User', 'Updated user ID: 3', '::1', '2026-02-07 15:11:34'),
(19, 2, 'Login', 'User budi01 logged in', '::1', '2026-02-07 15:21:27'),
(20, 2, 'Create Peminjaman', 'Created peminjaman: PJM202602070001', '::1', '2026-02-07 15:28:59'),
(21, 2, 'Create Peminjaman', 'Created peminjaman: PJM202602070002', '::1', '2026-02-07 15:31:39'),
(22, 2, 'Create Peminjaman', 'Created peminjaman: PJM202602070003', '::1', '2026-02-07 15:32:00'),
(23, 1, 'Login', 'User admin logged in', '::1', '2026-02-07 15:33:06'),
(24, 1, 'Return Buku', 'Returned buku: PJM202602070003', '::1', '2026-02-07 15:33:21'),
(25, 1, 'Login', 'User admin logged in', '::1', '2026-02-07 15:37:48'),
(26, NULL, 'Login', 'User dhanislebew logged in', '::1', '2026-02-07 15:43:58'),
(27, 2, 'Login', 'User budi01 logged in', '::1', '2026-02-07 15:44:22'),
(28, 1, 'Login', 'User admin logged in', '::1', '2026-02-07 16:15:09'),
(29, 5, 'Login', 'User drenzkabat logged in', '::ffff:127.0.0.1', '2026-02-08 03:45:06'),
(30, 1, 'Login', 'User admin logged in', '::ffff:127.0.0.1', '2026-02-08 03:45:19'),
(31, 1, 'Login', 'User admin logged in', '::ffff:127.0.0.1', '2026-02-08 04:17:32'),
(32, 2, 'Login', 'User budi01 logged in', '::ffff:127.0.0.1', '2026-02-08 04:24:57'),
(33, 5, 'Login', 'User drenzkabat logged in', '::ffff:127.0.0.1', '2026-02-08 05:10:06'),
(34, 5, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770527425791', '::ffff:127.0.0.1', '2026-02-08 05:10:25'),
(35, 1, 'Login', 'User admin logged in', '::ffff:127.0.0.1', '2026-02-08 05:11:19'),
(36, 1, 'Login', 'User admin logged in', '::ffff:127.0.0.1', '2026-02-08 05:17:59'),
(37, 5, 'Login', 'User drenzkabat logged in', '::ffff:127.0.0.1', '2026-02-08 05:18:36'),
(38, 5, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770527921711', '::ffff:127.0.0.1', '2026-02-08 05:18:41'),
(39, 1, 'Login', 'User admin logged in', '::ffff:127.0.0.1', '2026-02-08 05:19:07'),
(40, 1, 'Approve Peminjaman', 'Approved peminjaman: PJM1770527921711', '::ffff:127.0.0.1', '2026-02-08 05:19:26'),
(41, 5, 'Login', 'User drenzkabat logged in', '::ffff:127.0.0.1', '2026-02-08 05:31:56'),
(42, 5, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770528728218', '::ffff:127.0.0.1', '2026-02-08 05:32:08'),
(43, 5, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770529652353', '::ffff:127.0.0.1', '2026-02-08 05:47:32'),
(44, 5, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770530440683', '::ffff:127.0.0.1', '2026-02-08 06:00:40'),
(45, 5, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770530458015', '::ffff:127.0.0.1', '2026-02-08 06:00:58'),
(46, 1, 'Login', 'User admin logged in', '::ffff:127.0.0.1', '2026-02-08 06:03:32'),
(47, 5, 'Login', 'User drenzkabat logged in', '::ffff:127.0.0.1', '2026-02-08 06:08:31'),
(48, 5, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770530917030', '::ffff:127.0.0.1', '2026-02-08 06:08:37'),
(49, 5, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770531017037', '::ffff:127.0.0.1', '2026-02-08 06:10:17'),
(50, 5, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770531780018', '::ffff:127.0.0.1', '2026-02-08 06:23:00'),
(51, 5, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770533767556', '::ffff:127.0.0.1', '2026-02-08 06:56:07'),
(52, 1, 'Login', 'User admin logged in', '::ffff:127.0.0.1', '2026-02-08 10:56:14'),
(53, 1, 'Approve Peminjaman', 'Approved peminjaman: PJM1770533767556', '::ffff:127.0.0.1', '2026-02-08 10:57:01'),
(54, 1, 'Approve Peminjaman', 'Approved peminjaman: PJM1770530917030', '::ffff:127.0.0.1', '2026-02-08 10:57:47'),
(55, 5, 'Login', 'User drenzkabat logged in', '::ffff:127.0.0.1', '2026-02-08 11:04:10'),
(56, 5, 'request_return', 'Request pengembalian buku ID: 13', NULL, '2026-02-08 11:30:46'),
(57, 5, 'request_return', 'Request pengembalian buku ID: 5', NULL, '2026-02-08 11:33:58'),
(58, 1, 'Login', 'User admin logged in', '::ffff:127.0.0.1', '2026-02-08 11:35:18'),
(59, 5, 'Login', 'User drenzkabat logged in', '::ffff:127.0.0.1', '2026-02-08 11:36:09'),
(60, 5, 'request_return', 'Request pengembalian buku ID: 10', NULL, '2026-02-08 11:36:15'),
(61, 1, 'Login', 'User admin logged in', '::ffff:127.0.0.1', '2026-02-08 11:37:06'),
(62, 5, 'Login', 'User drenzkabat logged in', '::ffff:127.0.0.1', '2026-02-08 11:39:55'),
(63, 1, 'Login', 'User admin logged in', '::ffff:127.0.0.1', '2026-02-08 11:42:55'),
(64, 1, 'confirm_return', 'Konfirmasi pengembalian buku ID: 13', NULL, '2026-02-08 11:54:31'),
(65, 1, 'Login', 'User admin logged in', '::ffff:127.0.0.1', '2026-02-08 12:17:36'),
(66, 1, 'Login', 'User admin logged in', '::ffff:127.0.0.1', '2026-02-08 12:22:56'),
(67, 1, 'Login', 'User admin logged in', '::ffff:127.0.0.1', '2026-02-08 12:27:31'),
(68, 5, 'Login', 'User drenzkabat logged in', '::ffff:127.0.0.1', '2026-02-08 12:28:46'),
(69, 1, 'Login', 'User admin logged in', '::ffff:127.0.0.1', '2026-02-08 12:33:22'),
(70, 1, 'Login', 'User admin logged in', '::ffff:127.0.0.1', '2026-02-08 12:42:17'),
(71, 1, 'Login', 'User admin logged in', '::ffff:127.0.0.1', '2026-02-08 13:27:48'),
(72, 1, 'Delete Anggota', 'Deleted anggota: AGT00002', '::ffff:127.0.0.1', '2026-02-08 14:21:50'),
(73, 1, 'Delete Anggota', 'Deleted anggota: AGT00004', '::ffff:127.0.0.1', '2026-02-08 14:21:55'),
(74, 1, 'Delete Anggota', 'Deleted anggota: AGT00004 and associated user', '::ffff:127.0.0.1', '2026-02-08 14:25:24'),
(75, 1, 'Login', 'User admin logged in', '::ffff:127.0.0.1', '2026-02-08 14:31:47'),
(76, 1, 'Login', 'User admin logged in', '::1', '2026-02-08 14:38:04'),
(77, 1, 'Update Buku', 'Updated buku ID: 1', '::1', '2026-02-08 14:38:34'),
(78, 1, 'Update Buku', 'Updated buku ID: 1', '::1', '2026-02-08 14:38:42'),
(79, 1, 'Login', 'User admin logged in', '::1', '2026-02-08 14:44:53'),
(80, 1, 'Create Buku', 'Created buku: Lookism ', '::1', '2026-02-08 14:52:06'),
(81, 1, 'Delete Buku', 'Deleted buku: Lookism ', '::1', '2026-02-08 14:52:15'),
(82, 1, 'Create Buku', 'Created buku: Lookism', '::1', '2026-02-08 14:53:18'),
(83, 1, 'Upload Cover Buku', 'Uploaded cover for buku ID: 7', '::1', '2026-02-08 14:58:33'),
(84, 5, 'Login', 'User drenzkabat logged in', '::1', '2026-02-08 15:01:59'),
(85, 5, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770563788002', '::1', '2026-02-08 15:16:28'),
(86, 5, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770563809047', '::1', '2026-02-08 15:16:49'),
(87, 5, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770564080689', '::1', '2026-02-08 15:21:20'),
(88, 5, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770564100247', '::1', '2026-02-08 15:21:40'),
(89, 5, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770564318830', '::1', '2026-02-08 15:25:18'),
(90, 5, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770564350409', '::1', '2026-02-08 15:25:50'),
(91, 5, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770564443263', '::1', '2026-02-08 15:27:23'),
(92, 5, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770564499000', '::1', '2026-02-08 15:28:19'),
(93, 1, 'Login', 'User admin logged in', '::1', '2026-02-08 15:32:54'),
(94, 5, 'Login', 'User drenzkabat logged in', '::1', '2026-02-08 15:34:33'),
(95, 1, 'Login', 'User admin logged in', '::1', '2026-02-08 15:35:31'),
(96, 1, 'Approve Peminjaman', 'Approved peminjaman: PJM1770564499000', '::1', '2026-02-08 15:35:35'),
(97, 5, 'Login', 'User drenzkabat logged in', '::1', '2026-02-08 15:35:57'),
(98, 5, 'request_return', 'Request pengembalian buku ID: 21', NULL, '2026-02-08 15:36:03'),
(99, 1, 'Login', 'User admin logged in', '::1', '2026-02-08 15:36:44'),
(100, 1, 'confirm_return', 'Konfirmasi pengembalian buku ID: 21', NULL, '2026-02-08 15:36:50'),
(101, 1, 'Reject Peminjaman', 'Rejected peminjaman: PJM1770563788002', '::1', '2026-02-08 15:37:42'),
(102, 1, 'Login', 'User admin logged in', '::1', '2026-02-08 15:47:34'),
(103, 1, 'reject_return', 'Tolak pengembalian buku ID: 5', NULL, '2026-02-08 15:48:48'),
(104, 5, 'Login', 'User drenzkabat logged in', '::1', '2026-02-08 15:55:38'),
(105, 5, 'Login', 'User drenzkabat logged in', '::1', '2026-02-08 23:58:39'),
(106, 5, 'Login', 'User drenzkabat logged in', '::1', '2026-02-09 00:12:40'),
(107, 5, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770595969437', '::1', '2026-02-09 00:12:49'),
(108, 5, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770596218715', '::1', '2026-02-09 00:16:58'),
(109, 5, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770596417441', '::1', '2026-02-09 00:20:17'),
(110, 1, 'Login', 'User admin logged in', '::1', '2026-02-09 00:26:52'),
(111, 1, 'Login', 'User admin logged in', '::1', '2026-02-09 00:30:41'),
(112, 1, 'Update Anggota', 'Updated anggota ID: 1', '::1', '2026-02-09 00:34:03'),
(113, 1, 'Update Anggota', 'Updated anggota ID: 1', '::1', '2026-02-09 00:34:14'),
(114, 1, 'Login', 'User admin logged in', '::1', '2026-02-09 00:40:04'),
(115, 5, 'Login', 'User drenzkabat logged in', '::1', '2026-02-09 00:40:26'),
(116, 1, 'Login', 'User admin logged in', '::1', '2026-02-09 00:43:05'),
(117, 5, 'Login', 'User drenzkabat logged in', '::1', '2026-02-09 00:44:16'),
(118, 1, 'Login', 'User admin logged in', '::1', '2026-02-09 02:29:05'),
(119, 1, 'Login', 'User admin logged in', '::1', '2026-02-09 02:42:02'),
(120, 5, 'Login', 'User drenzkabat logged in', '::1', '2026-02-09 03:26:47'),
(121, 10, 'Login', 'User didin logged in', '::1', '2026-02-09 03:30:21'),
(122, 10, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770607836655', '::1', '2026-02-09 03:30:36'),
(123, 1, 'Login', 'User admin logged in', '::1', '2026-02-09 03:31:49'),
(124, 1, 'Approve Peminjaman', 'Approved peminjaman: PJM1770607836655', '::1', '2026-02-09 03:31:58'),
(125, 5, 'Login', 'User drenzkabat logged in', '::1', '2026-02-10 01:00:40'),
(126, 1, 'Login', 'User admin logged in', '::1', '2026-02-10 01:02:32'),
(127, 5, 'Login', 'User drenzkabat logged in', '::1', '2026-02-10 03:34:05'),
(128, 1, 'Login', 'User admin logged in', '::1', '2026-02-10 03:41:55'),
(129, 5, 'Login', 'User drenzkabat logged in', '::1', '2026-02-10 03:42:35'),
(130, 5, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770694959005', '::1', '2026-02-10 03:42:39'),
(131, 1, 'Approve Peminjaman', 'Approved peminjaman: PJM1770694959005', '::1', '2026-02-10 03:44:09'),
(132, 11, 'Login', 'User jibranganteng logged in', '::1', '2026-02-10 03:52:22'),
(133, 1, 'Login', 'User admin logged in', '::1', '2026-02-10 03:52:33'),
(134, 11, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770695585391', '::1', '2026-02-10 03:53:05'),
(135, 1, 'Approve Peminjaman', 'Approved peminjaman: PJM1770695585391', '::1', '2026-02-10 03:55:13'),
(136, 11, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770695772885', '::1', '2026-02-10 03:56:12'),
(137, 1, 'Approve Peminjaman', 'Approved peminjaman: PJM1770695772885', '::1', '2026-02-10 03:56:24'),
(138, 11, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770695792155', '::1', '2026-02-10 03:56:32'),
(139, 11, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770695797359', '::1', '2026-02-10 03:56:37'),
(140, 1, 'Approve Peminjaman', 'Approved peminjaman: PJM1770695797359', '::1', '2026-02-10 03:56:43'),
(141, 11, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770695830853', '::1', '2026-02-10 03:57:10'),
(142, 1, 'Approve Peminjaman', 'Approved peminjaman: PJM1770695830853', '::1', '2026-02-10 03:57:22'),
(143, 1, 'Create Buku', 'Created buku: Laravel 12', '::1', '2026-02-10 03:58:53'),
(144, 1, 'Upload Cover Buku', 'Uploaded cover for buku ID: 8', '::1', '2026-02-10 03:59:29'),
(145, 1, 'Login', 'User admin logged in', '::1', '2026-02-20 04:00:38'),
(146, 1, 'Login', 'User admin logged in', '::1', '2026-02-11 05:49:29'),
(147, 5, 'Login', 'User drenzkabat logged in', '::1', '2026-02-11 05:49:45'),
(148, 5, 'Create Peminjaman Request', 'Created peminjaman request: PJM1770788998737', '::1', '2026-02-11 05:49:58'),
(149, 1, 'Login', 'User admin logged in', '::1', '2026-02-11 05:50:18');

-- --------------------------------------------------------

--
-- Struktur dari tabel `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id` int(11) NOT NULL,
  `kode_peminjaman` varchar(30) NOT NULL,
  `user_id` int(11) NOT NULL,
  `buku_id` int(11) NOT NULL,
  `tanggal_pinjam` date NOT NULL,
  `tanggal_harus_kembali` date NOT NULL,
  `tanggal_kembali` date DEFAULT NULL,
  `lama_pinjam` int(11) DEFAULT 7 COMMENT 'dalam hari',
  `denda` decimal(10,2) DEFAULT 0.00,
  `status` enum('pending','dipinjam','dikembalikan','ditolak','menunggu_konfirmasi_pengembalian','belum_dikembalikan') DEFAULT 'pending',
  `catatan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `peminjaman`
--

INSERT INTO `peminjaman` (`id`, `kode_peminjaman`, `user_id`, `buku_id`, `tanggal_pinjam`, `tanggal_harus_kembali`, `tanggal_kembali`, `lama_pinjam`, `denda`, `status`, `catatan`, `created_at`, `updated_at`) VALUES
(3, 'PJM202602070003', 2, 1, '2026-02-07', '2026-02-14', '2026-02-07', 7, 0.00, 'dikembalikan', NULL, '2026-02-07 15:32:00', '2026-02-07 15:33:21'),
(4, 'PJM1770527425791', 5, 2, '2026-02-08', '2026-02-15', NULL, 7, 0.00, '', NULL, '2026-02-08 05:10:25', '2026-02-08 05:10:25'),
(5, 'PJM1770527921711', 5, 4, '2026-02-08', '2026-02-15', NULL, 7, 0.00, 'belum_dikembalikan', NULL, '2026-02-08 05:18:41', '2026-02-08 15:48:48'),
(6, 'PJM1770528728218', 5, 5, '2026-02-08', '2026-03-01', NULL, 7, 0.00, 'pending', NULL, '2026-02-08 05:32:08', '2026-02-08 05:32:08'),
(7, 'PJM1770529652353', 5, 3, '2026-02-08', '2026-02-15', NULL, 7, 0.00, 'pending', NULL, '2026-02-08 05:47:32', '2026-02-08 05:47:32'),
(8, 'PJM1770530440683', 5, 2, '2026-02-08', '2026-02-15', NULL, 7, 0.00, 'pending', NULL, '2026-02-08 06:00:40', '2026-02-08 06:00:40'),
(9, 'PJM1770530458015', 5, 3, '2026-02-08', '2026-02-15', NULL, 7, 0.00, 'pending', NULL, '2026-02-08 06:00:58', '2026-02-08 06:00:58'),
(10, 'PJM1770530917030', 5, 4, '2026-02-08', '2026-02-15', NULL, 7, 0.00, 'menunggu_konfirmasi_pengembalian', NULL, '2026-02-08 06:08:37', '2026-02-08 11:36:15'),
(11, 'PJM1770531017037', 5, 5, '2026-02-08', '2026-02-15', NULL, 7, 0.00, 'pending', NULL, '2026-02-08 06:10:17', '2026-02-08 06:10:17'),
(12, 'PJM1770531780018', 5, 5, '2026-02-08', '2026-02-15', NULL, 7, 0.00, 'pending', NULL, '2026-02-08 06:23:00', '2026-02-08 06:23:00'),
(13, 'PJM1770533767556', 5, 3, '2026-02-08', '2026-02-15', '2026-02-08', 7, 0.00, 'dikembalikan', NULL, '2026-02-08 06:56:07', '2026-02-08 11:54:31'),
(14, 'PJM1770563788002', 5, 7, '2026-02-08', '2026-02-15', NULL, 7, 0.00, 'ditolak', NULL, '2026-02-08 15:16:28', '2026-02-08 15:37:42'),
(20, 'PJM1770564443263', 5, 7, '2026-02-08', '2026-02-15', NULL, 7, 0.00, 'pending', NULL, '2026-02-08 15:27:23', '2026-02-08 15:27:23'),
(21, 'PJM1770564499000', 5, 7, '2026-02-08', '2026-02-15', '2026-02-08', 7, 0.00, 'dikembalikan', NULL, '2026-02-08 15:28:19', '2026-02-08 15:36:50'),
(22, 'PJM1770595969437', 5, 7, '2026-02-09', '2026-02-16', NULL, 7, 0.00, 'pending', NULL, '2026-02-09 00:12:49', '2026-02-09 00:12:49'),
(23, 'PJM1770596218715', 5, 2, '2026-02-09', '2026-02-16', NULL, 7, 0.00, 'pending', NULL, '2026-02-09 00:16:58', '2026-02-09 00:16:58'),
(24, 'PJM1770596417441', 5, 5, '2026-02-09', '2026-02-16', NULL, 7, 0.00, 'pending', NULL, '2026-02-09 00:20:17', '2026-02-09 00:20:17'),
(25, 'PJM1770607836655', 10, 4, '2026-02-09', '2026-02-16', NULL, 7, 0.00, 'dipinjam', NULL, '2026-02-09 03:30:36', '2026-02-09 03:31:58'),
(26, 'PJM1770694959005', 5, 7, '2026-02-10', '2026-02-17', NULL, 7, 0.00, 'dipinjam', NULL, '2026-02-10 03:42:39', '2026-02-10 03:44:09'),
(27, 'PJM1770695585391', 11, 5, '2026-02-10', '2026-02-17', NULL, 7, 0.00, 'dipinjam', NULL, '2026-02-10 03:53:05', '2026-02-10 03:55:13'),
(28, 'PJM1770695772885', 11, 5, '2026-02-10', '2026-02-17', NULL, 7, 0.00, 'dipinjam', NULL, '2026-02-10 03:56:12', '2026-02-10 03:56:24'),
(29, 'PJM1770695792155', 11, 5, '2026-02-10', '2026-02-17', NULL, 7, 0.00, 'pending', NULL, '2026-02-10 03:56:32', '2026-02-10 03:56:32'),
(30, 'PJM1770695797359', 11, 5, '2026-02-10', '2026-02-17', NULL, 7, 0.00, 'dipinjam', NULL, '2026-02-10 03:56:37', '2026-02-10 03:56:43'),
(31, 'PJM1770695830853', 11, 5, '2026-02-10', '2026-02-17', NULL, 7, 0.00, 'dipinjam', NULL, '2026-02-10 03:57:10', '2026-02-10 03:57:22'),
(32, 'PJM1770788998737', 5, 8, '2026-02-11', '2026-02-18', NULL, 7, 0.00, 'pending', NULL, '2026-02-11 05:49:58', '2026-02-11 05:49:58');

--
-- Trigger `peminjaman`
--
DELIMITER $$
CREATE TRIGGER `after_peminjaman_insert` AFTER INSERT ON `peminjaman` FOR EACH ROW BEGIN
    IF NEW.status = 'dipinjam' THEN
        UPDATE buku 
        SET stok_tersedia = stok_tersedia - 1,
            status = CASE 
                WHEN stok_tersedia - 1 <= 0 THEN 'habis'
                ELSE 'tersedia'
            END
        WHERE id = NEW.buku_id;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `after_peminjaman_update` AFTER UPDATE ON `peminjaman` FOR EACH ROW BEGIN
    IF OLD.status = 'dipinjam' AND NEW.status = 'dikembalikan' THEN
        UPDATE buku 
        SET stok_tersedia = stok_tersedia + 1,
            status = 'tersedia'
        WHERE id = NEW.buku_id;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `before_peminjaman_insert` BEFORE INSERT ON `peminjaman` FOR EACH ROW BEGIN
    DECLARE next_number INT;
    DECLARE v_current_date VARCHAR(8);
    
    IF NEW.kode_peminjaman = '' OR NEW.kode_peminjaman IS NULL THEN
        SET v_current_date = DATE_FORMAT(CURDATE(), '%Y%m%d');
        
        SELECT COALESCE(COUNT(*), 0) + 1 
        INTO next_number
        FROM peminjaman
        WHERE DATE(created_at) = CURDATE();
        
        SET NEW.kode_peminjaman = CONCAT('PJM', v_current_date, LPAD(next_number, 4, '0'));
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `nama`, `username`, `password`, `role`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Administrator', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'aktif', '2026-02-03 12:25:14', '2026-02-03 12:25:14'),
(2, 'Budi Santoso', 'budi01', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'aktif', '2026-02-03 12:25:14', '2026-02-03 12:25:14'),
(5, 'drenzxyz', 'drenzkabat', '$2a$10$jdpzFSM7bf3Wuz2ugHAc7.Pzuz4QJQrr9YQDEyViCKV.Eb0hLupty', 'user', 'aktif', '2026-02-08 03:44:00', '2026-02-08 03:44:00'),
(10, 'eko', 'didin', '$2a$10$YVcPC9n/Ohi7pADhIgJ9cOGqxQBcU6JGZYdKkEEwnPVx3cNLEBe.6', 'user', 'aktif', '2026-02-09 03:29:30', '2026-02-09 03:29:30'),
(11, 'jibran', 'jibranganteng', '$2a$10$gTTiF5CilhEzEjNCNDrnkOxefY90i4YUHht1U6TxILqUoI.rMqjhW', 'user', 'aktif', '2026-02-10 03:51:04', '2026-02-10 03:51:04');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `anggota`
--
ALTER TABLE `anggota`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nomor_anggota` (`nomor_anggota`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_anggota_nomor` (`nomor_anggota`);

--
-- Indeks untuk tabel `buku`
--
ALTER TABLE `buku`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_buku` (`kode_buku`),
  ADD KEY `idx_buku_kode` (`kode_buku`);

--
-- Indeks untuk tabel `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_peminjaman` (`kode_peminjaman`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `buku_id` (`buku_id`),
  ADD KEY `idx_peminjaman_status` (`status`),
  ADD KEY `idx_peminjaman_tanggal` (`tanggal_pinjam`,`tanggal_kembali`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `idx_users_username` (`username`),
  ADD KEY `idx_users_role` (`role`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `anggota`
--
ALTER TABLE `anggota`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `buku`
--
ALTER TABLE `buku`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=150;

--
-- AUTO_INCREMENT untuk tabel `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `anggota`
--
ALTER TABLE `anggota`
  ADD CONSTRAINT `anggota_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD CONSTRAINT `log_aktivitas_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `peminjaman_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `peminjaman_ibfk_2` FOREIGN KEY (`buku_id`) REFERENCES `buku` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
