-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 02, 2026 at 02:38 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `secondhand_marketplace`
--

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`) VALUES
(1, 'Iphone Second', NULL),
(2, 'Samsung Second', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `email_logs`
--

CREATE TABLE `email_logs` (
  `id` int(11) NOT NULL,
  `to_email` varchar(255) NOT NULL,
  `to_name` varchar(100) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `trigger_event` varchar(100) NOT NULL,
  `status` enum('sent','failed') DEFAULT 'sent',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `email_logs`
--

INSERT INTO `email_logs` (`id`, `to_email`, `to_name`, `subject`, `message`, `trigger_event`, `status`, `created_at`) VALUES
(1, 'ilham@gmail.com', 'ilham', 'Konfirmasi Pesanan #1 - SecondHand Marketplace', 'Halo ilham,\n\nPesanan kamu #1 senilai Rp 10.007.999 telah berhasil dibuat.\nSilakan lakukan pembayaran dalam 24 jam.\n\nTerima kasih telah berbelanja di SecondHand Marketplace!', 'order_created', 'sent', '2026-06-30 01:48:50'),
(2, 'ilham@gmail.com', 'ilham', 'Pembayaran Dikonfirmasi #1 - SecondHand Marketplace', 'Halo ilham,\n\nPembayaran pesanan #1 kamu telah dikonfirmasi.\nPenjual akan segera memproses pesananmu.\n\nTerima kasih telah berbelanja di SecondHand Marketplace!', 'payment_verified', 'sent', '2026-06-30 02:35:15'),
(3, 'ilham@gmail.com', 'ilham', 'Pesanan Dikirim #1 - SecondHand Marketplace', 'Halo ilham,\n\nPesanan #1 sudah dikirim via SiCepat.\nNo. Resi: SC1234567890\nEstimasi tiba 1-7 hari kerja.\n\nTerima kasih telah berbelanja di SecondHand Marketplace!', 'order_shipped', 'sent', '2026-06-30 02:47:29'),
(4, 'ilham@gmail.com', 'ilham', 'Pembayaran Dikonfirmasi #2 - SecondHand Marketplace', 'Halo ilham,\n\nPembayaran pesanan #2 kamu telah dikonfirmasi.\nPenjual akan segera memproses pesananmu.\n\nTerima kasih telah berbelanja di SecondHand Marketplace!', 'payment_verified', 'sent', '2026-06-30 02:57:45'),
(5, 'ilham@gmail.com', 'ilham', 'Pesanan Dikirim #2 - SecondHand Marketplace', 'Halo ilham,\n\nPesanan #2 sudah dikirim via JNE.\nNo. Resi: JNE1234567851\nEstimasi tiba 1-7 hari kerja.\n\nTerima kasih telah berbelanja di SecondHand Marketplace!', 'order_shipped', 'sent', '2026-06-30 02:59:13'),
(6, 'ilham@gmail.com', 'ilham', 'Pembayaran Dikonfirmasi #4 - Harta Karun', 'Halo ilham,\n\nPembayaran pesanan #4 kamu telah dikonfirmasi.\nPenjual akan segera memproses pesananmu.\n\nTerima kasih telah berbelanja di Harta Karun!', 'payment_verified', 'sent', '2026-07-01 14:40:52'),
(7, 'ilham@gmail.com', 'ilham', 'Pesanan Dikirim #4 - Harta Karun', 'Halo ilham,\n\nPesanan #4 sudah dikirim via J&amp;T.\nNo. Resi: JNT1234567777\nEstimasi tiba 1-7 hari kerja.\n\nTerima kasih telah berbelanja di Harta Karun!', 'order_shipped', 'sent', '2026-07-01 14:43:20'),
(8, 'ilham@gmail.com', 'ilham', 'Pembayaran Dikonfirmasi #5 - Harta Karun', 'Halo ilham,\n\nPembayaran pesanan #5 kamu telah dikonfirmasi.\nPenjual akan segera memproses pesananmu.\n\nTerima kasih telah berbelanja di Harta Karun!', 'payment_verified', 'sent', '2026-07-02 00:30:15'),
(9, 'ilham@gmail.com', 'ilham', 'Pesanan Dikirim #5 - Harta Karun', 'Halo ilham,\n\nPesanan #5 sudah dikirim via J&amp;T.\nNo. Resi: JNT1234567755\nEstimasi tiba 1-7 hari kerja.\n\nTerima kasih telah berbelanja di Harta Karun!', 'order_shipped', 'sent', '2026-07-02 00:32:04'),
(10, 'zerix@gmail.com', 'Zerix Allen', 'Selamat Datang di Harta Karun!', 'Halo Zerix Allen,\n\nAkun kamu sebagai Penjual telah berhasil dibuat.\nSelamat berbelanja/berjualan di Harta Karun!\n\nTemukan harta karunmu sekarang!', 'register', 'sent', '2026-07-02 00:37:19');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `message`, `is_read`, `created_at`) VALUES
(1, 1, 'Pesanan #1 berhasil dibuat. Total: Rp 10.007.999', 1, '2026-06-30 01:48:50'),
(2, 1, 'Pembayaran untuk Order #1 telah diverifikasi. Pesanan sedang diproses.', 1, '2026-06-30 02:35:15'),
(3, 2, 'Ada pesanan baru (#1) yang sudah dibayar dan siap diproses!', 0, '2026-06-30 02:35:15'),
(4, 1, 'Pesanan #1 telah dikirim via SiCepat. No. Resi: SC1234567890', 1, '2026-06-30 02:47:29'),
(5, 1, 'Pesanan #2 berhasil dibuat. Total: Rp 10.007.999', 1, '2026-06-30 02:55:58'),
(6, 1, 'Pembayaran untuk Order #2 telah diverifikasi. Pesanan sedang diproses.', 1, '2026-06-30 02:57:45'),
(7, 2, 'Ada pesanan baru (#2) yang sudah dibayar dan siap diproses!', 0, '2026-06-30 02:57:45'),
(8, 1, 'Pesanan #2 telah dikirim via JNE. No. Resi: JNE1234567851', 1, '2026-06-30 02:59:13'),
(9, 2, 'Pembeli memberikan review untuk produk #6: 4 bintang', 0, '2026-06-30 03:06:41'),
(10, 2, 'Pembeli memberikan review untuk produk #7: 5 bintang', 0, '2026-06-30 03:06:53'),
(11, 1, 'Pesanan #3 berhasil dibuat. Total: Rp 9.708.000', 1, '2026-06-30 03:59:59'),
(12, 1, 'Pesanan #4 berhasil dibuat. Total: Rp 5.508.000', 1, '2026-07-01 14:37:39'),
(13, 1, 'Pembayaran untuk Order #4 telah diverifikasi. Pesanan sedang diproses.', 1, '2026-07-01 14:40:52'),
(14, 2, 'Ada pesanan baru (#4) yang sudah dibayar dan siap diproses!', 0, '2026-07-01 14:40:52'),
(15, 1, 'Pesanan #4 telah dikirim via J&amp;T. No. Resi: JNT1234567777', 1, '2026-07-01 14:43:20'),
(16, 2, 'Pembeli memberikan review untuk produk #9: 5 bintang', 0, '2026-07-02 00:23:46'),
(17, 1, 'Pesanan #5 berhasil dibuat. Total: Rp 9.708.000', 1, '2026-07-02 00:27:27'),
(18, 1, 'Pembayaran untuk Order #5 telah diverifikasi. Pesanan sedang diproses.', 1, '2026-07-02 00:30:15'),
(19, 2, 'Ada pesanan baru (#5) yang sudah dibayar dan siap diproses!', 0, '2026-07-02 00:30:15'),
(20, 1, 'Pesanan #5 telah dikirim via J&amp;T. No. Resi: JNT1234567755', 1, '2026-07-02 00:32:04');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `total_amount` decimal(12,2) NOT NULL,
  `shipping_cost` int(11) DEFAULT 0,
  `shipping_address` text DEFAULT NULL,
  `receiver_name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `city` varchar(50) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `resi_number` varchar(50) DEFAULT NULL,
  `shipper_name` varchar(100) DEFAULT NULL,
  `shipped_at` datetime DEFAULT NULL,
  `status` enum('pending','paid','processing','shipped','completed','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `buyer_id`, `total_amount`, `shipping_cost`, `shipping_address`, `receiver_name`, `phone`, `city`, `payment_method`, `resi_number`, `shipper_name`, `shipped_at`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 10007999.00, 8000, 'Jl. Raya Perjuangan No.81, RT.003/RW.002, Marga Mulya, Kec. Bekasi Utara, Kota Bks, Jawa Barat 17143', 'ilham', '085776171856', 'Bekasi', 'cod', 'SC1234567890', 'SiCepat', '2026-06-30 09:47:29', 'completed', '2026-06-30 01:48:50', '2026-06-30 02:52:43'),
(2, 1, 10007999.00, 8000, 'Jl. Raya Perjuangan No.81, RT.003/RW.002, Marga Mulya, Kec. Bekasi Utara, Kota Bks, Jawa Barat 17143', 'ilham', '085776171856', 'Bekasi', 'cod', 'JNE1234567851', 'JNE', '2026-06-30 09:59:13', 'completed', '2026-06-30 02:55:58', '2026-06-30 02:59:48'),
(3, 1, 9708000.00, 8000, 'Jl. Raya Perjuangan No.81, RT.003/RW.002, Marga Mulya, Kec. Bekasi Utara, Kota Bks, Jawa Barat 17143', 'ilham', '085776171856', 'Bekasi', 'cod', NULL, NULL, NULL, 'cancelled', '2026-06-30 03:59:59', '2026-06-30 04:00:20'),
(4, 1, 5508000.00, 8000, 'Jl. Rumah saya jauh, blok f7 no 07', 'ilham', '085776171856', 'Bekasi', 'transfer', 'JNT1234567777', 'J&amp;T', '2026-07-01 21:43:20', 'completed', '2026-07-01 14:37:39', '2026-07-01 14:43:56'),
(5, 1, 9708000.00, 8000, 'Jl. Rumah saya jauh, blok f7 no 07', 'ilham', '085776171856', 'Bekasi', 'transfer', 'JNT1234567755', 'J&amp;T', '2026-07-02 07:32:04', 'completed', '2026-07-02 00:27:27', '2026-07-02 00:33:03');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `price`) VALUES
(1, 1, 6, 1, 9999999.00),
(2, 2, 7, 1, 9999999.00),
(3, 3, 8, 1, 9700000.00),
(4, 4, 9, 1, 5500000.00),
(5, 5, 8, 1, 9700000.00);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_proof` varchar(255) DEFAULT NULL,
  `proof` varchar(255) DEFAULT NULL,
  `status` enum('pending','verified','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `order_id`, `payment_method`, `payment_proof`, `proof`, `status`, `created_at`) VALUES
(1, 1, 'transfer_bca', 'payment_1_1782786525.png', NULL, 'verified', '2026-06-30 02:28:32'),
(2, 2, 'transfer_bca', 'payment_2_1782788188.png', NULL, 'verified', '2026-06-30 02:56:28'),
(3, 4, 'transfer_bca', 'payment_4_1782916692.png', NULL, 'verified', '2026-07-01 14:38:12'),
(4, 5, 'transfer_mandiri', 'payment_5_1782952082.png', NULL, 'verified', '2026-07-02 00:28:02');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(12,2) NOT NULL,
  `stock` int(11) DEFAULT 1,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('available','sold') DEFAULT 'available',
  `condition_status` enum('new','used') NOT NULL DEFAULT 'used',
  `condition_note` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `seller_id`, `category_id`, `name`, `description`, `price`, `stock`, `image`, `created_at`, `status`, `condition_status`, `condition_note`) VALUES
(6, 2, 1, 'Iphone 11 lecet gak ngaruh', 'Lecet dikit gak ngaruh bray, beli ajee', 9999999.00, 0, 'product_1782783765_6a431f1550b72.jpg', '2026-06-29 15:07:00', 'sold', 'used', 'Lecet'),
(7, 2, 1, 'Iphone 11 Exclusive Black', 'Langsung checkout mulus brayy', 9999999.00, 0, 'product_1782783951_6a431fcf3ad9b.jpg', '2026-06-30 01:45:51', 'sold', 'new', 'Mulus'),
(8, 2, 1, 'Iphone 11 White', 'Halus mulus langsung checkout aja brayyy', 9700000.00, 0, 'product_1782791787_6a433e6b3b782.jpg', '2026-06-30 03:56:27', 'sold', 'used', 'Mulus'),
(9, 2, 2, 'Samsung A55 Purple', 'Mulus bangettt anjingg', 5500000.00, 0, 'product_1782791846_6a433ea6da5ff.jpg', '2026-06-30 03:57:26', 'sold', 'used', 'Mulus');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `rating` int(11) DEFAULT NULL CHECK (`rating` between 1 and 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `product_id`, `order_id`, `user_id`, `rating`, `comment`, `created_at`) VALUES
(1, 6, 1, 1, 4, 'Lumayan lahhh', '2026-06-30 03:06:41'),
(2, 7, 2, 1, 5, 'Mantapp anjingggg', '2026-06-30 03:06:53'),
(3, 9, 4, 1, 5, 'Gokill bangg', '2026-07-02 00:23:46');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','seller','buyer') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'ilham', 'ilham@gmail.com', '$2y$10$B289vD1MHOrpD1EWkPbZuOjHWDaeMKYZ1NTp8vqW0/6dq9k3oY3je', 'buyer', '2026-06-08 23:46:34'),
(2, 'adlan', 'adlan@gmail.com', '$2y$10$qe7HtFsuDuuNMdWggVcknuTlycwCWx0uez1aeQO8V06r/4eBeX.OO', 'seller', '2026-06-08 23:46:50'),
(3, 'admin', 'admin@gmail.com', '$2y$10$6Au45/ksZeUNUEPDMo4bLu6tl4MPEWk3dJDrz4fuxdht676lFBcH2', 'admin', '2026-06-08 23:49:55'),
(4, 'Zerix Allen', 'zerix@gmail.com', '$2y$10$Nesw2STU52YzF43R8kD8mO96N.Wwl5VQ3kTk0s21tdluVF13lYuem', 'seller', '2026-07-02 00:37:19');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `email_logs`
--
ALTER TABLE `email_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `buyer_id` (`buyer_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `seller_id` (`seller_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `email_logs`
--
ALTER TABLE `email_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `products_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
