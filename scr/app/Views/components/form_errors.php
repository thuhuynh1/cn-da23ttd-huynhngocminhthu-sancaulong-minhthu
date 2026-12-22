<?php
$errors = is_array($errors ?? null) ? $errors : [];
$fieldLabels = [
    'full_name' => 'Họ và tên',
    'email' => 'Email',
    'phone' => 'Số điện thoại',
    'password' => 'Mật khẩu',
    'pass_confirm' => 'Nhập lại mật khẩu',
    'old_password' => 'Mật khẩu cũ',
    'otp' => 'Mã xác minh',
    'court_id' => 'Sân',
    'date' => 'Ngày đặt',
    'slots' => 'Khung giờ',
    'source' => 'Nguồn đặt',
    'note' => 'Ghi chú',
    'code' => 'Mã sân',
    'name' => 'Tên',
    'court_type' => 'Loại sân',
    'status' => 'Trạng thái',
    'description' => 'Mô tả',
    'unit_price' => 'Đơn giá',
    'is_inventory' => 'Quản lý tồn kho',
    'stock_quantity' => 'Số lượng tồn kho',
    'role' => 'Vai trò',
    'config_value' => 'Giá trị cấu hình',
    'closure_date_single' => 'Ngày đóng cửa',
    'closure_date_start' => 'Ngày bắt đầu',
    'closure_date_end' => 'Ngày kết thúc',
    'reason' => 'Lý do',
    'business_name' => 'Tên cơ sở',
    'business_address' => 'Địa chỉ cơ sở',
    'business_phone' => 'Số điện thoại cơ sở',
    'business_email' => 'Email cơ sở',
    'contact_phone' => 'Số điện thoại liên hệ',
    'contact_email' => 'Email liên hệ',
    'contact_address' => 'Địa chỉ cơ sở',
    'open_time' => 'Giờ mở cửa',
    'close_time' => 'Giờ đóng cửa',
    'peak_start' => 'Giờ bắt đầu cao điểm',
    'hold_minutes' => 'Thời gian giữ chỗ',
    'hold_minutes_advance' => 'Thời gian giữ chỗ cho đơn đặt trước',
    'advance_hours' => 'Đặt trước từ',
    'transfer_report_extend_minutes' => 'Gia hạn khi khách báo đã chuyển khoản',
    'min_cancel_hours' => 'Thời gian hủy tối thiểu',
    'cancel_refund_full_hours' => 'Thời gian hoàn đủ',
    'cancel_refund_partial_percent' => 'Phần trăm hoàn tiền',
    'free_cancel_quota' => 'Số lần hủy hoặc trả ô miễn giảm',
    'deposit_percent' => 'Phần trăm đặt cọc',
    'bank_id' => 'Mã ngân hàng',
    'bank_account_no' => 'Số tài khoản',
    'bank_account_name' => 'Tên chủ tài khoản',
    'low_stock_threshold' => 'Ngưỡng cảnh báo tồn kho',
    'currency' => 'Đơn vị tiền tệ',
    'timezone' => 'Múi giờ',
];
?>
<?php if ($errors !== []): ?>
    <div class="alert alert-danger form-error-summary" role="alert" tabindex="-1">
        <strong>Vui lòng kiểm tra các trường:</strong>
        <ul class="mb-0">
            <?php foreach (array_keys($errors) as $field): ?>
                <li><a href="#<?= esc($field) ?>" class="alert-link"><?= esc($fieldLabels[$field] ?? 'Thông tin nhập') ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const firstInvalid = document.querySelector('.is-invalid');
        if (firstInvalid) {
            firstInvalid.focus({preventScroll: true});
            firstInvalid.scrollIntoView({behavior: 'smooth', block: 'center'});
        } else {
            document.querySelector('.form-error-summary')?.focus();
        }
    });
    </script>
<?php endif; ?>
