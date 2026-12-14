-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 12, 2026 at 10:36 AM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `fimura_cafe`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `user_name` varchar(100) NOT NULL,
  `user_role` varchar(30) NOT NULL,
  `shift_label` varchar(40) DEFAULT '-',
  `action_type` varchar(60) NOT NULL,
  `target_code` varchar(60) DEFAULT '',
  `description` text NOT NULL,
  `severity` enum('info','warning','danger') NOT NULL DEFAULT 'info',
  `ip_address` varchar(45) DEFAULT '',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_logs`
--


-- --------------------------------------------------------

--
-- Table structure for table `cafe_events`
--

CREATE TABLE `cafe_events` (
  `id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `category` enum('Live Music','Workshop','Event Spesial') NOT NULL DEFAULT 'Live Music',
  `event_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time DEFAULT NULL,
  `performer` varchar(120) DEFAULT '',
  `location` varchar(100) DEFAULT 'Area Indoor & Teras Fimura',
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cafe_events`
--

INSERT INTO `cafe_events` (`id`, `title`, `category`, `event_date`, `start_time`, `end_time`, `performer`, `location`, `description`, `image`, `is_active`, `created_at`) VALUES
(1, 'Akustik Malam Akhir Pekan', 'Live Music', '2026-12-07', '19:00:00', '21:30:00', 'Loka Akustik Makassar', 'Teras Outdoor Fimura', 'Sesi musik akustik santai menemani makan malam, camilan hangat, dan obrolan akhir pekan bersama sahabat.', 'event_livemusic.jpg', 1, '2026-12-05 05:37:14'),
(2, 'Workshop Pastry & Menghias Camilan Rumahan', 'Workshop', '2026-12-10', '14:00:00', '16:30:00', 'Chef Dapur Fimura Cafe', 'Ruang Dapur & Meja Kreasi', 'Belajar langsung teknik memanggang pastry renyah dan menghias camilan manis. Sudah termasuk bahan dan hasil kreasi dibawa pulang.', 'event_workshop.jpg', 1, '2026-12-05 05:37:14'),
(3, 'Malam Jazz & Santai Bersama', 'Live Music', '2026-12-13', '19:30:00', '22:00:00', 'Trio Nada Makassar', 'Area Indoor Utama', 'Alunan musik jazz hangat di ruang indoor Fimura untuk melepas penat sambil menikmati makan malam dan minuman segar.', 'event_jazz.jpg', 1, '2026-12-05 05:37:14'),
(4, 'Diskusi Buku & Ngobrol Bisnis Kreatif', 'Event Spesial', '2026-12-15', '16:00:00', '18:30:00', 'Komunitas Kreatif Makassar', 'Ruang Meeting Fimura', 'Terbuka untuk mahasiswa dan umum. Berbagi gagasan seputar bisnis kreatif, desain, dan literasi di suasana santai.', 'event_diskusi.jpg', 1, '2026-12-05 05:37:14');

-- --------------------------------------------------------

--
-- Table structure for table `cafe_reviews`
--

CREATE TABLE `cafe_reviews` (
  `id` int(11) NOT NULL,
  `reviewer_name` varchar(100) NOT NULL,
  `rating` tinyint(4) NOT NULL DEFAULT 5,
  `comment` text NOT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cafe_reviews`
--


-- --------------------------------------------------------

--
-- Table structure for table `cafe_tables`
--

CREATE TABLE `cafe_tables` (
  `id` int(11) NOT NULL,
  `table_code` varchar(20) NOT NULL,
  `table_name` varchar(50) NOT NULL,
  `area` varchar(50) NOT NULL DEFAULT 'Indoor',
  `capacity` int(11) NOT NULL DEFAULT 4,
  `status` enum('Kosong','Dipesan','Terisi') NOT NULL DEFAULT 'Kosong',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cafe_tables`
--

INSERT INTO `cafe_tables` (`id`, `table_code`, `table_name`, `area`, `capacity`, `status`, `created_at`) VALUES
(1, 'M-01', 'Meja 01', 'Indoor', 2, 'Tersedia', '2026-12-05 05:36:32'),
(3, 'M-03', 'Meja 03', 'Indoor', 4, 'Tersedia', '2026-12-05 05:36:32'),
(4, 'M-04', 'Meja 04', 'Window', 4, 'Tersedia', '2026-12-05 05:36:32'),
(5, 'M-05', 'Meja 05', 'Outdoor', 6, 'Kosong', '2026-12-05 05:36:32'),
(6, 'M-06', 'Meja 06', 'Meeting', 8, 'Kosong', '2026-12-05 05:36:32'),
(7, 'M-07', 'Meja 07', 'Meeting', 20, 'Kosong', '2026-12-05 06:27:18'),
(8, 'M-02', 'Meja 02', 'Smoking', 15, 'Kosong', '2026-12-05 06:27:49'),
(9, 'M-08', 'Meja 08', 'VIP', 8, 'Kosong', '2026-12-05 06:28:28'),
(10, 'M-09', 'Meja 09', 'VVIP', 10, 'Kosong', '2026-12-05 06:28:49'),
(11, 'M-10', 'Meja 10', 'Bar', 5, 'Kosong', '2026-12-05 06:29:38');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(60) NOT NULL,
  `slug` varchar(60) NOT NULL,
  `video_key` varchar(40) NOT NULL DEFAULT 'kopi',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `video_key`, `created_at`) VALUES
