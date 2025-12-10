-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: db_apotek
-- Waktu pembuatan: 10 Des 2025 pada 06.57
-- Versi server: 8.4.7
-- Versi PHP: 8.3.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Basis data: `apotek_db`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `banners`
--

CREATE TABLE `banners` (
  `id` int NOT NULL,
  `slot` int NOT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `uploaded_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `banners`
--

INSERT INTO `banners` (`id`, `slot`, `file_name`, `uploaded_at`) VALUES
(1, 1, 'banner_1_3a528a24d90b.png', '2025-12-09 17:25:03'),
(2, 2, 'banner_2_40ced1a0f3be.png', '2025-12-09 17:34:34'),
(3, 3, 'banner_3_bc3fd7866ccc.webp', '2025-12-08 07:57:31');

-- --------------------------------------------------------

--
-- Struktur dari tabel `customers`
--

CREATE TABLE `customers` (
  `id` int NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `alamat` text,
  `no_hp` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `foto` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `customers`
--

INSERT INTO `customers` (`id`, `nama`, `username`, `email`, `password_hash`, `alamat`, `no_hp`, `created_at`, `foto`) VALUES
(1, 'test2', 'Test2', 'fasyasatya028@gmail.com', '$2y$10$ILDqTMerHDkRJqq5/aDveeKKafKrMvQOT4Mqx2I8gM6SawuG30H6.', 'cirebon prikitwi', '011111111', '2025-12-01 17:06:45', 'profile_1_1765176916.jpg');

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_transaksi`
--

CREATE TABLE `detail_transaksi` (
  `id` int NOT NULL,
  `transaksi_id` int NOT NULL,
  `obat_id` int NOT NULL,
  `qty` int NOT NULL,
  `harga` int NOT NULL,
  `subtotal` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `detail_transaksi`
--

INSERT INTO `detail_transaksi` (`id`, `transaksi_id`, `obat_id`, `qty`, `harga`, `subtotal`) VALUES
(1, 1, 3, 5, 5000, 25000),
(2, 2, 2, 5, 100000, 500000),
(3, 3, 2, 3, 100000, 300000),
(4, 3, 3, 3, 5000, 15000),
(5, 4, 3, 1, 5000, 5000),
(6, 5, 3, 1, 5000, 5000),
(7, 6, 2, 1, 100000, 100000),
(8, 7, 3, 1, 5000, 5000),
(9, 8, 3, 1, 5000, 5000),
(10, 9, 3, 1, 5000, 5000),
(11, 10, 3, 1, 5000, 5000),
(12, 11, 2, 1, 100000, 100000),
(13, 12, 3, 8, 5000, 40000),
(14, 12, 6, 8, 5000, 40000),
(15, 12, 8, 6, 4000, 24000),
(16, 12, 9, 6, 5000, 30000),
(17, 13, 4, 1, 20000, 20000),
(18, 13, 5, 1, 12000, 12000),
(19, 13, 7, 1, 60000, 60000),
(20, 13, 8, 1, 4000, 4000),
(21, 13, 9, 1, 5000, 5000),
(22, 14, 9, 1, 5000, 5000),
(23, 15, 7, 1, 60000, 60000),
(24, 16, 8, 1, 4000, 4000),
(25, 17, 21, 1, 45000, 45000),
(26, 17, 37, 2, 60000, 120000),
(27, 17, 42, 1, 17000, 17000);

-- --------------------------------------------------------

--
-- Struktur dari tabel `keranjang`
--

CREATE TABLE `keranjang` (
  `id` int NOT NULL,
  `customer_id` int NOT NULL,
  `obat_id` int NOT NULL,
  `qty` int NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `keranjang`
--

INSERT INTO `keranjang` (`id`, `customer_id`, `obat_id`, `qty`) VALUES
(7, 1, 42, 1),
(8, 1, 37, 2),
(9, 1, 21, 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `obat`
--

CREATE TABLE `obat` (
  `id` int NOT NULL,
  `nama_obat` varchar(100) NOT NULL,
  `kategori` varchar(50) NOT NULL,
  `kegunaan` text,
  `harga` int NOT NULL,
  `stok` int NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `obat`
--

INSERT INTO `obat` (`id`, `nama_obat`, `kategori`, `kegunaan`, `harga`, `stok`, `foto`, `created_at`) VALUES
(4, 'paracetamol', 'Obat Bebas', 'Meredakan demam, panas, dan nyeri ringan', 20000, 90, '1765302494_7816.webp', '2025-12-03 09:33:26'),
(5, 'rheumacyl', 'Obat Bebas', 'Meredakan nyeri otot, pegal linu, dan sakit pinggang', 12000, 90, '1765302446_8560.jpg', '2025-12-03 09:38:45'),
(6, 'vitamin c', 'Vitamin & Suplemen', 'Menjaga daya tahan tubuh, sariawan, dan antioksidan', 5000, 90, '1765302405_5592.jpeg', '2025-12-03 09:39:07'),
(7, 'penambah berat badan', 'Vitamin & Suplemen', 'Membantu menambah nafsu makan dan berat badan', 60000, 90, '1765302201_5297.jpg', '2025-12-03 09:39:27'),
(8, 'paramex', 'Obat Bebas', 'Obat sakit kepala, migrain, dan pusing', 4000, 90, '1765302143_9757.jpg', '2025-12-03 09:39:48'),
(9, 'tolak angin', 'Vitamin & Suplemen', 'Mengatasi masuk angin, mual, kembung, dan sakit perut', 5000, 90, '1765302095_1121.png', '2025-12-03 09:40:03'),
(10, 'Bodrex', 'Obat Bebas', 'Meredakan sakit kepala dan demam', 5000, 90, '1765302062_5866.webp', '2025-12-09 17:30:55'),
(12, 'gentamicin', 'Obat Keras', 'Salep oles untuk gatal gatal', 35000, 90, '1765302340_4647.jpeg', '2025-12-09 17:44:42'),
(13, 'Obat Batuk', 'obat bebas', '', 25000, 90, '1765304424_download.jpeg', '2025-12-09 18:20:24'),
(14, 'Mylanta', 'obat bebas', '', 25000, 90, '1765304515_8800.jpeg', '2025-12-09 18:21:46'),
(15, 'Amoxicillin', 'obat keras', '', 15000, 90, '1765304628_szAsqsm1mRCZRU99RJMBtOh3H7Kk1t7IagUlIkc7.jpg', '2025-12-09 18:23:48'),
(16, 'SImvastatin', 'obat keras', '', 12000, 90, '1765304683_1699237066_simva_10_samphar-removebg-preview.png', '2025-12-09 18:24:43'),
(17, 'Obat tetes mata', 'obat keras', '', 30000, 90, '1765304742_RohtoObatTetesMataIritasiRingan1_ff541253-7f95-44d5-b6db-cc3b9fdecaf6_900x900.jpeg', '2025-12-09 18:25:42'),
(18, 'Minyak Ikan/Omega-3', 'Vitamin & Suplemen', '', 125000, 90, '1765304889_6-merek-minyak-ikan-terbaik-untuk-menjaga-kesehatan-1-alodokter.jpg', '2025-12-09 18:28:09'),
(19, 'Calsium D Redoxon', 'Vitamin & Suplemen', '', 50000, 90, '1765304989_images.jpeg', '2025-12-09 18:29:49'),
(20, 'Zinc', 'Vitamin & Suplemen', '', 35000, 90, '1765305054_1659794970_621f3a3b5c4c6021e0039d07.jpeg', '2025-12-09 18:30:54'),
(21, 'Madu TJ', 'herbal', '', 45000, 89, '1765305117_1660100191_madu_murni_tj_250_gram.jpeg', '2025-12-09 18:31:57'),
(22, 'Ekstrak Jahe Instan', 'herbal', '', 35000, 90, '1765305233_Zingiber-officinale-R.-Jahe-merah-1.png', '2025-12-09 18:33:53'),
(23, 'Teh Herbal', 'herbal', '', 65000, 90, '1765305365_2339c95d68154717a24b2f8c31fc07fd~tplv-aphluv4xwc-resize-webp_800_800.webp', '2025-12-09 18:36:05'),
(24, 'Kapsul Obat Herbal', 'herbal', '', 70000, 90, '1765305487_1716953451_diabemed_24_kapsul.png', '2025-12-09 18:38:07'),
(25, 'Termometer Digital', 'alat kesehatan', '', 60000, 90, '1765305571_download (1).jpeg', '2025-12-09 18:39:31'),
(26, 'Masker Medis', 'alat kesehatan', '', 30000, 90, '1765305644_W9fjlA9ncatRLY1REFJmRIha6u1Eohq2EeaCc9to.jpg', '2025-12-09 18:40:44'),
(27, 'Alat Tes Kehamilan', 'alat kesehatan', '', 25000, 90, '1765305694_915f8c1610e4b96153331bd95f9120be.jpg', '2025-12-09 18:41:34'),
(28, 'Tensimeter', 'alat kesehatan', '', 550000, 90, '1765305745_download (2).jpeg', '2025-12-09 18:42:25'),
(29, 'Kotak P3K Mini', 'alat kesehatan', '', 70000, 90, '1765305805_download (3).jpeg', '2025-12-09 18:43:25'),
(30, 'Diapet', 'obat bebas', '', 8000, 90, '1765305947_download (4).jpeg', '2025-12-09 18:45:47'),
(31, 'Ibuprofen', 'obat keras', '', 10000, 90, '1765305999_download (5).jpeg', '2025-12-09 18:46:39'),
(32, 'Amlodipine', 'obat keras', '', 10000, 90, '1765306078_download (6).jpeg', '2025-12-09 18:47:58'),
(33, 'Lotaradine', 'obat keras', '', 18000, 90, '1765306164_download (7).jpeg', '2025-12-09 18:49:24'),
(34, 'Suplemen Kolagen', 'Vitamin & Suplemen', '', 170000, 90, '1765306237_aa9f57222180ea08adeee889df9c73ee.png', '2025-12-09 18:50:37'),
(35, 'Vitamin B Kompleks', 'Vitamin & Suplemen', '', 60000, 90, '1765306281_download (8).jpeg', '2025-12-09 18:51:21'),
(36, 'Suplemen Probiotik', 'Vitamin & Suplemen', '', 80000, 90, '1765306329_download (9).jpeg', '2025-12-09 18:52:09'),
(37, 'Suplemen Penambah Nafsu Makan', 'Vitamin & Suplemen', '', 60000, 88, '1765306403_download (10).jpeg', '2025-12-09 18:53:23'),
(38, 'Cod Liver Oil', 'Vitamin & Suplemen', '', 120000, 90, '1765306476_download (11).jpeg', '2025-12-09 18:54:36'),
(39, 'Kapsul Minyak Zaitun', 'herbal', '', 750000, 90, '1765306553_1659769316_5fb37c3a41ab59059e8684a5.jpeg', '2025-12-09 18:55:53'),
(40, 'Larutan Cap Kaki TIga', 'herbal', '', 7000, 90, '1765306609_larutan-cap-kaki-tiga-yang-terbukti-ampuh-atasi-panas-dalam.jpg', '2025-12-09 18:56:49'),
(41, 'Teh Daun Jati', 'herbal', '', 28000, 90, '1765306654_download (12).jpeg', '2025-12-09 18:57:35'),
(42, 'Kasa Steril', 'alat kesehatan', '', 17000, 89, '1765306712_download (13).jpeg', '2025-12-09 18:58:32'),
(43, 'botol Kompres', 'alat kesehatan', '', 40000, 90, '1765306758_download (14).jpeg', '2025-12-09 18:59:18'),
(44, 'Hansaplast', 'alat kesehatan', '', 37000, 90, '1765306811_download (15).jpeg', '2025-12-09 19:00:11');

-- --------------------------------------------------------

--
-- Struktur dari tabel `transaksi`
--

CREATE TABLE `transaksi` (
  `id` int NOT NULL,
  `customer_id` int NOT NULL,
  `total` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `STATUS` varchar(30) DEFAULT 'Selesai',
  `catatan` text,
  `customer_phone` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `transaksi`
--

INSERT INTO `transaksi` (`id`, `customer_id`, `total`, `created_at`, `STATUS`, `catatan`, `customer_phone`) VALUES
(1, 1, 25000, '2025-12-02 16:58:12', 'Selesai', NULL, NULL),
(2, 1, 500000, '2025-12-02 16:59:34', 'Selesai', NULL, NULL),
(3, 1, 315000, '2025-12-02 17:11:02', 'Selesai', NULL, NULL),
(4, 1, 5000, '2025-12-02 17:21:54', 'Selesai', NULL, NULL),
(5, 1, 5000, '2025-12-02 17:25:32', 'Selesai', NULL, NULL),
(6, 1, 100000, '2025-12-02 17:25:59', 'Selesai', NULL, NULL),
(7, 1, 5000, '2025-12-02 17:28:08', 'Selesai', NULL, NULL),
(8, 1, 5000, '2025-12-02 17:36:01', 'Selesai', NULL, NULL),
(9, 1, 5000, '2025-12-02 17:56:43', 'Selesai', NULL, NULL),
(10, 1, 5000, '2025-12-02 18:22:42', 'Selesai', 'cepat cepat', NULL),
(11, 1, 100000, '2025-12-02 18:49:49', 'Selesai', '', NULL),
(12, 1, 134000, '2025-12-03 10:41:29', 'Selesai', 'pp', '0986'),
(13, 1, 101000, '2025-12-03 10:42:17', 'Selesai', 'ahdasdas', '123123'),
(14, 1, 5000, '2025-12-03 17:06:14', 'Selesai', 'aku mau cepat', '0888'),
(15, 1, 60000, '2025-12-07 07:42:20', 'Selesai', 'asdaca', '00912080'),
(16, 1, 4000, '2025-12-08 14:55:33', 'Selesai', 'joiki', '0812234345234'),
(17, 1, 182000, '2025-12-09 19:05:23', 'Selesai', 'tolong datang lebih cepat', '0812234345234');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `nama`, `username`, `email`, `password_hash`, `created_at`) VALUES
(1, 'Test akun', 'Test', 'fasyasatya226@gmail.com', '$2y$10$NwvMLkqwLlQFv4Y4xhYpVOJIrCYMrTnI05T9Vgmr1nudu6jejcgaW', '2025-11-30 17:08:57');

--
-- Indeks untuk tabel yang dibuang
--

--
-- Indeks untuk tabel `banners`
--
ALTER TABLE `banners`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slot` (`slot`);

--
-- Indeks untuk tabel `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indeks untuk tabel `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `keranjang`
--
ALTER TABLE `keranjang`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `obat_id` (`obat_id`);

--
-- Indeks untuk tabel `obat`
--
ALTER TABLE `obat`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `banners`
--
ALTER TABLE `banners`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT untuk tabel `keranjang`
--
ALTER TABLE `keranjang`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT untuk tabel `obat`
--
ALTER TABLE `obat`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `keranjang`
--
ALTER TABLE `keranjang`
  ADD CONSTRAINT `keranjang_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `keranjang_ibfk_2` FOREIGN KEY (`obat_id`) REFERENCES `obat` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
