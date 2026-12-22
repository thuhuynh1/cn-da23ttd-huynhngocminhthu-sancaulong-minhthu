<?php

if (! function_exists('upload_url')) {
    function upload_url(?string $path, string $placeholder = 'assets/img/placeholder.png'): string
    {
        $path = trim((string) $path);
        if ($path !== '') {
            $relative = ltrim(str_replace('\\', '/', $path), '/');
            if (preg_match('#^(https?:)?//#', $relative) !== 1) {
                $file = FCPATH . ltrim($relative, '/');
                if (is_file($file)) {
                    return base_url($relative);
                }
            }
        }
        return base_url($placeholder);
    }
}

/**
 * Helper dùng chung: định dạng tiền tệ VND, ngày giờ Việt Nam.
 * Tự động được nạp qua BaseController::$helpers.
 */

if (! function_exists('format_vnd')) {
    /**
     * Định dạng tiền tệ VND.
     * Ví dụ: 120000 -> "120.000 ₫"
     */
    function format_vnd($amount): string
    {
        return number_format((float) $amount, 0, ',', '.') . ' ₫';
    }
}

if (! function_exists('format_date_vi')) {
    /**
     * Định dạng ngày: "Y-m-d" -> "dd/mm/YYYY".
     */
    function format_date_vi(?string $date): string
    {
        if (! $date) {
            return '';
        }
        $ts = strtotime($date);

        return $ts ? date('d/m/Y', $ts) : $date;
    }
}

if (! function_exists('format_datetime_vi')) {
    /**
     * Định dạng ngày giờ: -> "dd/mm/YYYY H:i".
     */
    function format_datetime_vi(?string $datetime): string
    {
        if (! $datetime) {
            return '';
        }
        $ts = strtotime($datetime);

        return $ts ? date('d/m/Y H:i', $ts) : $datetime;
    }
}

if (! function_exists('label_trangthai')) {
    /**
     * Nhãn tiếng Việt cho trạng thái đơn đặt.
     */
    function label_trangthai(string $status): string
    {
        $map = [
            'pending_payment' => 'Chờ thanh toán',
            'reserved'        => 'Đã giữ chỗ',
            'confirmed'        => 'Đã xác nhận',
            'completed'        => 'Đã hoàn thành',
            'cancelled'        => 'Đã hủy',
            'expired'          => 'Hết hạn giữ chỗ',
        ];

        return $map[$status] ?? ucfirst($status);
    }
}

if (! function_exists('label_thanhtoan')) {
    /**
     * Nhãn tiếng Việt cho trạng thái thanh toán.
     */
    function label_thanhtoan(string $status, ?float $paidAmount = null): string
    {
        if ($status === 'cancelled_retained') {
            return 'Đã hủy, giữ lại ' . number_format(max(0, $paidAmount ?? 0), 0, ',', '.') . ' đ';
        }

        $map = [
            'unpaid'    => 'Chưa thanh toán',
            'deposited' => 'Đã cọc',
            'paid'      => 'Đã thanh toán',
            'refunded'  => 'Đã hoàn tiền',
        ];

        return $map[$status] ?? ucfirst($status);
    }
}

if (! function_exists('label_booking_slot_status')) {
    function label_booking_slot_status(string $status): string
    {
        return [
            'active'    => 'Đang giữ',
            'cancelled' => 'Đã hủy',
            'expired'   => 'Hết hạn giữ chỗ',
            'released'  => 'Đã trả',
        ][$status] ?? $status;
    }
}

if (! function_exists('label_payment_method')) {
    function label_payment_method(string $method): string
    {
        return [
            'cash'     => 'Tiền mặt',
            'transfer' => 'Chuyển khoản',
        ][$method] ?? $method;
    }
}

if (! function_exists('label_payment_type')) {
    function label_payment_type(string $type): string
    {
        return [
            'deposit' => 'Đặt cọc',
            'payment' => 'Thanh toán',
            'refund'  => 'Hoàn tiền',
        ][$type] ?? $type;
    }
}