(1, 'Kopi', 'kopi', 'kopi', '2026-12-05 05:36:32'),
(2, 'Non-Kopi', 'non-kopi', 'spesial', '2026-12-05 05:36:32'),
(3, 'Makanan Berat', 'makanan-berat', 'makanan', '2026-12-05 05:36:32'),
(4, 'Camilan', 'camilan', 'spesial', '2026-12-05 05:36:32');

-- --------------------------------------------------------

--
-- Table structure for table `gallery_photos`
--

CREATE TABLE `gallery_photos` (
  `id` int(11) NOT NULL,
  `title` varchar(120) NOT NULL,
  `caption` varchar(255) DEFAULT '',
  `image` varchar(255) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gallery_photos`
--

INSERT INTO `gallery_photos` (`id`, `title`, `caption`, `image`, `sort_order`, `is_active`, `created_at`) VALUES
(1, 'Ruang Duduk Indoor Fimura', 'Meja kayu hangat dan pencahayaan tenang untuk bersantai maupun bekerja.', 'galeri_1.jpg', 1, 1, '2026-12-05 05:37:14'),
(2, 'Meja Temu & Diskusi', 'Berbagi kopi seduh manual, camilan hangat, dan cerita panjang bersama teman.', 'galeri_2.jpg', 2, 1, '2026-12-05 05:37:14'),
(3, 'Racikan Latte Art Harian', 'Microfoam lembut dituang langsung oleh barista dari meja bar Fimura.', 'galeri_3.jpg', 3, 1, '2026-12-05 05:37:14'),
(4, 'Sudut Jendela Pagi', 'Cahaya alami di tepi jendela, favorit pengunjung di jam buka pagi.', 'galeri_4.jpg', 4, 1, '2026-12-05 05:37:14'),
(5, 'Meja Bar & Mesin Espresso', 'Pusat racikan espresso dan minuman signature Fimura Cafe.', 'galeri_5.jpg', 5, 1, '2026-12-05 05:37:14'),
(6, 'Area Terang & Biji Sangrai', 'Ruang terbuka bergaya minimalis dengan koleksi biji kopi Nusantara.', 'galeri_6.jpg', 6, 1, '2026-12-05 05:37:14');

-- --------------------------------------------------------

--
-- Table structure for table `menus`
--

CREATE TABLE `menus` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `price` int(11) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `menus`
--

INSERT INTO `menus` (`id`, `category_id`, `name`, `description`, `price`, `image`, `is_available`, `created_at`) VALUES
(1, 1, 'Cappuccino Fimura', 'Espresso house blend dengan microfoam susu lembut dan taburan cokelat.', 26000, 'menu_1.jpg', 1, '2026-12-05 05:36:32'),
(2, 1, 'Kopi Susu Gula Aren', 'Perpaduan espresso arabika, gula aren organik, dan susu segar creamy.', 24000, 'menu_2.jpg', 1, '2026-12-05 05:36:32'),
(3, 1, 'V60 Single Origin', 'Kopi seduh manual biji Gayo pilihan dengan aroma floral dan karamel.', 28000, 'menu_3.jpg', 1, '2026-12-05 05:36:32'),
(4, 2, 'Matcha Latte Ceremonial', 'Teh hijau Jepang murni dengan susu lembut, tersedia hangat atau dingin.', 29000, 'menu_4.jpg', 1, '2026-12-05 05:36:32'),
(5, 2, 'Lychee Tea Sparkle', 'Teh hitam dingin menyegarkan dengan buah leci asli dan daun mint.', 25000, 'menu_5.jpg', 1, '2026-12-05 05:36:32'),
(6, 3, 'Nasi Ayam Sambal Matah', 'Ayam goreng crispy disajikan hangat bersama nasi pulen dan sambal matah.', 38000, 'menu_20261205141217_190d23b8.jpg', 1, '2026-12-05 05:36:32'),
(7, 3, 'Beef Rice Bowl Teriyaki', 'Irisan daging sapi empuk saus teriyaki rumahan dengan telur setengah matang.', 42000, 'menu_7.jpg', 1, '2026-12-05 05:36:32'),
(8, 3, 'Aglio Olio Smoked Beef', 'Pasta spaghetti tumis bawang putih, cabai kering, dan daging asap.', 39000, 'menu_8.jpg', 1, '2026-12-05 05:36:32'),
(9, 4, 'Almond Butter Croissant', 'Pastry renyah berlapis mentega dengan taburan kacang almond panggang.', 24000, 'menu_20261205140200_3f7f3550.jpg', 1, '2026-12-05 05:36:32'),
(10, 4, 'Truffle French Fries', 'Kentang goreng renyah beraroma minyak truffle dengan keju parmesan.', 26000, 'menu_20261205140215_91a9a7f3.jpg', 1, '2026-12-05 05:36:32');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `target_roles` varchar(60) NOT NULL DEFAULT 'owner,admin,kasir',
  `title` varchar(120) NOT NULL,
  `message` varchar(255) NOT NULL,
  `link` varchar(200) DEFAULT '/dashboard/index.php',
  `type` enum('order','reservation','shift','alert','info') NOT NULL DEFAULT 'info',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--


-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `order_code` varchar(20) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_phone` varchar(30) NOT NULL,
  `order_type` enum('Dine-in','Takeaway','Pre-Order Reservasi') NOT NULL DEFAULT 'Dine-in',
  `reservation_id` int(11) DEFAULT NULL,
  `table_id` int(11) DEFAULT NULL,
  `total_amount` int(11) NOT NULL DEFAULT 0,
  `voucher_code` varchar(40) DEFAULT NULL,
  `discount_amount` int(11) NOT NULL DEFAULT 0,
  `payment_method` enum('Tunai','Transfer','QRIS') NOT NULL DEFAULT 'Tunai',
  `payment_status` enum('Belum Bayar','Menunggu Verifikasi','Lunas') NOT NULL DEFAULT 'Belum Bayar',
  `payment_proof` varchar(255) DEFAULT NULL,
  `status` enum('Diterima','Diproses','Siap','Selesai') NOT NULL DEFAULT 'Diterima',
  `note` varchar(255) DEFAULT '',
  `handled_by` int(11) DEFAULT NULL,
  `shift_session_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--


-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `menu_id` int(11) DEFAULT NULL,
  `menu_name` varchar(120) NOT NULL,
  `unit_price` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `subtotal` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--


-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

CREATE TABLE `reservations` (
  `id` int(11) NOT NULL,
  `reservation_code` varchar(20) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_phone` varchar(30) NOT NULL,
  `reservation_date` date NOT NULL,
  `reservation_time` time NOT NULL,
  `guest_count` int(11) NOT NULL,
  `reservation_fee` int(11) NOT NULL DEFAULT 0,
  `dp_amount` int(11) NOT NULL DEFAULT 0,
  `remaining_amount` int(11) NOT NULL DEFAULT 0,
  `dp_payment_method` enum('QRIS','Transfer','Tunai') NOT NULL DEFAULT 'QRIS',
  `dp_proof` varchar(255) DEFAULT NULL,
  `payment_status` enum('Belum DP','Menunggu Verifikasi DP','DP Lunas','Lunas') NOT NULL DEFAULT 'Belum DP',
  `settled_at` datetime DEFAULT NULL,
  `table_id` int(11) DEFAULT NULL,
  `status` enum('Menunggu','Disetujui','Check-in','Selesai','Batal','Batal (Tidak Hadir)','Ditolak') NOT NULL DEFAULT 'Menunggu',
  `note` varchar(255) DEFAULT '',
  `cancel_reason` varchar(255) DEFAULT '',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reservations`
--


-- --------------------------------------------------------

--
-- Table structure for table `shift_sessions`
--

CREATE TABLE `shift_sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `shift_type` enum('Pagi','Malam','Fleksibel') NOT NULL DEFAULT 'Pagi',
  `clock_in` datetime NOT NULL DEFAULT current_timestamp(),
  `clock_out` datetime DEFAULT NULL,
  `opening_cash` int(11) NOT NULL DEFAULT 200000,
  `system_cash_sales` int(11) NOT NULL DEFAULT 0,
  `system_noncash_sales` int(11) NOT NULL DEFAULT 0,
  `reported_cash` int(11) DEFAULT NULL,
  `discrepancy` int(11) NOT NULL DEFAULT 0,
  `notes` varchar(255) DEFAULT '',
  `status` enum('Aktif','Selesai','Selisih') NOT NULL DEFAULT 'Aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `shift_sessions`
--


-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `pass_ref` varchar(120) DEFAULT NULL,
  `role` enum('owner','admin','kasir') NOT NULL DEFAULT 'kasir',
  `shift_type` enum('Pagi','Malam','Fleksibel') NOT NULL DEFAULT 'Fleksibel',
  `shift_hours` varchar(40) NOT NULL DEFAULT '08:00 - 22:00',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--


-- --------------------------------------------------------

--
-- Table structure for table `vouchers`
--

CREATE TABLE `vouchers` (
  `id` int(11) NOT NULL,
  `code` varchar(40) NOT NULL,
  `title` varchar(120) NOT NULL,
  `description` varchar(255) DEFAULT '',
  `discount_type` enum('percent','fixed') NOT NULL DEFAULT 'percent',
  `discount_value` int(11) NOT NULL DEFAULT 10,
  `min_order` int(11) NOT NULL DEFAULT 0,
  `valid_until` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vouchers`
--

INSERT INTO `vouchers` (`id`, `code`, `title`, `description`, `discount_type`, `discount_value`, `min_order`, `valid_until`, `is_active`, `created_at`) VALUES
(1, 'NGOPIPAGI', 'Diskon Kopi Pagi 15%', 'Berlaku untuk pemesanan menu kopi dan pastry minimal belanja Rp 40.000.', 'percent', 15, 40000, '2027-01-19', 1, '2026-12-05 05:37:14'),
(2, 'FIMURA10K', 'Potongan Langsung Rp 10.000', 'Hemat Rp 10.000 untuk makan di tempat maupun pre-order dengan transaksi minimal Rp 60.000.', 'fixed', 10000, 60000, '2027-02-03', 1, '2026-12-05 05:37:14'),
(3, 'LIVEMUSIC20', 'Promo Malam Akustik 20%', 'Nikmati potongan 20% saat menghadiri jadwal Live Music & Workshop, minimal belanja Rp 80.000.', 'percent', 20, 80000, '2027-01-04', 1, '2026-12-05 05:37:14');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `cafe_events`
--
ALTER TABLE `cafe_events`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `cafe_reviews`
--
ALTER TABLE `cafe_reviews`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `cafe_tables`
--
ALTER TABLE `cafe_tables`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `table_code` (`table_code`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `gallery_photos`
--
ALTER TABLE `gallery_photos`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `menus`
--
ALTER TABLE `menus`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_menus_category` (`category_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_code` (`order_code`),
  ADD KEY `fk_orders_reservation` (`reservation_id`),
  ADD KEY `fk_orders_table` (`table_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_order_items_order` (`order_id`),
  ADD KEY `fk_order_items_menu` (`menu_id`);

--
-- Indexes for table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reservation_code` (`reservation_code`),
  ADD KEY `fk_reservations_table` (`table_id`);

--
-- Indexes for table `shift_sessions`
--
ALTER TABLE `shift_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_shift_user` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `vouchers`
--
ALTER TABLE `vouchers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=96;

--
-- AUTO_INCREMENT for table `cafe_events`
--
ALTER TABLE `cafe_events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `cafe_reviews`
--
ALTER TABLE `cafe_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `cafe_tables`
--
ALTER TABLE `cafe_tables`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `gallery_photos`
--
ALTER TABLE `gallery_photos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `menus`
--
ALTER TABLE `menus`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `shift_sessions`
--
ALTER TABLE `shift_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `vouchers`
--
ALTER TABLE `vouchers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `menus`
--
ALTER TABLE `menus`
  ADD CONSTRAINT `fk_menus_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_orders_table` FOREIGN KEY (`table_id`) REFERENCES `cafe_tables` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_items_menu` FOREIGN KEY (`menu_id`) REFERENCES `menus` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `fk_reservations_table` FOREIGN KEY (`table_id`) REFERENCES `cafe_tables` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `shift_sessions`
--
ALTER TABLE `shift_sessions`
  ADD CONSTRAINT `fk_shift_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
