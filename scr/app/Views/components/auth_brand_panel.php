<aside class="auth-brand-panel">
    <a class="auth-brand-panel__brand" href="<?= site_url('/') ?>">
        <i class="bi bi-shuttle" aria-hidden="true"></i>
        <?= esc($config['business_name'] ?? 'Sân Cầu Lông Minh Thu') ?>
    </a>
    <p class="auth-brand-panel__eyebrow"><?= esc($panelEyebrow) ?></p>
    <h2><?= esc($panelTitle) ?></h2>
    <p class="auth-brand-panel__description"><?= esc($panelDescription) ?></p>
    <div class="auth-brand-panel__art" aria-hidden="true">
        <span class="auth-brand-panel__ring auth-brand-panel__ring--one"></span>
        <span class="auth-brand-panel__ring auth-brand-panel__ring--two"></span>
        <span class="auth-brand-panel__ring auth-brand-panel__ring--three"></span>
        <span class="auth-brand-panel__trophy"><i class="bi bi-trophy" aria-hidden="true"></i></span>
    </div>
    <ul class="auth-brand-panel__features">
        <li><i class="bi bi-calendar-check" aria-hidden="true"></i>Xem lịch trống theo thời gian thực</li>
        <li><i class="bi bi-qr-code" aria-hidden="true"></i>Thanh toán QR VietQR tiện lợi</li>
        <li><i class="bi bi-chat-dots" aria-hidden="true"></i>Nhân viên hỗ trợ trực tuyến</li>
    </ul>
</aside>
