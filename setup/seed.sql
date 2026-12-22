-- =====================================================================
--  seed.sql
--  Dữ liệu mẫu cho CSDL sancaulong (chạy sau schema.sql)
--  Thực thi:  mysql -u <user> -p < seed.sql
--  Ghi chú: mọi tài khoản dùng mật khẩu "123456" (bcrypt hash bên dưới).
-- =====================================================================

USE sancaulong;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE action_logs;
TRUNCATE TABLE cancellations;
TRUNCATE TABLE payments;
TRUNCATE TABLE booking_services;
TRUNCATE TABLE booking_slots;
TRUNCATE TABLE bookings;
TRUNCATE TABLE price_rules;
TRUNCATE TABLE services;
TRUNCATE TABLE time_slots;
TRUNCATE TABLE courts;
TRUNCATE TABLE users;
TRUNCATE TABLE system_configs;
SET FOREIGN_KEY_CHECKS = 1;

-- ===================================================================
-- 1. users : 1 admin, 1 nhân viên, 3 khách hàng
--    mật khẩu "123456" -> $2y$12$oxF9GJuBZOAG91Q3iceP.eBFMaKZYW8GW6tH/TcBPmqGNbHPVK3Xi
-- ===================================================================
INSERT INTO users (id, full_name, email, phone, password_hash, role, status) VALUES
(1, 'Nguyễn Quản Trị',  'admin@sancaulong.test',  '0900000001', '$2y$12$oxF9GJuBZOAG91Q3iceP.eBFMaKZYW8GW6tH/TcBPmqGNbHPVK3Xi', 'admin',    'active'),
(2, 'Trần Nhân Viên',   'staff@sancaulong.test', '0900000002', '$2y$12$oxF9GJuBZOAG91Q3iceP.eBFMaKZYW8GW6tH/TcBPmqGNbHPVK3Xi', 'staff',    'active'),
(3, 'Lê Khách Một',     'khach1@gmail.com',       '0901000001', '$2y$12$oxF9GJuBZOAG91Q3iceP.eBFMaKZYW8GW6tH/TcBPmqGNbHPVK3Xi', 'customer', 'active'),
(4, 'Phạm Khách Hai',   'khach2@gmail.com',       '0901000002', '$2y$12$oxF9GJuBZOAG91Q3iceP.eBFMaKZYW8GW6tH/TcBPmqGNbHPVK3Xi', 'customer', 'active'),
(5, 'Hoàng Khách Ba',   'khach3@gmail.com',       '0901000003', '$2y$12$oxF9GJuBZOAG91Q3iceP.eBFMaKZYW8GW6tH/TcBPmqGNbHPVK3Xi', 'customer', 'active');

-- ===================================================================
-- 2. courts : 4 sân (3 hoạt động, 1 bảo trì)
-- ===================================================================
INSERT INTO courts (id, code, name, court_type, status, description, image_url) VALUES
(1, 'SAN01', 'Sân 1', 'indoor',   'active',     'Sân trong nhà, mặt sàn PU.',          '/uploads/court1.jpg'),
(2, 'SAN02', 'Sân 2', 'indoor',   'active',     'Sân trong nhà, mặt sàn PU.',          '/uploads/court2.jpg'),
(3, 'SAN03', 'Sân 3', 'indoor',   'active',     'Sân trong nhà, mặt sàn PU.',          '/uploads/court3.jpg'),
(4, 'SAN04', 'Sân 4', 'outdoor',  'maintenance','Sân ngoài trời, đang bảo trì mặt sàn.', '/uploads/court4.jpg');

-- ===================================================================
-- 3. time_slots : 06:00 -> 22:00 (16 khung giờ)
--    regular 06:00-17:00 ; peak 17:00-22:00
-- ===================================================================
INSERT INTO time_slots (id, start_time, end_time, category) VALUES
( 1, '06:00:00', '07:00:00', 'regular'),
( 2, '07:00:00', '08:00:00', 'regular'),
( 3, '08:00:00', '09:00:00', 'regular'),
( 4, '09:00:00', '10:00:00', 'regular'),
( 5, '10:00:00', '11:00:00', 'regular'),
( 6, '11:00:00', '12:00:00', 'regular'),
( 7, '12:00:00', '13:00:00', 'regular'),
( 8, '13:00:00', '14:00:00', 'regular'),
( 9, '14:00:00', '15:00:00', 'regular'),
(10, '15:00:00', '16:00:00', 'regular'),
(11, '16:00:00', '17:00:00', 'regular'),
(12, '17:00:00', '18:00:00', 'peak'),
(13, '18:00:00', '19:00:00', 'peak'),
(14, '19:00:00', '20:00:00', 'peak'),
(15, '20:00:00', '21:00:00', 'peak'),
(16, '21:00:00', '22:00:00', 'peak');