if (! function_exists('label_payment_record_status')) {
    function label_payment_record_status(string $status): string
    {
        return [
            'paid'     => 'Đã thanh toán',
            'pending'  => 'Chờ xác nhận',
            'failed'   => 'Thất bại',
            'refunded' => 'Hoàn tiền',
        ][$status] ?? $status;
    }
}

if (! function_exists('label_role')) {
    function label_role(string $role): string
    {
        return ['admin' => 'Quản trị viên', 'staff' => 'Nhân viên', 'customer' => 'Khách hàng'][$role] ?? $role;
    }
}

if (! function_exists('label_court_status')) {
    function label_court_status(string $status): string
    {
        return ['active' => 'Đang hoạt động', 'maintenance' => 'Bảo trì', 'inactive' => 'Ngừng hoạt động'][$status] ?? $status;
    }
}

if (! function_exists('label_service_status')) {
    function label_service_status(string $status): string
    {
        return ['active' => 'Đang kinh doanh', 'inactive' => 'Ngừng kinh doanh'][$status] ?? $status;
    }
}

if (! function_exists('label_court_type')) {
    function label_court_type(string $type): string
    {
        return ['indoor' => 'Trong nhà', 'outdoor' => 'Ngoài trời'][$type] ?? $type;
    }
}

if (! function_exists('label_timeslot_category')) {
    function label_timeslot_category(string $category): string
    {
        return ['regular' => 'Khung giờ thường', 'peak' => 'Khung giờ cao điểm'][$category] ?? $category;
    }
}

if (! function_exists('label_action')) {
    function label_action(string $action): string
    {
        $labels = [
            'SIGNUP' => 'Đăng ký tài khoản',
            'LOGIN_FAILED' => 'Đăng nhập thất bại',
            'LOGIN' => 'Đăng nhập',
            'LOGOUT' => 'Đăng xuất',
            'FORGOT_PASSWORD' => 'Yêu cầu đặt lại mật khẩu',
            'RESET_PASSWORD' => 'Đặt lại mật khẩu',
            'CHANGE_PASSWORD' => 'Đổi mật khẩu',
            'VIEW_DASHBOARD' => 'Xem bảng điều khiển',
            'CREATE_BOOKING' => 'Tạo đơn đặt sân',
            'CONFIRM_BOOKING' => 'Xác nhận đơn đặt sân',
            'CHECK_IN' => 'Nhận sân',
            'CHECK_IN_BOOKING' => 'Nhận sân',
            'COMPLETE_BOOKING' => 'Hoàn thành đơn đặt sân',
            'UPDATE_BOOKING' => 'Cập nhật đơn đặt sân',
            'CANCEL_BOOKING' => 'Hủy đơn đặt sân',
            'CREATE_COURT' => 'Thêm sân',
            'UPDATE_COURT' => 'Cập nhật sân',
            'DELETE_COURT' => 'Xóa sân',
            'CREATE_SERVICE' => 'Thêm dịch vụ',
            'UPDATE_SERVICE' => 'Cập nhật dịch vụ',
            'DELETE_SERVICE' => 'Xóa dịch vụ',
            'ADD_STOCK' => 'Nhập thêm tồn kho',
            'UPDATE_CONFIG' => 'Cập nhật cấu hình',
            'CREATE_USER' => 'Tạo tài khoản',
            'UPDATE_USER' => 'Cập nhật tài khoản',
            'DELETE_USER' => 'Xóa tài khoản',
            'TOGGLE_LOCK_USER' => 'Khóa hoặc mở tài khoản',
            'TOGGLE_TIMESLOT' => 'Thay đổi trạng thái khung giờ',
            'UPDATE_PRICE' => 'Cập nhật giá',
            'CREATE_CLOSURE' => 'Thêm ngày đóng cửa',
            'DELETE_CLOSURE' => 'Xóa ngày đóng cửa',
            'DELETE_CLOSURE_BULK' => 'Xóa nhiều ngày đóng cửa',
            'RECORD_PAYMENT' => 'Ghi nhận thanh toán',
            'REFUND_PAYMENT' => 'Hoàn tiền',
            'ADD_SERVICE' => 'Thêm dịch vụ vào đơn',
            'REMOVE_SERVICE' => 'Xóa dịch vụ khỏi đơn',
            'UPDATE_PROFILE' => 'Cập nhật hồ sơ',
        ];
        return $labels[$action] ?? 'Thao tác khác';
    }
}

