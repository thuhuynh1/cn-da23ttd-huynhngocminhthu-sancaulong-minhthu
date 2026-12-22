<?php if (! empty($isStaff)): ?>
    <div class="alert alert-warning payment-not-configured" role="alert">
        Chưa cấu hình tài khoản nhận tiền nên không tạo được mã QR. Nhân viên vẫn ghi nhận thanh toán thủ công.
        <a class="alert-link" href="<?= site_url('admin/config') ?>">Cấu hình thanh toán</a>
    </div>
<?php else: ?>
    <div class="alert alert-info payment-counter-info" role="status">
        Cơ sở thanh toán tại quầy. Liên hệ
        <a href="tel:<?= esc($config['business_phone'] ?? site_config('business_phone'), 'attr') ?>"><?= esc($config['business_phone'] ?? site_config('business_phone')) ?></a>
        để được hỗ trợ.
    </div>
<?php endif; ?>