-- ===================================================================
-- 4. price_rules : 4 sân × (regular/peak) × (weekday/weekend) = 16 dòng
-- ===================================================================
INSERT INTO price_rules (court_id, slot_category, day_type, price) VALUES
(1,'regular','weekday', 60000.00),(1,'regular','weekend', 80000.00),(1,'peak','weekday',100000.00),(1,'peak','weekend',120000.00),
(2,'regular','weekday', 60000.00),(2,'regular','weekend', 80000.00),(2,'peak','weekday',100000.00),(2,'peak','weekend',120000.00),
(3,'regular','weekday', 60000.00),(3,'regular','weekend', 80000.00),(3,'peak','weekday',100000.00),(3,'peak','weekend',120000.00),
(4,'regular','weekday', 50000.00),(4,'regular','weekend', 70000.00),(4,'peak','weekday', 90000.00),(4,'peak','weekend',110000.00);

-- ===================================================================
-- 5. services : 6 dịch vụ
-- ===================================================================
INSERT INTO services (id, name, description, unit_price, is_inventory, stock_quantity, status) VALUES
(1, 'Nước suối Lavie 500ml', 'Nước uống',            10000.00, 1, 200, 'active'),
(2, 'Nước tăng lực Sting',   'Nước uống',            15000.00, 1, 150, 'active'),
(3, 'Thuê vợt cầu lông',     'Dịch vụ thuê (theo giờ)', 20000.00, 0,   0, 'active'),
(4, 'Hộp cầu lông 3 lá',     'Bán hàng',             35000.00, 1, 100, 'active'),
(5, 'Khăn lạnh',             'Dịch vụ',               5000.00, 1, 300, 'active'),
(6, 'Thuê giày cầu lông',    'Dịch vụ thuê',          15000.00, 0,   0, 'active');

-- ===================================================================
-- 6. bookings : 6 đơn mẫu ở các trạng thái
-- ===================================================================
INSERT INTO bookings (id, code, customer_id, staff_id, status, total_amount, note, hold_expires_at, created_at) VALUES
(1, 'BK-20261114-001', 3, 2, 'confirmed', 240000.00, 'Đặt 2 sân-khung + nước + vợt',        NULL,                    '2026-11-10 09:30:00'),
(2, 'BK-20261114-002', 4, NULL,'reserved', 120000.00, 'Khách giữ chỗ chờ thanh toán',       '2026-11-12 15:30:00',   '2026-11-12 15:00:00'),
(3, 'BK-20261107-001', 5, 2, 'completed', 155000.00, 'Đã thi đấu xong',                      NULL,                    '2026-11-05 18:00:00'),
(4, 'BK-20261113-001', 3, 2, 'cancelled',  60000.00, 'Khách bận việc nên hủy',              NULL,                    '2026-11-09 08:00:00'),
(5, 'BK-20261113-002', 4, NULL,'expired',  100000.00, 'Hết thời gian giữ chỗ, chưa thanh toán', NULL,                '2026-11-10 17:00:00'),
(6, 'BK-20261010-001', 5, 2, 'completed', 120000.00, 'Đặt sân tháng 10',                     NULL,                    '2026-10-08 10:00:00');

-- ===================================================================
-- 7. booking_slots : chi tiết đặt sân (active_guard tự sinh)
--    Đơn hủy (4) / hết hạn (5) -> status cancelled/expired -> giải phóng khung giờ
-- ===================================================================
INSERT INTO booking_slots (booking_id, court_id, booking_date, time_slot_id, price_snapshot, status) VALUES
-- Đơn 1: Sân 1, 14/11 (cuối tuần): regular 80.000 + peak 120.000
(1, 1, '2026-11-14', 2,  80000.00, 'active'),
(1, 1, '2026-11-14', 14,120000.00, 'active'),
-- Đơn 2: Sân 2, 14/11 (cuối tuần): peak 120.000 (đang giữ chỗ)
(2, 2, '2026-11-14', 13,120000.00, 'active'),
-- Đơn 3: Sân 1, 07/11 (cuối tuần): peak 120.000 (đã hoàn thành)
(3, 1, '2026-11-07', 15,120000.00, 'active'),
-- Đơn 4: Sân 3, 13/11 (ngày thường): regular 60.000 -> ĐÃ HỦY (giải phóng)
(4, 3, '2026-11-13', 3,  60000.00, 'cancelled'),
-- Đơn 5: Sân 4, 13/11 (ngày thường): peak 90.000 -> HẾT HẠN (giải phóng)
(5, 4, '2026-11-13', 12, 90000.00, 'expired'),
-- Đơn 6: Sân 2, 10/10 (cuối tuần): peak 120.000 (đã hoàn thành)
(6, 2, '2026-10-10', 14,120000.00, 'active');