if (! function_exists('label_entity')) {
    function label_entity(string $entity): string
    {
        return [
            'bookings' => 'Đơn đặt sân',
            'courts' => 'Sân',
            'services' => 'Dịch vụ',
            'users' => 'Người dùng',
            'system_configs' => 'Cấu hình',
            'payments' => 'Thanh toán',
            'time_slots' => 'Khung giờ',
            'price_rules' => 'Bảng giá',
            'court_closures' => 'Ngày đóng cửa',
            'admin' => 'Quản trị',
        ][$entity] ?? $entity;
    }
}

if (! function_exists('label_action_description')) {
    function label_action_description(string $description): string
    {
        $description = preg_replace_callback(
            '/(Vai trò:\s*)(admin|staff|customer)\b/u',
            static fn (array $match): string => $match[1] . label_role($match[2]),
            $description
        );
        $description = preg_replace_callback(
            '/(Trạng thái:\s*)(active|inactive|maintenance|pending_payment|reserved|confirmed|completed|cancelled|expired)\b/u',
            static function (array $match): string {
                $status = $match[2];
                $label = in_array($status, ['pending_payment', 'reserved', 'confirmed', 'completed', 'cancelled', 'expired'], true)
                    ? label_trangthai($status)
                    : ($status === 'maintenance' ? label_court_status($status) : ($status === 'active' ? 'Hoạt động' : 'Ngừng hoạt động'));
                return $match[1] . $label;
            },
            $description
        );
        return preg_replace_callback(
            '/(Ghi nhận thanh toán\s+)(cash|transfer)\b/u',
            static fn (array $match): string => $match[1] . label_payment_method($match[2]),
            $description
        ) ?? $description;
    }
}

if (! function_exists('bank_name_with_code')) {
    function bank_name_with_code(?string $bankCode): string
    {
        $bankCode = trim((string) $bankCode);
        $banks = [
            '970403' => 'Sacombank',
            '970405' => 'Agribank',
            '970407' => 'Techcombank',
            '970415' => 'VietinBank',
            '970416' => 'ACB',
            '970418' => 'BIDV',
            '970422' => 'MB Bank',
            '970423' => 'TPBank',
            '970426' => 'MSB',
            '970431' => 'Eximbank',
            '970432' => 'VPBank',
            '970436' => 'Vietcombank',
            '970437' => 'HDBank',
            '970440' => 'SeABank',
            '970441' => 'VIB',
            '970443' => 'SHB',
            '970448' => 'OCB',
        ];

        return isset($banks[$bankCode]) ? $banks[$bankCode] . ' (' . $bankCode . ')' : $bankCode;
    }
}

if (! function_exists('bank_name')) {
    function bank_name(?string $bin): string
    {
        $bin = trim((string) $bin);
        $banks = [
            '970436' => 'Vietcombank',
            '970415' => 'VietinBank',
            '970418' => 'BIDV',
            '970405' => 'Agribank',
            '970407' => 'Techcombank',
            '970422' => 'MB Bank',
            '970416' => 'ACB',
            '970432' => 'VPBank',
            '970403' => 'Sacombank',
            '970423' => 'TPBank',
            '970437' => 'HDBank',
            '970441' => 'VIB',
            '970443' => 'SHB',
            '970448' => 'OCB',
            '970426' => 'MSB',
            '970440' => 'SeABank',
            '970431' => 'Eximbank',
        ];

        return $banks[$bin] ?? 'Ngân hàng (mã ' . ($bin !== '' ? $bin : 'chưa cấu hình') . ')';
    }
}

