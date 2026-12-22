-- =====================================================================
--  schema.sql
--  CSDL cho website đặt sân & quản lý dịch vụ Sân Cầu Lông
--  MySQL 5.7+ / MariaDB 10.2+ , engine InnoDB, charset utf8mb4
--  Thực thi:  mysql -u <user> -p < schema.sql
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Tạo CSDL
-- ---------------------------------------------------------------------
DROP DATABASE IF EXISTS sancaulong;
CREATE DATABASE sancaulong
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE sancaulong;

-- ===================================================================
-- 1. users : tài khoản (admin / staff / customer)
-- ===================================================================
CREATE TABLE users (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    full_name       VARCHAR(150)    NOT NULL,
    email           VARCHAR(150)    NOT NULL,
    phone           VARCHAR(20)     NOT NULL,
    password_hash   VARCHAR(255)    NOT NULL,
    role            ENUM('admin','staff','customer') NOT NULL DEFAULT 'customer',
    status          ENUM('active','inactive')        NOT NULL DEFAULT 'active',
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_users_email (email),
    UNIQUE KEY uk_users_phone (phone),
    KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- 2. courts : sân cầu lông
-- ===================================================================
CREATE TABLE courts (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    code            VARCHAR(20)     NOT NULL,
    name            VARCHAR(100)    NOT NULL,
    court_type      ENUM('indoor','outdoor') NOT NULL DEFAULT 'indoor',
    status          ENUM('active','maintenance') NOT NULL DEFAULT 'active',
    description     TEXT            NULL,
    image_url       VARCHAR(255)    NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_courts_code (code),
    KEY idx_courts_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- 3. time_slots : khung giờ (06:00-07:00 ... 21:00-22:00)
--    category = regular (thường) / peak (cao điểm)
-- ===================================================================
CREATE TABLE time_slots (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    start_time      TIME            NOT NULL,
    end_time        TIME            NOT NULL,
    category        ENUM('regular','peak') NOT NULL DEFAULT 'regular',
    is_active       TINYINT(1)      NOT NULL DEFAULT 1,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_slots_time (start_time, end_time),
    KEY idx_slots_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- 4. price_rules : bảng giá theo sân × loại khung giờ × loại ngày
--    (court_id, slot_category, day_type) -> price
-- ===================================================================
CREATE TABLE price_rules (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    court_id        INT UNSIGNED    NOT NULL,
    slot_category   ENUM('regular','peak') NOT NULL,
    day_type        ENUM('weekday','weekend') NOT NULL,
    price           DECIMAL(10,2)   NOT NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_price_court_cat_day (court_id, slot_category, day_type),
    CONSTRAINT fk_price_court FOREIGN KEY (court_id)
        REFERENCES courts(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CHECK (price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- 5. bookings : đơn đặt
--    status: pending_payment | reserved | confirmed | completed | cancelled | expired
-- ===================================================================
CREATE TABLE bookings (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    code            VARCHAR(30)     NOT NULL,
    customer_id     INT UNSIGNED    NOT NULL,
    staff_id        INT UNSIGNED    NULL,
    status          ENUM('pending_payment','reserved','confirmed','completed','cancelled','expired')
                        NOT NULL DEFAULT 'pending_payment',
    total_amount    DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
    note            VARCHAR(500)    NULL,
    hold_expires_at DATETIME        NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_bookings_code (code),
    KEY idx_bookings_customer (customer_id),
    KEY idx_bookings_status (status),
    KEY idx_bookings_created (created_at),
    CONSTRAINT fk_booking_customer FOREIGN KEY (customer_id)
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_booking_staff FOREIGN KEY (staff_id)
        REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CHECK (total_amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- 6. booking_slots : chi tiết đặt sân (mỗi dòng = 1 sân + 1 ngày + 1 khung giờ)
--    *** BẢNG CHỐNG ĐẶT TRÙNG ***
--    active_guard = cột sinh (generated): =1 khi status='active', NULL khi hủy/hết hạn.
--    UNIQUE (court_id, booking_date, time_slot_id, active_guard):
--      - mỗi (sân, ngày, khung giờ) chỉ có tối đa 1 dòng active (guard=1)
--      - các dòng cancelled/expired có guard=NULL -> không chặn đặt lại
--    price_snapshot : giá tại thời điểm đặt (đổi giá sau không sai đơn cũ)
-- ===================================================================
CREATE TABLE booking_slots (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    booking_id      INT UNSIGNED    NOT NULL,
    court_id        INT UNSIGNED    NOT NULL,
    booking_date    DATE            NOT NULL,
    time_slot_id    INT UNSIGNED    NOT NULL,
    price_snapshot  DECIMAL(10,2)   NOT NULL,
    status          ENUM('active','cancelled','expired') NOT NULL DEFAULT 'active',
    active_guard    INT UNSIGNED    GENERATED ALWAYS AS
                        (CASE WHEN status = 'active' THEN 1 ELSE NULL END) STORED,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_bs_court_date_slot_guard (court_id, booking_date, time_slot_id, active_guard),
    KEY idx_bs_booking (booking_id),
    KEY idx_bs_court_date (court_id, booking_date),
    KEY idx_bs_slot_date (time_slot_id, booking_date),
    CONSTRAINT fk_bs_booking FOREIGN KEY (booking_id)
        REFERENCES bookings(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_bs_court FOREIGN KEY (court_id)
        REFERENCES courts(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_bs_timeslot FOREIGN KEY (time_slot_id)
        REFERENCES time_slots(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CHECK (price_snapshot >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- 7. services : dịch vụ đi kèm (nước, thuê vợt, bán cầu ...)
--    is_inventory=1 -> có tồn kho (hàng hóa); 0 -> dịch vụ thuê/không lưu kho
-- ===================================================================
CREATE TABLE services (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    name            VARCHAR(150)    NOT NULL,
    description     TEXT            NULL,
    unit_price      DECIMAL(10,2)   NOT NULL,
    is_inventory    TINYINT(1)      NOT NULL DEFAULT 0,
    stock_quantity  INT             NOT NULL DEFAULT 0,
    image_url       VARCHAR(255)    NULL,
    status          ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_services_status (status),
    CHECK (unit_price >= 0),
    CHECK (stock_quantity >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- 8. booking_services : dịch vụ trong đơn (kèm số lượng + giá snapshot)
-- ===================================================================
CREATE TABLE booking_services (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    booking_id      INT UNSIGNED    NOT NULL,
    service_id      INT UNSIGNED    NOT NULL,
    quantity        INT UNSIGNED    NOT NULL DEFAULT 1,
    price_snapshot  DECIMAL(10,2)   NOT NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_bsvc_booking_service (booking_id, service_id),
    KEY idx_bsvc_service (service_id),
    CONSTRAINT fk_bsvc_booking FOREIGN KEY (booking_id)
        REFERENCES bookings(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_bsvc_service FOREIGN KEY (service_id)
        REFERENCES services(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CHECK (quantity > 0),
    CHECK (price_snapshot >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- 9. payments : thanh toán
--    method: cash | transfer ; status: pending | paid | refunded | failed
-- ===================================================================
CREATE TABLE payments (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    booking_id      INT UNSIGNED    NOT NULL,
    method          ENUM('cash','transfer') NOT NULL,
    status          ENUM('pending','paid','refunded','failed') NOT NULL DEFAULT 'pending',
    amount          DECIMAL(12,2)   NOT NULL,
    paid_at         DATETIME        NULL,
    confirmed_by    INT UNSIGNED    NULL,
    reference_code  VARCHAR(100)    NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_pay_booking (booking_id),
    KEY idx_pay_status (status),
    KEY idx_pay_paid (paid_at),
    CONSTRAINT fk_pay_booking FOREIGN KEY (booking_id)
        REFERENCES bookings(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_pay_confirmer FOREIGN KEY (confirmed_by)
        REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CHECK (amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- 10. cancellations : chính sách hủy (1 đơn - 1 bản ghi hủy)
-- ===================================================================
CREATE TABLE cancellations (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    booking_id      INT UNSIGNED    NOT NULL,
    cancelled_by    INT UNSIGNED    NOT NULL,
    cancelled_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reason          VARCHAR(500)   NOT NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_cancel_booking (booking_id),
    KEY idx_cancel_user (cancelled_by),
    CONSTRAINT fk_cancel_booking FOREIGN KEY (booking_id)
        REFERENCES bookings(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_cancel_user FOREIGN KEY (cancelled_by)
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- 11. action_logs : nhật ký thao tác của admin/nhân viên
-- ===================================================================
CREATE TABLE action_logs (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED   NULL,
    action          VARCHAR(100)   NOT NULL,
    entity_type     VARCHAR(50)    NULL,
    entity_id       INT UNSIGNED   NULL,
    description     VARCHAR(500)   NULL,
    ip_address      VARCHAR(45)    NULL,
    created_at      DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_log_user (user_id),
    KEY idx_log_action (action),
    KEY idx_log_time (created_at),
    CONSTRAINT fk_log_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- 12. system_configs : cấu hình hệ thống
--    (giờ mở/đóng cửa, thời gian giữ chỗ, giờ tối thiểu được hủy ...)
-- ===================================================================
CREATE TABLE system_configs (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    config_key      VARCHAR(100)    NOT NULL,
    config_value    VARCHAR(255)    NOT NULL,
    description     VARCHAR(255)    NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_config_key (config_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- 13. login_attempts : chống brute force (giới hạn đăng nhập sai)
-- ===================================================================
CREATE TABLE login_attempts (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    email           VARCHAR(150)    NOT NULL,
    ip_address      VARCHAR(45)     NOT NULL,
    attempt_count   INT UNSIGNED    NOT NULL DEFAULT 1,
    first_attempt   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    locked_until    DATETIME        NULL,
    PRIMARY KEY (id),
    KEY idx_email_ip (email, ip_address),
    KEY idx_locked (locked_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- 14. password_reset_tokens : token quên mật khẩu (1 lần, có hạn)
-- ===================================================================
CREATE TABLE password_reset_tokens (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED    NOT NULL,
    token_hash      VARCHAR(255)    NOT NULL,
    expires_at      DATETIME        NOT NULL,
    used_at         DATETIME        NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_user_unused (user_id, used_at),
    KEY idx_token (token_hash),
    CONSTRAINT fk_reset_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