-- ===================================================================
-- 8. booking_services : dịch vụ kèm đơn (giá snapshot)
-- ===================================================================
INSERT INTO booking_services (booking_id, service_id, quantity, price_snapshot) VALUES
(1, 1, 2, 10000.00),  -- 2 nước suối
(1, 3, 1, 20000.00),  -- 1 vợt
(3, 4, 1, 35000.00); -- 1 hộp cầu

-- ===================================================================
-- 9. payments : thanh toán cho các đơn confirmed/completed
-- ===================================================================
INSERT INTO payments (booking_id, method, status, amount, paid_at, confirmed_by, reference_code) VALUES
(1, 'cash',     'paid', 240000.00, '2026-11-10 10:00:00', 2, 'CASH-001'),
(3, 'transfer', 'paid', 155000.00, '2026-11-05 19:00:00', 2, 'VCB-20261105-155'),
(6, 'cash',     'paid', 120000.00, '2026-10-08 10:30:00', 2, 'CASH-006');

-- ===================================================================
-- 10. cancellations : chính sách hủy cho đơn 4
-- ===================================================================
INSERT INTO cancellations (booking_id, cancelled_by, cancelled_at, reason) VALUES
(4, 2, '2026-11-10 08:30:00', 'Khách báo bận việc, hủy trước giờ thi đấu > 2 tiếng.');

-- ===================================================================
-- 11. action_logs : nhật ký thao tác
-- ===================================================================
INSERT INTO action_logs (user_id, action, entity_type, entity_id, description, ip_address, created_at) VALUES
(2, 'CONFIRM_BOOKING', 'bookings', 1, 'Xác nhận đơn BK-20261114-001 và nhận tiền mặt', '127.0.0.1', '2026-11-10 10:00:00'),
(1, 'UPDATE_PRICE',    'price_rules', NULL, 'Cập nhật bảng giá peak cuối tuần 120.000', '127.0.0.1', '2026-11-01 08:00:00'),
(2, 'CANCEL_BOOKING',  'bookings', 4, 'Hủy đơn BK-20261113-001 theo yêu cầu khách',     '127.0.0.1', '2026-11-10 08:30:00');

-- ===================================================================
-- 12. system_configs : cấu hình hệ thống
-- ===================================================================
INSERT INTO system_configs (config_key, config_value, description) VALUES
('open_time',       '06:00',  'Giờ mở cửa (hh:mm)'),
('close_time',      '22:00',  'Giờ đóng cửa (hh:mm)'),
('hold_minutes',    '30',     'Số phút tối đa giữ chỗ khi chưa thanh toán'),
('min_cancel_hours','2',      'Số giờ tối thiểu trước giờ thi đấu mới được hủy'),
('currency',        'VND',    'Đơn vị tiền tệ'),
('timezone',        'Asia/Ho_Chi_Minh', 'Múi giờ'),
('peak_start',      '17:00',  'Giờ bắt đầu khung cao điểm (hh:mm)'),
('business_name',   'Sân Cầu Lông Minh Thu', 'Tên cơ sở'),
('contact_phone',   '0900.000.000', 'Số điện thoại liên hệ'),
('contact_email',   'lienhe@sancaulongminhthu.test', 'Email liên hệ'),
('contact_address', '123 Đường Thể Thao, Q.1, TP. Hồ Chí Minh', 'Địa chỉ cơ sở');

INSERT IGNORE INTO system_configs (config_key, config_value, description) VALUES
('business_phone', '0900.000.000', 'Số điện thoại cơ sở'),
('business_address', '123 Đường Thể Thao, Q.1, TP. Hồ Chí Minh', 'Địa chỉ cơ sở'),
('business_email', 'lienhe@sancaulongminhthu.test', 'Email cơ sở'),
('deposit_percent', '30', 'Tỷ lệ đặt cọc tối thiểu'),
('cancel_refund_full_hours', '24', 'Số giờ trước giờ chơi để được hoàn đủ'),
('cancel_refund_partial_percent', '50', 'Tỷ lệ hoàn tiền khi còn dưới số giờ hoàn đủ'),
('low_stock_threshold', '10', 'Ngưỡng cảnh báo tồn kho thấp'),
('bank_id', '', 'Mã BIN ngân hàng nhận chuyển khoản, cần admin cấu hình'),
('bank_account_no', '', 'Số tài khoản nhận chuyển khoản, cần admin cấu hình'),
('bank_account_name', '', 'Tên chủ tài khoản nhận chuyển khoản, cần admin cấu hình');
