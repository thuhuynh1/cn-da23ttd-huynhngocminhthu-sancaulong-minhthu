-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 03, 2026 at 09:12 AM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sancaulong`
--

-- --------------------------------------------------------

--
-- Table structure for table `action_logs`
--

CREATE TABLE `action_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `entity_type` varchar(50) DEFAULT NULL,
  `entity_id` int(10) UNSIGNED DEFAULT NULL,
  `description` varchar(500) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `action_logs`
--

INSERT INTO `action_logs` (`id`, `user_id`, `action`, `entity_type`, `entity_id`, `description`, `ip_address`, `created_at`) VALUES
(214, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', '::1', '2026-11-24 20:00:15'),
(215, 26, 'CREATE_USER', 'users', NULL, 'Tạo tài khoản Phuc@gmail.com - customer', '::1', '2026-11-24 20:01:35'),
(216, 26, 'LOGOUT', NULL, NULL, 'Đăng xuất', '::1', '2026-11-24 20:01:42'),
(218, 28, 'CREATE_BOOKING', 'bookings', 77, 'Đặt sân: BK2611242D9456', '::1', '2026-11-24 20:02:58'),
(219, 28, 'CANCEL_BOOKING', 'bookings', 77, 'Hủy đơn: BK2611242D9456', '::1', '2026-11-24 20:03:28'),
(220, 28, 'LOGOUT', NULL, NULL, 'Đăng xuất', '::1', '2026-11-24 20:03:39'),
(221, 27, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', '::1', '2026-11-24 20:04:07'),
(222, 27, 'ADD_SERVICE', 'bookings', 76, 'Thêm dịch vụ vào đơn', '::1', '2026-11-24 20:05:01'),
(226, 27, 'LOGOUT', NULL, NULL, 'Đăng xuất', '::1', '2026-11-24 20:17:40'),
(245, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', '::1', '2026-11-26 07:10:57'),
(246, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', '::1', '2026-11-26 07:11:05'),
(247, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', '::1', '2026-11-26 07:11:23'),
(248, 26, 'LOGOUT', NULL, NULL, 'Đăng xuất', '::1', '2026-11-26 07:15:15'),
(249, 27, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', '::1', '2026-11-26 07:15:28'),
(250, 27, 'LOGOUT', NULL, NULL, 'Đăng xuất', '::1', '2026-11-26 07:16:35'),
(251, 28, 'LOGOUT', NULL, NULL, 'Đăng xuất', '::1', '2026-11-26 07:36:20'),
(252, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', '::1', '2026-11-26 07:36:33'),
(253, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', '::1', '2026-11-26 07:37:12'),
(254, 26, 'LOGOUT', NULL, NULL, 'Đăng xuất', '::1', '2026-11-26 07:43:05'),
(255, 28, 'LOGOUT', NULL, NULL, 'Đăng xuất', '::1', '2026-11-26 07:44:25'),
(256, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', '::1', '2026-11-26 07:44:38'),
(257, 26, 'CHECK_IN_BOOKING', 'bookings', 27, 'Nhận sân', '::1', '2026-11-26 07:45:25'),
(258, 26, 'RECORD_PAYMENT', 'bookings', 27, 'Ghi nhận thanh toán transfer: 70000 VND', '::1', '2026-11-26 07:45:52'),
(259, 26, 'ADD_SERVICE', 'bookings', 27, 'Thêm dịch vụ vào đơn', '::1', '2026-11-26 07:46:16'),
(260, 26, 'RECORD_PAYMENT', 'bookings', 27, 'Ghi nhận thanh toán transfer: 10000 VND', '::1', '2026-11-26 07:46:23'),
(261, 26, 'COMPLETE_BOOKING', 'bookings', 27, 'Kết thúc đơn', '::1', '2026-11-26 07:47:23'),
(262, 26, 'CREATE_BOOKING', 'bookings', 78, 'Nhân viên tạo đơn đặt hộ', '::1', '2026-11-26 07:48:59'),
(263, 26, 'RECORD_PAYMENT', 'bookings', 78, 'Ghi nhận thanh toán transfer: 120000 VND', '::1', '2026-11-26 07:49:19'),
(264, 26, 'CONFIRM_BOOKING', 'bookings', 78, 'Xác nhận đơn', '::1', '2026-11-26 07:49:21'),
(265, 26, 'CHECK_IN_BOOKING', 'bookings', 78, 'Nhận sân', '::1', '2026-11-26 07:49:24'),
(266, 26, 'COMPLETE_BOOKING', 'bookings', 78, 'Kết thúc đơn', '::1', '2026-11-26 07:49:27'),
(267, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', '::1', '2026-11-26 07:50:25'),
(268, 26, 'LOGOUT', NULL, NULL, 'Đăng xuất', '::1', '2026-11-26 07:56:23'),
(274, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', '::1', '2026-11-26 08:08:02'),
(329, 26, 'DELETE_CLOSURE', 'court_closures', 4, 'Xóa ngày đóng cửa: 2026-11-25', '::1', '2026-11-26 09:06:27'),
(330, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', '::1', '2026-11-26 18:27:22'),
(331, 26, 'LOGIN', 'users', 26, 'Đăng nhập thành công', '::1', '2026-11-26 18:27:22'),
(332, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', '::1', '2026-11-26 18:27:22'),
(333, 26, 'UPDATE_SERVICE', 'bookings', 76, 'Sửa số lượng dịch vụ', '::1', '2026-11-26 18:51:12'),
(334, 26, 'UPDATE_CONFIG', 'system_configs', NULL, 'cập nhật thông tin thanh toán', '::1', '2026-11-26 19:00:06'),
(335, 26, 'UPDATE_CONFIG', 'system_configs', NULL, 'cập nhật thông tin thanh toán', '::1', '2026-11-26 19:00:06'),
(336, 26, 'UPDATE_CONFIG', 'system_configs', NULL, 'cập nhật thông tin thanh toán', '::1', '2026-11-26 19:00:06'),
(337, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', '::1', '2026-11-26 19:05:09'),
(338, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', '::1', '2026-11-26 19:05:42'),
(339, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', '::1', '2026-11-26 19:09:59'),
(365, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', '::1', '2026-11-26 19:14:51'),
(407, 28, 'LOGOUT', NULL, NULL, 'Đăng xuất', NULL, '2026-11-27 13:43:21'),
(410, 27, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-27 13:43:32'),
(434, 27, 'LOGOUT', NULL, NULL, 'Đăng xuất', NULL, '2026-11-27 13:54:13'),
(435, 28, 'CREATE_BOOKING', 'bookings', 83, 'Đặt sân: BK261127ACE06A', NULL, '2026-11-27 13:54:34'),
(436, 28, 'REPORT_TRANSFER', 'bookings', 83, 'Khách báo đã chuyển khoản: BK261127ACE06A', NULL, '2026-11-27 13:55:10'),
(437, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-27 13:56:58'),
(438, 26, 'RECORD_PAYMENT', 'bookings', 83, 'Ghi nhận thanh toán transfer: 36000 VND', NULL, '2026-11-27 13:57:46'),
(439, 26, 'UPDATE_PRICE', 'price_rules', NULL, 'Cập nhật giá sân #1 - regular weekday: 5,000 VND', NULL, '2026-11-27 13:58:50'),
(440, 28, 'CREATE_BOOKING', 'bookings', 84, 'Đặt sân: BK26112745FA6A', NULL, '2026-11-27 13:59:16'),
(441, 28, 'CANCEL_BOOKING', 'bookings', 84, 'Hủy đơn: BK26112745FA6A', NULL, '2026-11-27 14:01:38'),
(442, 26, 'UPDATE_PRICE', 'price_rules', NULL, 'Cập nhật giá sân #1 - regular weekday: 60,000 VND', NULL, '2026-11-27 14:02:35'),
(443, 26, 'UPDATE_PRICE', 'price_rules', NULL, 'Cập nhật giá sân #1 - regular weekday: 61,000 VND', NULL, '2026-11-27 14:02:41'),
(444, 26, 'UPDATE_PRICE', 'price_rules', NULL, 'Cập nhật giá sân #1 - regular weekday: 60,000 VND', NULL, '2026-11-27 14:02:44'),
(445, 26, 'ADD_STOCK', 'services', 7, 'Nhập thêm 50 Quấn cán vợt (grip)', NULL, '2026-11-27 14:06:08'),
(446, 26, 'LOGOUT', NULL, NULL, 'Đăng xuất', NULL, '2026-11-27 14:06:23'),
(447, 27, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-27 14:06:39'),
(469, 28, 'LOGOUT', NULL, NULL, 'Đăng xuất', NULL, '2026-11-27 14:15:48'),
(472, 27, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-27 14:23:51'),
(473, 27, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-27 14:28:45'),
(474, 27, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-27 14:28:49'),
(480, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-28 12:37:22'),
(481, 26, 'LOGOUT', NULL, NULL, 'Đăng xuất', NULL, '2026-11-28 12:37:29'),
(482, 27, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-28 12:37:42'),
(483, 28, 'LOGOUT', NULL, NULL, 'Đăng xuất', NULL, '2026-11-28 12:49:43'),
(512, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-28 19:18:06'),
(513, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-28 19:18:12'),
(514, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-28 19:32:07'),
(515, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-28 19:32:11'),
(516, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-28 19:33:47'),
(517, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-28 19:35:53'),
(519, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-28 19:36:48'),
(521, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-28 19:38:49'),
(522, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-28 19:38:51'),
(523, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-28 19:38:58'),
(524, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-28 19:39:00'),
(525, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-28 19:40:38'),
(527, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-28 19:42:53'),
(528, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-28 19:43:47'),
(529, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-28 19:44:21'),
(530, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-28 19:44:34'),
(531, 26, 'LOGOUT', NULL, NULL, 'Đăng xuất', NULL, '2026-11-28 19:44:35'),
(533, 27, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-11-28 19:44:46'),
(534, 28, 'LOGOUT', NULL, NULL, 'Đăng xuất', NULL, '2026-12-01 10:29:20'),
(535, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-12-01 10:29:30'),
(536, 26, 'LOGOUT', NULL, NULL, 'Đăng xuất', NULL, '2026-12-01 10:31:00'),
(537, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-12-01 10:33:11'),
(538, 26, 'LOGOUT', NULL, NULL, 'Đăng xuất', NULL, '2026-12-01 10:39:56'),
(560, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-12-01 20:15:18'),
(565, 26, 'UPDATE_COURT', 'courts', 1, 'Sửa sân Sân 1 (code=SAN01)', NULL, '2026-12-01 20:44:54'),
(566, 26, 'UPDATE_COURT', 'courts', 2, 'Sửa sân Sân 2 (code=SAN02)', NULL, '2026-12-01 20:45:37'),
(567, 26, 'UPDATE_COURT', 'courts', 3, 'Sửa sân Sân 3 (code=SAN03)', NULL, '2026-12-01 20:45:48'),
(568, 26, 'UPDATE_COURT', 'courts', 4, 'Sửa sân Sân A1 (code=A1)', NULL, '2026-12-01 20:45:58'),
(569, 26, 'UPDATE_COURT', 'courts', 5, 'Sửa sân Sân A2 (VIP) (code=A2)', NULL, '2026-12-01 20:46:08'),
(570, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-12-01 20:46:17'),
(571, 26, 'CREATE_BOOKING', 'bookings', 85, 'Nhân viên tạo đơn đặt hộ', NULL, '2026-12-01 20:47:16'),
(572, 28, 'LOGOUT', NULL, NULL, 'Đăng xuất', NULL, '2026-12-01 20:48:24'),
(573, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-12-01 20:51:05'),
(574, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-12-01 20:51:17'),
(575, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-12-02 10:28:34'),
(576, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-12-02 10:33:21'),
(577, 26, 'LOGOUT', NULL, NULL, 'Đăng xuất', NULL, '2026-12-02 10:38:52'),
(578, 28, 'LOGOUT', NULL, NULL, 'Đăng xuất', NULL, '2026-12-02 10:45:41'),
(579, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-12-02 10:46:01'),
(580, 26, 'TOGGLE_LOCK_USER', 'users', 30, 'Khóa tài khoản guest-0923456856-f231ae0c@guest.local', NULL, '2026-12-02 10:49:40'),
(581, 26, 'TOGGLE_LOCK_USER', 'users', 6, 'Khóa tài khoản guest-0932569785-a1b2c3d4@guest.local', NULL, '2026-12-02 10:49:45'),
(582, 26, 'UPDATE_USER', 'users', 2, 'Sửa tài khoản staff@sancaulong.test - Vai trò: customer, Trạng thái: active', NULL, '2026-12-02 10:50:22'),
(583, 26, 'RECORD_PAYMENT', 'bookings', 83, 'Ghi nhận thanh toán transfer: 84000 VND', NULL, '2026-12-02 10:58:58'),
(584, 26, 'CONFIRM_BOOKING', 'bookings', 83, 'Xác nhận đơn', NULL, '2026-12-02 10:59:10'),
(585, 26, 'ADD_SERVICE', 'bookings', 83, 'Thêm dịch vụ vào đơn', NULL, '2026-12-02 10:59:15'),
(586, 26, 'ADD_SERVICE', 'bookings', 83, 'Thêm dịch vụ vào đơn', NULL, '2026-12-02 10:59:15'),
(587, 26, 'UPDATE_SERVICE', 'bookings', 83, 'Sửa số lượng dịch vụ', NULL, '2026-12-02 10:59:20'),
(588, 26, 'RECORD_PAYMENT', 'bookings', 83, 'Ghi nhận thanh toán transfer: 90000 VND', NULL, '2026-12-02 10:59:45'),
(589, 26, 'CREATE_BOOKING', 'bookings', 86, 'Nhân viên tạo đơn đặt hộ', NULL, '2026-12-02 11:00:58'),
(590, 26, 'RECORD_PAYMENT', 'bookings', 86, 'Ghi nhận thanh toán transfer: 120000 VND', NULL, '2026-12-02 11:01:16'),
(591, 26, 'CONFIRM_BOOKING', 'bookings', 86, 'Xác nhận đơn', NULL, '2026-12-02 11:01:24'),
(592, 26, 'ADD_SERVICE', 'bookings', 86, 'Thêm dịch vụ vào đơn', NULL, '2026-12-02 11:01:28'),
(593, 26, 'RECORD_PAYMENT', 'bookings', 86, 'Ghi nhận thanh toán transfer: 15000 VND', NULL, '2026-12-02 11:01:31'),
(594, 26, 'CHECK_IN_BOOKING', 'bookings', 86, 'Nhận sân', NULL, '2026-12-02 11:01:38'),
(595, 26, 'COMPLETE_BOOKING', 'bookings', 86, 'Kết thúc đơn', NULL, '2026-12-02 11:01:40'),
(596, 26, 'CREATE_BOOKING', 'bookings', 87, 'Nhân viên tạo đơn đặt hộ', NULL, '2026-12-02 11:04:47'),
(597, 26, 'RECORD_PAYMENT', 'bookings', 87, 'Ghi nhận thanh toán transfer: 60000 VND', NULL, '2026-12-02 11:04:57'),
(598, 26, 'CONFIRM_BOOKING', 'bookings', 87, 'Xác nhận đơn', NULL, '2026-12-02 11:05:03'),
(599, 26, 'ADD_SERVICE', 'bookings', 87, 'Thêm dịch vụ vào đơn', NULL, '2026-12-02 11:05:08'),
(600, 26, 'RECORD_PAYMENT', 'bookings', 87, 'Ghi nhận thanh toán transfer: 30000 VND', NULL, '2026-12-02 11:05:31'),
(601, 26, 'CHECK_IN_BOOKING', 'bookings', 87, 'Nhận sân', NULL, '2026-12-02 11:05:35'),
(602, 26, 'COMPLETE_BOOKING', 'bookings', 87, 'Kết thúc đơn', NULL, '2026-12-02 11:05:36'),
(603, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-12-02 14:36:27'),
(604, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-12-02 15:10:34'),
(605, 26, 'UPDATE_PAGE_CONTENT', 'system_configs', 30, 'Cập nhật nội dung trang Giới thiệu', NULL, '2026-12-02 15:13:44'),
(606, 26, 'UPDATE_PAGE_CONTENT', 'system_configs', 30, 'Cập nhật nội dung trang Giới thiệu', NULL, '2026-12-02 15:14:14'),
(607, 26, 'VIEW_DASHBOARD', 'admin', NULL, 'Truy cập bảng điều khiển', NULL, '2026-12-03 14:15:41'),
(608, 26, 'LOGOUT', NULL, NULL, 'Đăng xuất', NULL, '2026-12-03 14:43:57'),
(609, 28, 'CREATE_BOOKING', 'bookings', 88, 'Đặt sân: BK2612038E65FD', NULL, '2026-12-03 14:44:24');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `staff_id` int(10) UNSIGNED DEFAULT NULL,
  `status` enum('pending_payment','reserved','confirmed','completed','cancelled','expired') NOT NULL DEFAULT 'pending_payment',
  `source` enum('online','counter','phone') NOT NULL DEFAULT 'online',
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `note` varchar(500) DEFAULT NULL,
  `hold_expires_at` datetime DEFAULT NULL,
  `transfer_reported_at` datetime DEFAULT NULL,
  `transfer_ref` varchar(40) DEFAULT NULL,
  `checked_in_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `code`, `customer_id`, `staff_id`, `status`, `source`, `total_amount`, `note`, `hold_expires_at`, `transfer_reported_at`, `transfer_ref`, `checked_in_at`, `completed_at`, `created_at`, `updated_at`) VALUES
(77, 'BK2611242D9456', 28, NULL, 'cancelled', 'online', 100000.00, '', '2026-11-24 20:32:58', NULL, NULL, NULL, NULL, '2026-11-24 20:02:58', '2026-11-24 20:03:28'),
(83, 'BK261127ACE06A', 28, NULL, 'confirmed', 'online', 210000.00, '', '2026-11-27 14:00:00', '2026-11-27 13:55:10', NULL, NULL, NULL, '2026-11-27 13:54:34', '2026-12-02 10:59:20'),
(84, 'BK26112745FA6A', 28, NULL, 'cancelled', 'online', 5000.00, '', '2026-11-27 14:29:16', NULL, NULL, NULL, NULL, '2026-11-27 13:59:16', '2026-11-27 14:01:38'),
(86, 'BK261202AC4851', 28, 26, 'completed', 'counter', 135000.00, '', '2026-12-02 11:30:58', NULL, NULL, '2026-12-02 11:01:38', '2026-12-02 11:01:40', '2026-12-02 11:00:58', '2026-12-02 11:01:40'),
(87, 'BK261202F36065', 28, 26, 'completed', 'counter', 90000.00, '', '2026-12-02 11:34:47', NULL, NULL, '2026-12-02 11:05:35', '2026-12-02 11:05:36', '2026-12-02 11:04:47', '2026-12-02 11:05:36'),
(88, 'BK2612038E65FD', 28, NULL, 'pending_payment', 'online', 60000.00, '', '2026-12-03 15:00:00', NULL, NULL, NULL, NULL, '2026-12-03 14:44:24', '2026-12-03 14:44:24');

-- --------------------------------------------------------

--
-- Table structure for table `booking_services`
--

CREATE TABLE `booking_services` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `service_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `price_snapshot` decimal(10,2) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `booking_services`
--

INSERT INTO `booking_services` (`id`, `booking_id`, `service_id`, `quantity`, `price_snapshot`, `created_at`, `updated_at`) VALUES
(19, 83, 6, 6, 15000.00, '2026-12-02 10:59:15', '2026-12-02 10:59:20'),
(20, 86, 2, 1, 15000.00, '2026-12-02 11:01:28', '2026-12-02 11:01:28'),
(21, 87, 1, 3, 10000.00, '2026-12-02 11:05:08', '2026-12-02 11:05:08');

-- --------------------------------------------------------

--
-- Table structure for table `booking_slots`
--

CREATE TABLE `booking_slots` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `court_id` int(10) UNSIGNED NOT NULL,
  `booking_date` date NOT NULL,
  `time_slot_id` int(10) UNSIGNED NOT NULL,
  `price_snapshot` decimal(10,2) NOT NULL,
  `status` enum('active','cancelled','expired') NOT NULL DEFAULT 'active',
  `active_guard` int(10) UNSIGNED GENERATED ALWAYS AS (case when `status` = 'active' then 1 else NULL end) STORED,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `booking_slots`
--

INSERT INTO `booking_slots` (`id`, `booking_id`, `court_id`, `booking_date`, `time_slot_id`, `price_snapshot`, `status`, `created_at`, `updated_at`) VALUES
(49, 77, 1, '2026-11-24', 16, 100000.00, 'cancelled', '2026-11-24 20:02:58', '2026-11-24 20:03:28'),
(56, 83, 1, '2026-11-27', 9, 60000.00, 'active', '2026-11-27 13:54:34', '2026-11-27 13:54:34'),
(57, 83, 1, '2026-11-27', 10, 60000.00, 'active', '2026-11-27 13:54:34', '2026-11-27 13:54:34'),
(58, 84, 1, '2026-11-27', 11, 5000.00, 'cancelled', '2026-11-27 13:59:16', '2026-11-27 14:01:38'),
(60, 86, 1, '2026-12-02', 7, 60000.00, 'active', '2026-12-02 11:00:58', '2026-12-02 11:00:58'),
(61, 86, 1, '2026-12-02', 8, 60000.00, 'active', '2026-12-02 11:00:58', '2026-12-02 11:00:58'),
(62, 87, 1, '2026-12-02', 9, 60000.00, 'active', '2026-12-02 11:04:47', '2026-12-02 11:04:47'),
(63, 88, 1, '2026-12-03', 10, 60000.00, 'active', '2026-12-03 14:44:24', '2026-12-03 14:44:24');

-- --------------------------------------------------------

--
-- Table structure for table `cancellations`
--

CREATE TABLE `cancellations` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `cancelled_by` int(10) UNSIGNED NOT NULL,
  `cancelled_at` datetime NOT NULL DEFAULT current_timestamp(),
  `reason` varchar(500) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cancellations`
--

INSERT INTO `cancellations` (`id`, `booking_id`, `cancelled_by`, `cancelled_at`, `reason`, `created_at`, `updated_at`) VALUES
(4, 77, 28, '2026-11-24 20:03:28', 'Hủy', '2026-11-24 20:03:28', '2026-11-24 20:03:28'),
(8, 84, 28, '2026-11-27 14:01:38', 'Hủy', '2026-11-27 14:01:38', '2026-11-27 14:01:38');

-- --------------------------------------------------------

--
-- Table structure for table `chat_messages`
--

CREATE TABLE `chat_messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED DEFAULT NULL,
  `sender_id` int(10) UNSIGNED NOT NULL,
  `receiver_id` int(10) UNSIGNED NOT NULL,
  `receiver_role` enum('staff','customer') NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chat_messages`
--

INSERT INTO `chat_messages` (`id`, `booking_id`, `sender_id`, `receiver_id`, `receiver_role`, `message`, `is_read`, `created_at`) VALUES
(8, NULL, 26, 28, 'customer', 'chào phúc', 1, '2026-12-01 20:15:49');

-- --------------------------------------------------------

--
-- Table structure for table `courts`
--

CREATE TABLE `courts` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(100) NOT NULL,
  `court_type` enum('indoor','outdoor') NOT NULL DEFAULT 'indoor',
  `status` enum('active','maintenance') NOT NULL DEFAULT 'active',
  `description` text DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `courts`
--

INSERT INTO `courts` (`id`, `code`, `name`, `court_type`, `status`, `description`, `image_url`, `created_at`, `updated_at`) VALUES
(1, 'SAN01', 'Sân 1', 'indoor', 'active', 'Sân trong nhà, mặt sàn PU, đèn LED chống chói.', 'uploads/courts/d589fdde9ce4af6b4ee143d28a1028e8.webp', '2026-10-01 08:00:00', '2026-12-01 20:44:54'),
(2, 'SAN02', 'Sân 2', 'indoor', 'active', 'Sân trong nhà, mặt sàn PU, cạnh khu nghỉ.', 'uploads/courts/d9a195aa6221c8a441c3bfc50c1f67e2.webp', '2026-10-01 08:00:00', '2026-12-01 20:45:37'),
(3, 'SAN03', 'Sân 3', 'indoor', 'active', 'Sân trong nhà, mặt sàn PU, có quạt thông gió.', 'uploads/courts/cafb4c56235962ddc99265d0df68a207.webp', '2026-10-01 08:00:00', '2026-12-01 20:45:48'),
(4, 'A1', 'Sân A1', 'indoor', 'active', 'Sân tiêu chuẩn thi đấu, mặt sân êm.', 'uploads/courts/1ed4c5e53d8c895bb42182d6619a7fc4.webp', '2026-10-01 08:00:00', '2026-12-01 20:45:58'),
(5, 'A2', 'Sân A2 (VIP)', 'indoor', 'active', 'Sân VIP, ánh sáng tốt, có ghế nghỉ riêng.', 'uploads/courts/85a94f79ef03f2e02ad5f79f0cafd980.webp', '2026-10-01 08:00:00', '2026-12-01 20:46:08'),
(6, 'B1', 'Sân B1', 'outdoor', 'active', 'Sân ngoài trời.', 'uploads/courts/b4474cea7f0f333d498fd20b35e8b3f3.webp', '2026-10-01 08:00:00', '2026-11-24 19:41:33');

-- --------------------------------------------------------

--
-- Table structure for table `court_closures`
--

CREATE TABLE `court_closures` (
  `id` int(10) UNSIGNED NOT NULL,
  `court_id` int(10) UNSIGNED NOT NULL,
  `closure_date` date NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(10) UNSIGNED NOT NULL,
  `email` varchar(150) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempt_count` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `first_attempt` datetime NOT NULL DEFAULT current_timestamp(),
  `locked_until` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`id`, `email`, `ip_address`, `attempt_count`, `first_attempt`, `locked_until`) VALUES
(22, 'admin@sancaulong.test', '::1', 2, '2026-12-02 17:58:54', NULL),
(23, 'staff@sancaulong.test', '::1', 1, '2026-12-02 17:59:02', NULL),
(24, 'khach1@example.com', '::1', 3, '2026-12-02 17:59:03', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `version` varchar(255) NOT NULL,
  `class` varchar(255) NOT NULL,
  `group` varchar(255) NOT NULL,
  `namespace` varchar(255) NOT NULL,
  `time` int(11) NOT NULL,
  `batch` int(11) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `version`, `class`, `group`, `namespace`, `time`, `batch`) VALUES
(1, '2024-11-01-000000', 'App\\Database\\Migrations\\CreateCourtClosuresTable', 'default', 'App', 1794493805, 1),
(2, '2026_11_16_140000', 'App\\Database\\Migrations\\AlterPayments', 'default', 'App', 1794810973, 2),
(3, '2026_11_16_140001', 'App\\Database\\Migrations\\AlterBookings', 'default', 'App', 1794810973, 2),
(4, '2026_11_16_140002', 'App\\Database\\Migrations\\AlterUsers', 'default', 'App', 1794810973, 2),
(5, '2026_11_18_120000', 'App\\Database\\Migrations\\CreateNotifications', 'default', 'App', 1794979030, 3),
(6, '2026_11_26_190000', 'App\\Database\\Migrations\\AddEmptyBankConfigDefaults', 'default', 'App', 1795761735, 4),
(7, '2026_11_27_120000', 'App\\Database\\Migrations\\AddTransferReportingAndAdvanceHold', 'default', 'App', 1795761735, 4),
(8, '2026_11_27_130000', 'App\\Database\\Migrations\\AddPasswordResetConfig', 'default', 'App', 1795763213, 5),
(9, '2026_11_28_120000', 'App\\Database\\Migrations\\AddPasswordResetOtpFields', 'default', 'App', 1795843642, 6),
(10, '2026_11_28_130000', 'App\\Database\\Migrations\\AddStaticPageContent', 'default', 'App', 1795845133, 7),
(11, '2026_12_01_190000', 'App\\Database\\Migrations\\CreateChatMessages', 'default', 'App', 1796130026, 8);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `type` varchar(50) NOT NULL,
  `title` varchar(150) NOT NULL,
  `body` varchar(500) NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `read_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `type`, `title`, `body`, `link`, `is_read`, `created_at`, `read_at`) VALUES
(24, 27, 'new_booking', 'Đơn mới BK2611242D9456', 'Khách vừa tạo đơn BK2611242D9456.', '/admin/bookings/77', 1, '2026-11-24 20:02:58', '2026-11-27 14:24:09'),
(26, 26, 'new_booking', 'Đơn mới BK2611242D9456', 'Khách vừa tạo đơn BK2611242D9456.', '/admin/bookings/77', 1, '2026-11-24 20:02:58', '2026-11-26 07:11:21'),
(28, 27, 'customer_cancellation', 'Khách hủy đơn BK2611242D9456', 'Khách đã hủy đơn BK2611242D9456. Lý do: Hủy. Số tiền hoàn: 0 đ.', '/admin/bookings/77', 1, '2026-11-24 20:03:28', '2026-11-27 14:24:09'),
(30, 26, 'customer_cancellation', 'Khách hủy đơn BK2611242D9456', 'Khách đã hủy đơn BK2611242D9456. Lý do: Hủy. Số tiền hoàn: 0 đ.', '/admin/bookings/77', 1, '2026-11-24 20:03:28', '2026-11-26 07:37:28'),
(32, 27, 'new_booking', 'Đơn mới BK2611267B0248', 'Khách vừa tạo đơn BK2611267B0248.', '/admin/bookings/79', 1, '2026-11-26 08:30:47', '2026-11-27 14:24:09'),
(34, 26, 'new_booking', 'Đơn mới BK2611267B0248', 'Khách vừa tạo đơn BK2611267B0248.', '/admin/bookings/79', 1, '2026-11-26 08:30:47', '2026-11-28 19:33:31'),
(36, 27, 'customer_cancellation', 'Khách hủy đơn BK2611267B0248', 'Khách đã hủy đơn BK2611267B0248. Lý do: Thử nghiệm QR VietQR. Số tiền hoàn: 0 đ.', '/admin/bookings/79', 1, '2026-11-26 08:31:02', '2026-11-27 14:24:09'),
(38, 26, 'customer_cancellation', 'Khách hủy đơn BK2611267B0248', 'Khách đã hủy đơn BK2611267B0248. Lý do: Thử nghiệm QR VietQR. Số tiền hoàn: 0 đ.', '/admin/bookings/79', 1, '2026-11-26 08:31:02', '2026-11-28 19:33:31'),
(40, 27, 'new_booking', 'Đơn mới BK261127ACEEAB', 'Khách vừa tạo đơn BK261127ACEEAB.', '/admin/bookings/80', 1, '2026-11-27 13:43:22', '2026-11-27 14:24:09'),
(42, 26, 'new_booking', 'Đơn mới BK261127ACEEAB', 'Khách vừa tạo đơn BK261127ACEEAB.', '/admin/bookings/80', 1, '2026-11-27 13:43:22', '2026-11-28 19:33:31'),
(44, 27, 'new_booking', 'Đơn mới BK261127145C57', 'Khách vừa tạo đơn BK261127145C57.', '/admin/bookings/81', 1, '2026-11-27 13:43:29', '2026-11-27 14:24:09'),
(46, 26, 'new_booking', 'Đơn mới BK261127145C57', 'Khách vừa tạo đơn BK261127145C57.', '/admin/bookings/81', 1, '2026-11-27 13:43:29', '2026-11-28 19:33:31'),
(48, 27, 'transfer_reported', 'Khách báo đã chuyển khoản BK261127145C57', 'Đơn BK261127145C57 đã báo chuyển khoản. Tiền cọc gợi ý: 24.000 đ. Mã giao dịch: TEST1234.', '/admin/payments/81', 1, '2026-11-27 13:44:09', '2026-11-27 14:24:09'),
(50, 26, 'transfer_reported', 'Khách báo đã chuyển khoản BK261127145C57', 'Đơn BK261127145C57 đã báo chuyển khoản. Tiền cọc gợi ý: 24.000 đ. Mã giao dịch: TEST1234.', '/admin/payments/81', 1, '2026-11-27 13:44:09', '2026-11-28 19:33:31'),
(54, 27, 'new_booking', 'Đơn mới BK2611276A02B6', 'Khách vừa tạo đơn BK2611276A02B6.', '/admin/bookings/82', 1, '2026-11-27 13:45:42', '2026-11-27 14:24:09'),
(56, 26, 'new_booking', 'Đơn mới BK2611276A02B6', 'Khách vừa tạo đơn BK2611276A02B6.', '/admin/bookings/82', 1, '2026-11-27 13:45:42', '2026-11-28 19:33:31'),
(58, 27, 'transfer_reported', 'Khách báo đã chuyển khoản BK2611276A02B6', 'Đơn BK2611276A02B6 đã báo chuyển khoản. Tiền cọc gợi ý: 24.000 đ. Mã giao dịch: EXPIRE5M.', '/admin/payments/82', 1, '2026-11-27 13:45:42', '2026-11-27 14:24:09'),
(60, 26, 'transfer_reported', 'Khách báo đã chuyển khoản BK2611276A02B6', 'Đơn BK2611276A02B6 đã báo chuyển khoản. Tiền cọc gợi ý: 24.000 đ. Mã giao dịch: EXPIRE5M.', '/admin/payments/82', 1, '2026-11-27 13:45:42', '2026-11-28 19:33:31'),
(62, 27, 'customer_cancellation', 'Khách hủy đơn BK261127ACEEAB', 'Khách đã hủy đơn BK261127ACEEAB. Lý do: Đơn thử kiểm tra thời gian giữ chỗ.. Số tiền hoàn: 0 đ.', '/admin/bookings/80', 1, '2026-11-27 13:47:07', '2026-11-27 14:24:09'),
(64, 26, 'customer_cancellation', 'Khách hủy đơn BK261127ACEEAB', 'Khách đã hủy đơn BK261127ACEEAB. Lý do: Đơn thử kiểm tra thời gian giữ chỗ.. Số tiền hoàn: 0 đ.', '/admin/bookings/80', 1, '2026-11-27 13:47:07', '2026-11-28 19:33:31'),
(68, 27, 'transfer_report_expired', 'Đơn báo chuyển khoản đã hết hạn BK2611276A02B6', 'Đơn BK2611276A02B6 đã hết hạn giữ chỗ sau khi khách báo chuyển khoản. Vui lòng liên hệ khách để kiểm tra.', '/admin/payments/82', 1, '2026-11-27 13:51:40', '2026-11-27 14:24:09'),
(70, 26, 'transfer_report_expired', 'Đơn báo chuyển khoản đã hết hạn BK2611276A02B6', 'Đơn BK2611276A02B6 đã hết hạn giữ chỗ sau khi khách báo chuyển khoản. Vui lòng liên hệ khách để kiểm tra.', '/admin/payments/82', 1, '2026-11-27 13:51:40', '2026-11-28 19:33:31'),
(72, 27, 'new_booking', 'Đơn mới BK261127ACE06A', 'Khách vừa tạo đơn BK261127ACE06A.', '/admin/bookings/83', 1, '2026-11-27 13:54:34', '2026-11-27 14:24:09'),
(74, 26, 'new_booking', 'Đơn mới BK261127ACE06A', 'Khách vừa tạo đơn BK261127ACE06A.', '/admin/bookings/83', 1, '2026-11-27 13:54:34', '2026-11-28 19:33:31'),
(76, 27, 'transfer_reported', 'Khách báo đã chuyển khoản BK261127ACE06A', 'Đơn BK261127ACE06A đã báo chuyển khoản. Tiền cọc gợi ý: 36.000 đ. Mã giao dịch: Không cung cấp.', '/admin/payments/83', 1, '2026-11-27 13:55:10', '2026-11-27 14:24:09'),
(78, 26, 'transfer_reported', 'Khách báo đã chuyển khoản BK261127ACE06A', 'Đơn BK261127ACE06A đã báo chuyển khoản. Tiền cọc gợi ý: 36.000 đ. Mã giao dịch: Không cung cấp.', '/admin/payments/83', 1, '2026-11-27 13:55:10', '2026-11-28 19:33:31'),
(79, 28, 'payment_received', 'Đã ghi nhận thanh toán', 'Đơn BK261127ACE06A đã nhận 36.000 đ.', '/booking/detail/BK261127ACE06A', 1, '2026-11-27 13:57:46', '2026-12-01 20:48:22'),
(81, 27, 'new_booking', 'Đơn mới BK26112745FA6A', 'Khách vừa tạo đơn BK26112745FA6A.', '/admin/bookings/84', 1, '2026-11-27 13:59:16', '2026-11-27 14:24:09'),
(83, 26, 'new_booking', 'Đơn mới BK26112745FA6A', 'Khách vừa tạo đơn BK26112745FA6A.', '/admin/bookings/84', 1, '2026-11-27 13:59:16', '2026-11-28 19:33:31'),
(85, 27, 'customer_cancellation', 'Khách hủy đơn BK26112745FA6A', 'Khách đã hủy đơn BK26112745FA6A. Lý do: Hủy. Số tiền hoàn: 0 đ.', '/admin/bookings/84', 1, '2026-11-27 14:01:38', '2026-11-27 14:24:09'),
(87, 26, 'customer_cancellation', 'Khách hủy đơn BK26112745FA6A', 'Khách đã hủy đơn BK26112745FA6A. Lý do: Hủy. Số tiền hoàn: 0 đ.', '/admin/bookings/84', 1, '2026-11-27 14:01:38', '2026-11-28 19:33:31'),
(125, 27, 'password_reset_request', 'Yêu cầu đặt lại mật khẩu - Phan Huỳnh Phúc', 'Khách Phan Huỳnh Phúc (Phuc@gmail.com) yêu cầu đặt lại mật khẩu. MÃ XÁC MINH: 462902. Hiệu lực 30 phút. Hãy gửi mã này cho khách qua Gmail hoặc điện thoại sau khi xác minh danh tính.', '/admin/users/28', 1, '2026-11-28 12:38:03', '2026-11-28 12:38:21'),
(127, 26, 'password_reset_request', 'Yêu cầu đặt lại mật khẩu - Phan Huỳnh Phúc', 'Khách Phan Huỳnh Phúc (Phuc@gmail.com) yêu cầu đặt lại mật khẩu. MÃ XÁC MINH: 462902. Hiệu lực 30 phút. Hãy gửi mã này cho khách qua Gmail hoặc điện thoại sau khi xác minh danh tính.', '/admin/users/28', 1, '2026-11-28 12:38:03', '2026-11-28 19:18:11'),
(129, 28, 'payment_received', 'Đã ghi nhận thanh toán', 'Đơn BK261127ACE06A đã nhận 84.000 đ.', '/booking/detail/BK261127ACE06A', 0, '2026-12-02 10:58:58', NULL),
(130, 28, 'booking_confirmed', 'Đơn đã được xác nhận', 'Đơn BK261127ACE06A đã được xác nhận.', '/booking/detail/BK261127ACE06A', 0, '2026-12-02 10:59:10', NULL),
(131, 28, 'payment_received', 'Đã ghi nhận thanh toán', 'Đơn BK261127ACE06A đã nhận 90.000 đ.', '/booking/detail/BK261127ACE06A', 0, '2026-12-02 10:59:45', NULL),
(132, 28, 'payment_received', 'Đã ghi nhận thanh toán', 'Đơn BK261202AC4851 đã nhận 120.000 đ.', '/booking/detail/BK261202AC4851', 0, '2026-12-02 11:01:16', NULL),
(133, 28, 'booking_confirmed', 'Đơn đã được xác nhận', 'Đơn BK261202AC4851 đã được xác nhận.', '/booking/detail/BK261202AC4851', 0, '2026-12-02 11:01:24', NULL),
(134, 28, 'payment_received', 'Đã ghi nhận thanh toán', 'Đơn BK261202AC4851 đã nhận 15.000 đ.', '/booking/detail/BK261202AC4851', 0, '2026-12-02 11:01:31', NULL),
(135, 28, 'payment_received', 'Đã ghi nhận thanh toán', 'Đơn BK261202F36065 đã nhận 60.000 đ.', '/booking/detail/BK261202F36065', 0, '2026-12-02 11:04:57', NULL),
(136, 28, 'booking_confirmed', 'Đơn đã được xác nhận', 'Đơn BK261202F36065 đã được xác nhận.', '/booking/detail/BK261202F36065', 0, '2026-12-02 11:05:03', NULL),
(137, 28, 'payment_received', 'Đã ghi nhận thanh toán', 'Đơn BK261202F36065 đã nhận 30.000 đ.', '/booking/detail/BK261202F36065', 0, '2026-12-02 11:05:31', NULL),
(138, 27, 'password_reset_request', 'Yêu cầu đặt lại mật khẩu - Phan Huỳnh Phúc', 'Khách Phan Huỳnh Phúc (Phuc@gmail.com) yêu cầu đặt lại mật khẩu. MÃ XÁC MINH: 204383. Hiệu lực 30 phút. Hãy gửi mã này cho khách qua Gmail hoặc điện thoại sau khi xác minh danh tính.', '/admin/users/28', 0, '2026-12-03 14:15:28', NULL),
(139, 26, 'password_reset_request', 'Yêu cầu đặt lại mật khẩu - Phan Huỳnh Phúc', 'Khách Phan Huỳnh Phúc (Phuc@gmail.com) yêu cầu đặt lại mật khẩu. MÃ XÁC MINH: 204383. Hiệu lực 30 phút. Hãy gửi mã này cho khách qua Gmail hoặc điện thoại sau khi xác minh danh tính.', '/admin/users/28', 0, '2026-12-03 14:15:28', NULL),
(140, 27, 'new_booking', 'Đơn mới BK2612038E65FD', 'Khách vừa tạo đơn BK2612038E65FD.', '/admin/bookings/88', 0, '2026-12-03 14:44:24', NULL),
(141, 26, 'new_booking', 'Đơn mới BK2612038E65FD', 'Khách vừa tạo đơn BK2612038E65FD.', '/admin/bookings/88', 0, '2026-12-03 14:44:24', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `token_hash` varchar(255) NOT NULL,
  `otp_code` varchar(64) NOT NULL DEFAULT '',
  `attempt_count` tinyint(4) NOT NULL DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_reset_tokens`
--

INSERT INTO `password_reset_tokens` (`id`, `user_id`, `token_hash`, `otp_code`, `attempt_count`, `expires_at`, `used_at`, `created_at`) VALUES
(22, 28, '3c576d70742898ea457fc0908cd9cf99312c0258bc4c4a6c78a2586e229d73a5', 'dfed8569f9272cc8b965af33773b97f434bfd3aedbe2549234429f41aed062bb', 0, '2026-11-28 13:08:03', '2026-11-28 12:38:37', '2026-11-28 12:38:03'),
(23, 28, '34e779e05692f06c29febb05e8ef096de078d219abc56b7637e85b249dd42729', 'c173fe1a0ac1111d1bfc344486b29c04a348ec93c0994c09e92b47ea44d88fcc', 0, '2026-12-03 14:45:28', NULL, '2026-12-03 14:15:28');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `method` enum('cash','transfer') NOT NULL,
  `payment_type` enum('deposit','payment','refund') NOT NULL DEFAULT 'payment',
  `status` enum('pending','paid','refunded','failed') NOT NULL DEFAULT 'pending',
  `amount` decimal(12,2) NOT NULL,
  `paid_at` datetime DEFAULT NULL,
  `confirmed_by` int(10) UNSIGNED DEFAULT NULL,
  `reference_code` varchar(100) DEFAULT NULL,
  `refund_of_payment_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `booking_id`, `method`, `payment_type`, `status`, `amount`, `paid_at`, `confirmed_by`, `reference_code`, `refund_of_payment_id`, `created_at`, `updated_at`) VALUES
(43, 83, 'transfer', 'deposit', 'paid', 36000.00, '2026-11-27 13:57:46', 26, '', NULL, '2026-11-27 13:57:46', '2026-11-27 13:57:46'),
(44, 83, 'transfer', 'payment', 'paid', 84000.00, '2026-12-02 10:58:58', 26, '', NULL, '2026-12-02 10:58:58', '2026-12-02 10:58:58'),
(45, 83, 'transfer', 'payment', 'paid', 90000.00, '2026-12-02 10:59:45', 26, '', NULL, '2026-12-02 10:59:45', '2026-12-02 10:59:45'),
(46, 86, 'transfer', 'deposit', 'paid', 120000.00, '2026-12-02 11:01:16', 26, '', NULL, '2026-12-02 11:01:16', '2026-12-02 11:01:16'),
(47, 86, 'transfer', 'payment', 'paid', 15000.00, '2026-12-02 11:01:31', 26, '', NULL, '2026-12-02 11:01:31', '2026-12-02 11:01:31'),
(48, 87, 'transfer', 'deposit', 'paid', 60000.00, '2026-12-02 11:04:57', 26, '', NULL, '2026-12-02 11:04:57', '2026-12-02 11:04:57'),
(49, 87, 'transfer', 'payment', 'paid', 30000.00, '2026-12-02 11:05:31', 26, '', NULL, '2026-12-02 11:05:31', '2026-12-02 11:05:31');

-- --------------------------------------------------------

--
-- Table structure for table `price_rules`
--

CREATE TABLE `price_rules` (
  `id` int(10) UNSIGNED NOT NULL,
  `court_id` int(10) UNSIGNED NOT NULL,
  `slot_category` enum('regular','peak') NOT NULL,
  `day_type` enum('weekday','weekend') NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `price_rules`
--

INSERT INTO `price_rules` (`id`, `court_id`, `slot_category`, `day_type`, `price`, `created_at`, `updated_at`) VALUES
(1, 1, 'regular', 'weekday', 60000.00, '2026-10-01 08:00:00', '2026-11-27 14:02:44'),
(2, 1, 'regular', 'weekend', 80000.00, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(3, 1, 'peak', 'weekday', 100000.00, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(4, 1, 'peak', 'weekend', 120000.00, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(5, 2, 'regular', 'weekday', 60000.00, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(6, 2, 'regular', 'weekend', 80000.00, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(7, 2, 'peak', 'weekday', 100000.00, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(8, 2, 'peak', 'weekend', 120000.00, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(9, 3, 'regular', 'weekday', 60000.00, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(10, 3, 'regular', 'weekend', 80000.00, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(11, 3, 'peak', 'weekday', 100000.00, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(12, 3, 'peak', 'weekend', 120000.00, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(13, 4, 'regular', 'weekday', 60000.00, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(14, 4, 'regular', 'weekend', 80000.00, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(15, 4, 'peak', 'weekday', 100000.00, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(16, 4, 'peak', 'weekend', 120000.00, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(17, 5, 'regular', 'weekday', 80000.00, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(18, 5, 'regular', 'weekend', 100000.00, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(19, 5, 'peak', 'weekday', 120000.00, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(20, 5, 'peak', 'weekend', 150000.00, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(21, 6, 'regular', 'weekday', 50000.00, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(22, 6, 'regular', 'weekend', 70000.00, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(23, 6, 'peak', 'weekday', 90000.00, '2026-10-01 08:00:00', '2026-11-24 19:41:57'),
(24, 6, 'peak', 'weekend', 100000.00, '2026-10-01 08:00:00', '2026-11-24 19:42:02');

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `is_inventory` tinyint(1) NOT NULL DEFAULT 0,
  `stock_quantity` int(11) NOT NULL DEFAULT 0,
  `image_url` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `name`, `description`, `unit_price`, `is_inventory`, `stock_quantity`, `image_url`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Nước suối Lavie 500ml', 'Nước uống đóng chai', 10000.00, 1, 184, 'uploads/services/d7aef5fc5f94cb9d198800c12c999439.webp', 'active', '2026-10-01 08:00:00', '2026-12-02 11:05:08'),
(2, 'Nước tăng lực Sting', 'Nước uống tăng lực', 15000.00, 1, 145, 'uploads/services/bd91a4d5f44f8fa69c23e6deb5a1a586.webp', 'active', '2026-10-01 08:00:00', '2026-12-02 11:01:28'),
(3, 'Thuê vợt cầu lông', 'Dịch vụ thuê (theo lượt)', 20000.00, 0, 0, 'uploads/services/7edd82b9353e1df3a43e4438e15c7f82.webp', 'active', '2026-10-01 08:00:00', '2026-11-24 19:51:52'),
(4, 'Hộp cầu lông 3 lá', 'Bán hàng - cầu lông tiêu chuẩn', 35000.00, 1, 96, 'uploads/services/4f0be395728711bf90fb30c9eff53a06.webp', 'active', '2026-10-01 08:00:00', '2026-11-26 18:51:12'),
(5, 'Khăn lạnh', 'Khăn lạnh phục vụ sau trận', 5000.00, 1, 298, 'uploads/services/1aef5414ee0cf6961c24045e1785f4e9.webp', 'active', '2026-10-01 08:00:00', '2026-11-24 19:47:43'),
(6, 'Thuê giày cầu lông', 'Dịch vụ thuê (theo lượt)', 15000.00, 0, 0, 'uploads/services/bdd39b3655c659d75613aa3ff2bd68e1.webp', 'active', '2026-10-01 08:00:00', '2026-11-24 19:51:13'),
(7, 'Quấn cán vợt (grip)', 'Bán hàng - phụ kiện', 20000.00, 1, 58, 'uploads/services/938d53be0f4cfa22d46a4d644e4911e4.webp', 'active', '2026-10-01 08:00:00', '2026-11-27 14:06:08');

-- --------------------------------------------------------

--
-- Table structure for table `system_configs`
--

CREATE TABLE `system_configs` (
  `id` int(10) UNSIGNED NOT NULL,
  `config_key` varchar(100) NOT NULL,
  `config_value` text NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_configs`
--

INSERT INTO `system_configs` (`id`, `config_key`, `config_value`, `description`, `created_at`, `updated_at`) VALUES
(1, 'open_time', '06:00', 'Giờ mở cửa (hh:mm)', '2026-10-01 08:00:00', '2026-11-24 19:50:08'),
(2, 'close_time', '22:00', 'Giờ đóng cửa (hh:mm)', '2026-10-01 08:00:00', '2026-11-24 19:50:08'),
(3, 'hold_minutes', '30', 'Số phút tối đa giữ chỗ khi chưa thanh toán', '2026-10-01 08:00:00', '2026-11-27 13:51:47'),
(4, 'min_cancel_hours', '2', 'Số giờ tối thiểu trước giờ thi đấu mới được hủy', '2026-10-01 08:00:00', '2026-11-24 19:50:08'),
(5, 'currency', 'VND', 'Đơn vị tiền tệ', '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(6, 'timezone', 'Asia/Ho_Chi_Minh', 'Múi giờ', '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(7, 'peak_start', '17:00', 'Giờ bắt đầu khung cao điểm (hh:mm)', '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(8, 'business_name', 'Sân Cầu Lông Minh Thu', 'Tên cơ sở', '2026-10-01 08:00:00', '2026-11-24 20:06:17'),
(9, 'contact_phone', '0901 234 567', 'Số điện thoại liên hệ', '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(10, 'contact_email', 'lienhe@sancaulongminhthu.test', 'Email liên hệ', '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(11, 'contact_address', '123 Đường Thể Thao, Quận 1, TP. Hồ Chí Minh', 'Địa chỉ cơ sở', '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(12, 'bank_id', '970403', 'Mã ngân hàng', '2026-10-01 08:00:00', '2026-11-26 19:16:16'),
(13, 'bank_account_no', '070145457074', 'Số tài khoản (dữ liệu mẫu)', '2026-10-01 08:00:00', '2026-11-26 19:16:16'),
(14, 'bank_account_name', 'HUYNH NGOC MINH THU', 'Tên chủ tài khoản', '2026-10-01 08:00:00', '2026-11-26 19:16:16'),
(15, 'deposit_percent', '30', 'Cọc %', '2026-10-01 08:00:00', '2026-11-24 19:57:32'),
(16, 'cancel_refund_hours', '24', 'Giờ hoàn', '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(17, 'business_phone', '0901 234 567', 'Số điện thoại cơ sở', '2026-10-01 08:00:00', '2026-11-24 20:06:17'),
(18, 'business_address', '123 Đường Thể Thao, Quận 1, TP. Hồ Chí Minh', 'Địa chỉ cơ sở', '2026-10-01 08:00:00', '2026-11-24 19:50:08'),
(19, 'business_email', 'lienhe@sancaulongminhthu.test', 'Email cơ sở', '2026-10-01 08:00:00', '2026-11-24 20:06:17'),
(20, 'cancel_refund_full_hours', '24', 'Số giờ trước giờ chơi để được hoàn đủ', '2026-10-01 08:00:00', '2026-11-24 19:50:09'),
(21, 'cancel_refund_partial_percent', '50', 'Tỷ lệ hoàn tiền khi còn dưới số giờ hoàn đủ', '2026-10-01 08:00:00', '2026-11-24 19:50:09'),
(22, 'low_stock_threshold', '10', 'Ngưỡng cảnh báo tồn kho thấp', '2026-10-01 08:00:00', '2026-11-26 19:25:18'),
(26, 'hold_minutes_advance', '720', 'Số phút giữ chỗ cho đơn đặt trước xa', '2026-11-27 13:42:15', '2026-11-27 13:42:15'),
(27, 'advance_hours', '24', 'Ngưỡng giờ để xác định đơn đặt trước xa', '2026-11-27 13:42:15', '2026-11-27 13:42:15'),
(28, 'transfer_report_extend_minutes', '720', 'Số phút gia hạn khi khách báo đã chuyển khoản', '2026-11-27 13:42:15', '2026-11-27 13:51:47'),
(29, 'password_reset_minutes', '30', 'Thời hạn liên kết đặt lại mật khẩu (phút)', '2026-11-27 14:06:52', '2026-11-27 14:06:52'),
(30, 'page_about', '<h2>Hành trình hình thành</h2>\r\n<p>Sân Cầu Lông Minh Thu được thành lập từ mong muốn tạo nên một không gian thể thao gần gũi, nơi mọi người có thể rèn luyện sức khỏe và kết nối qua niềm yêu thích cầu lông. Từ những ngày đầu phục vụ cộng đồng địa phương, cơ sở luôn lắng nghe góp ý của khách để từng bước hoàn thiện chất lượng sân và dịch vụ.</p>\r\n<h2>Cơ sở vật chất</h2>\r\n<p>Hệ thống có các sân trong nhà và ngoài trời, được bố trí thông thoáng, bảo đảm khu vực thi đấu gọn gàng và thuận tiện. Khách có thể xem lịch trống, lựa chọn khung giờ và đặt sân trực tuyến. Dụng cụ cùng một số dịch vụ hỗ trợ được cung cấp tùy tình trạng sẵn có tại quầy.</p>\r\n<h2> </h2>\r\n<p>Minh Thu chú trọng vệ sinh, bảo trì sân định kỳ và hỗ trợ khách trong suốt thời gian hoạt động. Chúng tôi hướng đến mức giá rõ ràng, thông tin đặt sân minh bạch và cách phục vụ thân thiện. Dù bạn mới tập chơi hay đã tham gia thường xuyên, đội ngũ luôn mong muốn mang lại trải nghiệm an toàn, thoải mái và đáng tin cậy cho mỗi buổi vận động.</p>', 'Nội dung trang Giới thiệu', '2026-11-28 12:52:13', '2026-12-02 15:13:44'),
(31, 'page_policies', '<h2>Đặt sân và thanh toán</h2><p>Khách chọn sân, ngày và khung giờ còn trống trên lịch trực tuyến, sau đó kiểm tra lại thông tin trước khi gửi yêu cầu. Thời gian giữ chỗ được hiển thị trong đơn; vui lòng thanh toán khoản đặt cọc theo hướng dẫn để nhân viên xác nhận. Có thể thanh toán tại quầy hoặc chuyển khoản theo thông tin của cơ sở. Khi chuyển khoản, hãy ghi đúng mã đơn và báo cho nhân viên để đối chiếu. Đơn chỉ được xem là xác nhận khi trạng thái được cập nhật trên hệ thống.</p><h2>Hủy sân và hoàn tiền</h2><p>Để cơ sở có thể sắp xếp lịch cho khách khác, vui lòng hủy sớm nếu thay đổi kế hoạch. Đơn hủy trước giờ chơi từ 24 giờ trở lên được hoàn 100% khoản đủ điều kiện hoàn. Đơn hủy trong vòng 24 giờ trước giờ chơi được hoàn 50% khoản đủ điều kiện. Khi giờ chơi đã bắt đầu hoặc khách không đến, mức hoàn là 0%. Số tiền thực tế được tính theo khoản đã thu và thông tin hiện trên màn hình xác nhận hủy; hãy kiểm tra kỹ trước khi đồng ý.</p><h2>Quy định sử dụng sân</h2><ul><li>Đến đúng khung giờ đã đặt và làm theo hướng dẫn của nhân viên.</li><li>Mang giày phù hợp, giữ vệ sinh và bảo quản tài sản, trang thiết bị của cơ sở.</li><li>Không hút thuốc, sử dụng đồ uống có cồn hoặc gây ảnh hưởng đến người chơi khác.</li><li>Báo nhân viên khi phát hiện hư hỏng, sự cố hoặc cần hỗ trợ.</li></ul><h2>Dịch vụ đi kèm</h2><p>Vợt, cầu và các dịch vụ hỗ trợ có thể được cung cấp tại quầy tùy số lượng thực tế. Phí dịch vụ, nếu có, sẽ được thông báo trước khi sử dụng. Cơ sở có thể điều chỉnh lịch hoặc tạm ngưng sân để bảo trì; nhân viên sẽ hướng dẫn khách xử lý đơn liên quan.</p>', 'Nội dung trang Chính sách', '2026-11-28 12:52:13', '2026-11-28 12:57:31');

-- --------------------------------------------------------

--
-- Table structure for table `time_slots`
--

CREATE TABLE `time_slots` (
  `id` int(10) UNSIGNED NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `category` enum('regular','peak') NOT NULL DEFAULT 'regular',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `time_slots`
--

INSERT INTO `time_slots` (`id`, `start_time`, `end_time`, `category`, `is_active`, `created_at`, `updated_at`) VALUES
(1, '06:00:00', '07:00:00', 'regular', 1, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(2, '07:00:00', '08:00:00', 'regular', 1, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(3, '08:00:00', '09:00:00', 'regular', 1, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(4, '09:00:00', '10:00:00', 'regular', 1, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(5, '10:00:00', '11:00:00', 'regular', 1, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(6, '11:00:00', '12:00:00', 'regular', 1, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(7, '12:00:00', '13:00:00', 'regular', 1, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(8, '13:00:00', '14:00:00', 'regular', 1, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(9, '14:00:00', '15:00:00', 'regular', 1, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(10, '15:00:00', '16:00:00', 'regular', 1, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(11, '16:00:00', '17:00:00', 'regular', 1, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(12, '17:00:00', '18:00:00', 'peak', 1, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(13, '18:00:00', '19:00:00', 'peak', 1, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(14, '19:00:00', '20:00:00', 'peak', 1, '2026-10-01 08:00:00', '2026-11-24 20:40:54'),
(15, '20:00:00', '21:00:00', 'peak', 1, '2026-10-01 08:00:00', '2026-10-01 08:00:00'),
(16, '21:00:00', '22:00:00', 'peak', 1, '2026-10-01 08:00:00', '2026-10-01 08:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','staff','customer') NOT NULL DEFAULT 'customer',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `is_guest` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password_hash`, `role`, `status`, `is_guest`, `created_at`, `updated_at`) VALUES
(26, 'Huỳnh Ngọc Minh Thư', 'minhthuhb2020@gmail.com', '0931089773', '$2y$12$GcULYMExAe/a4opKMbzt4e/WSIXZJUuAMWEMafsZh.CWtT6HWLq3.', 'admin', 'active', 0, '2026-11-24 19:27:55', '2026-11-24 19:27:55'),
(27, 'Tạ Hằng Vũ', 'vuth@gmail.com', '0931089774', '$2y$12$bcFmFwPd0q8rReSFEt29xu.URxVtjnYPMOaj1/zeIe18d8nue3XEe', 'staff', 'active', 0, '2026-11-24 19:29:28', '2026-11-24 19:29:28'),
(28, 'Phan Huỳnh Phúc', 'Phuc@gmail.com', '0931089775', '$2y$12$7MCfpoefAzLVif7.k3K3SerMPtuGurIdBfK.abCgkqRIr9K501q1O', 'customer', 'active', 0, '2026-11-24 20:01:35', '2026-11-28 12:38:48');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `action_logs`
--
ALTER TABLE `action_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_log_user` (`user_id`),
  ADD KEY `idx_log_action` (`action`),
  ADD KEY `idx_log_time` (`created_at`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_bookings_code` (`code`),
  ADD KEY `idx_bookings_customer` (`customer_id`),
  ADD KEY `idx_bookings_status` (`status`),
  ADD KEY `idx_bookings_created` (`created_at`),
  ADD KEY `fk_booking_staff` (`staff_id`);

--
-- Indexes for table `booking_services`
--
ALTER TABLE `booking_services`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_bsvc_booking_service` (`booking_id`,`service_id`),
  ADD KEY `idx_bsvc_service` (`service_id`);

--
-- Indexes for table `booking_slots`
--
ALTER TABLE `booking_slots`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_bs_court_date_slot_guard` (`court_id`,`booking_date`,`time_slot_id`,`active_guard`),
  ADD KEY `idx_bs_booking` (`booking_id`),
  ADD KEY `idx_bs_court_date` (`court_id`,`booking_date`),
  ADD KEY `idx_bs_slot_date` (`time_slot_id`,`booking_date`);

--
-- Indexes for table `cancellations`
--
ALTER TABLE `cancellations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_cancel_booking` (`booking_id`),
  ADD KEY `idx_cancel_user` (`cancelled_by`);

--
-- Indexes for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_booking` (`booking_id`),
  ADD KEY `idx_sender` (`sender_id`),
  ADD KEY `idx_receiver` (`receiver_id`),
  ADD KEY `idx_created` (`created_at`),
  ADD KEY `idx_receiver_unread` (`receiver_id`,`is_read`,`receiver_role`);

--
-- Indexes for table `courts`
--
ALTER TABLE `courts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_courts_code` (`code`),
  ADD KEY `idx_courts_status` (`status`);

--
-- Indexes for table `court_closures`
--
ALTER TABLE `court_closures`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_closure_court_date` (`court_id`,`closure_date`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email_ip` (`email`,`ip_address`),
  ADD KEY `idx_locked` (`locked_until`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id_is_read_created_at` (`user_id`,`is_read`,`created_at`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_user_unused` (`user_id`,`used_at`),
  ADD KEY `idx_token` (`token_hash`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pay_booking` (`booking_id`),
  ADD KEY `idx_pay_status` (`status`),
  ADD KEY `idx_pay_paid` (`paid_at`),
  ADD KEY `fk_pay_confirmer` (`confirmed_by`),
  ADD KEY `fk_payments_refund_of_payment_id` (`refund_of_payment_id`);

--
-- Indexes for table `price_rules`
--
ALTER TABLE `price_rules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_price_court_cat_day` (`court_id`,`slot_category`,`day_type`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_services_status` (`status`);

--
-- Indexes for table `system_configs`
--
ALTER TABLE `system_configs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_config_key` (`config_key`);

--
-- Indexes for table `time_slots`
--
ALTER TABLE `time_slots`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_slots_time` (`start_time`,`end_time`),
  ADD KEY `idx_slots_category` (`category`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_users_email` (`email`),
  ADD UNIQUE KEY `uk_users_phone` (`phone`),
  ADD KEY `idx_users_role` (`role`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `action_logs`
--
ALTER TABLE `action_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=610;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `booking_services`
--
ALTER TABLE `booking_services`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `booking_slots`
--
ALTER TABLE `booking_slots`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cancellations`
--
ALTER TABLE `cancellations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `chat_messages`
--
ALTER TABLE `chat_messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `courts`
--
ALTER TABLE `courts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `court_closures`
--
ALTER TABLE `court_closures`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=142;

--
-- AUTO_INCREMENT for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `price_rules`
--
ALTER TABLE `price_rules`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_configs`
--
ALTER TABLE `system_configs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `time_slots`
--
ALTER TABLE `time_slots`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `action_logs`
--
ALTER TABLE `action_logs`
  ADD CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_booking_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_booking_staff` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `booking_services`
--
ALTER TABLE `booking_services`
  ADD CONSTRAINT `fk_bsvc_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bsvc_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `booking_slots`
--
ALTER TABLE `booking_slots`
  ADD CONSTRAINT `fk_bs_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bs_court` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bs_timeslot` FOREIGN KEY (`time_slot_id`) REFERENCES `time_slots` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `cancellations`
--
ALTER TABLE `cancellations`
  ADD CONSTRAINT `fk_cancel_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cancel_user` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD CONSTRAINT `chat_messages_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE SET NULL,
  ADD CONSTRAINT `chat_messages_receiver_id_foreign` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `chat_messages_sender_id_foreign` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `court_closures`
--
ALTER TABLE `court_closures`
  ADD CONSTRAINT `fk_closure_court` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD CONSTRAINT `fk_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_pay_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pay_confirmer` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_payments_refund_of_payment_id` FOREIGN KEY (`refund_of_payment_id`) REFERENCES `payments` (`id`);

--
-- Constraints for table `price_rules`
--
ALTER TABLE `price_rules`
  ADD CONSTRAINT `fk_price_court` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