if (! function_exists('normalize_bank_account_name')) {
    function normalize_bank_account_name(string $name): string
    {
        $plain = \App\Services\VietQrService::transliterateVietnamese(trim($name));

        return strtoupper((string) preg_replace('/[^\x20-\x7E]/', '', $plain));
    }
}

if (! function_exists('site_config')) {
    function site_config(string $key, ?string $default = null): ?string
    {
        static $configs;
        if ($configs === null) {
            $configs = (new \App\Models\SystemConfigModel())->allAsKeyed();
        }

        $defaults = [
            'business_name' => 'Sân Cầu Lông Minh Thu',
            'business_phone' => '0900 000 000',
            'business_address' => 'Chưa cập nhật',
            'business_email' => '',
            'open_time' => '06:00',
            'close_time' => '22:00',
            'timezone' => 'Asia/Ho_Chi_Minh',
            'hold_minutes' => '30',
            'hold_minutes_advance' => '720',
            'advance_hours' => '24',
            'transfer_report_extend_minutes' => '720',
            'deposit_percent' => '30',
            'cancel_refund_full_hours' => '24',
            'cancel_refund_partial_percent' => '50',
            'low_stock_threshold' => '10',
            'notify_email_enabled' => '0',
            'notify_email_max_per_hour' => '20',
            'bank_id' => '',
            'bank_account_no' => '',
            'bank_account_name' => '',
        ];

        if (isset($configs[$key]) && trim((string) $configs[$key]) !== '') {
            return $configs[$key];
        }

        $legacyKeys = [
            'business_phone' => 'contact_phone',
            'business_address' => 'contact_address',
            'business_email' => 'contact_email',
            'cancel_refund_full_hours' => 'cancel_refund_hours',
        ];

        $legacyValue = $configs[$legacyKeys[$key] ?? ''] ?? null;
        if ($legacyValue !== null && trim((string) $legacyValue) !== '') {
            return $legacyValue;
        }

        return $default ?? $defaults[$key] ?? null;
    }
}

if (! function_exists('is_slot_past')) {
    function is_slot_past(string $date, string $endTime, ?\DateTimeImmutable $now = null): bool
    {
        $timezone = new \DateTimeZone((string) site_config('timezone', 'Asia/Ho_Chi_Minh'));
        $endTime = strlen($endTime) === 5 ? $endTime . ':00' : $endTime;
        $slotEnd = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $date . ' ' . $endTime, $timezone);
        $dateErrors = \DateTimeImmutable::getLastErrors();

        if ($slotEnd === false
            || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            || $slotEnd->format('Y-m-d H:i:s') !== $date . ' ' . $endTime) {
            throw new \InvalidArgumentException('Invalid slot date or end time.');
        }

        $now = ($now ?? new \DateTimeImmutable('now', $timezone))->setTimezone($timezone);

        return $now >= $slotEnd;
    }
}

if (! function_exists('format_time_range')) {
    function format_time_range(?string $start, ?string $end): string
    {
        if (! $start || ! $end) {
            return '';
        }

        return substr($start, 0, 5) . ' - ' . substr($end, 0, 5);
    }
}

if (! function_exists('format_time')) {
    function format_time(?string $time): string
    {
        return $time ? substr($time, 0, 5) : '';
    }

    if (! function_exists('time_ago_vi')) {
        function time_ago_vi(?string $datetime): string
        {
            if (! $datetime) {
                return '';
            }

            $timestamp = strtotime($datetime);
            if ($timestamp === false) {
                return '';
            }

            $seconds = max(0, time() - $timestamp);
            if ($seconds < 60) {
                return 'Vừa xong';
            }
            if ($seconds < 3600) {
                return floor($seconds / 60) . ' phút trước';
            }
            if ($seconds < 86400) {
                return floor($seconds / 3600) . ' giờ trước';
            }
            if ($seconds < 2592000) {
                return floor($seconds / 86400) . ' ngày trước';
            }

            return format_datetime_vi($datetime);
        }
    }
}
