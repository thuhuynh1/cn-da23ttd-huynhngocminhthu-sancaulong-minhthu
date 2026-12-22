<?php
$config = $config ?? [];
$isBankConfigured = (new \App\Services\PaymentService())->isBankConfigured($config);
$bookingCode = (string) $bookingCode;
$content = (string) ($content ?? strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $bookingCode)));
$bankAccountName = normalize_bank_account_name((string) ($config['bank_account_name'] ?? ''));
?>
<?php if ($isBankConfigured): ?>
    <section class="order-qr card" data-booking-id="<?= esc($bookingId ?? '', 'attr') ?>" data-booking-code="<?= esc($bookingCode, 'attr') ?>" data-payload="<?= esc($payload, 'attr') ?>" <?= isset($endpoint) ? 'data-endpoint="' . esc($endpoint, 'attr') . '"' : '' ?>>
        <?php if (empty($compact)): ?>
            <header class="card-header">
                <h3 class="order-qr__title h5 mb-0"><?= esc($title ?? 'Thanh toán bằng QR') ?></h3>
            </header>
        <?php endif; ?>
        <div class="card-body">
            <div class="order-qr__layout">
                <div class="order-qr__visual">
                    <div class="order-qr__svg" role="img" aria-label="Mã QR thanh toán đơn <?= esc($bookingCode, 'attr') ?>" hidden></div>
                    <?php if (empty($compact)): ?>
                        <p class="order-qr__caption small text-muted mb-0">Quét bằng ứng dụng ngân hàng</p>
                    <?php endif; ?>
                </div>
                <?php if (empty($compact)): ?>
                    <dl class="order-qr__details mb-0">
                        <dt>Ngân hàng</dt>
                        <dd class="order-qr__bank"><?= esc(bank_name((string) ($config['bank_id'] ?? ''))) ?></dd>
                        <dt>Số tài khoản</dt>
                        <dd class="order-qr__account">
                            <span><?= esc((string) ($config['bank_account_no'] ?? '')) ?></span>
                            <button type="button" class="order-qr__copy-account btn btn-outline-secondary btn-sm" data-copy-text="<?= esc((string) ($config['bank_account_no'] ?? ''), 'attr') ?>" aria-label="Sao chép số tài khoản" title="Sao chép số tài khoản"><i class="bi bi-clipboard" aria-hidden="true"></i></button>
                        </dd>
                        <dt>Chủ tài khoản</dt>
                        <dd class="order-qr__account-name"><?= esc($bankAccountName) ?></dd>
                        <dt>Số tiền</dt>
                        <dd class="order-qr__amount"><?= esc(format_vnd($amount)) ?></dd>
                        <dt>Nội dung chuyển khoản</dt>
                        <dd class="order-qr__content-row">
                            <span class="order-qr__content"><?= esc($content) ?></span>
                            <button type="button" class="order-qr__copy-content btn btn-outline-secondary btn-sm" data-copy-text="<?= esc($content, 'attr') ?>" aria-label="Sao chép nội dung chuyển khoản" title="Sao chép nội dung"><i class="bi bi-clipboard" aria-hidden="true"></i></button>
                        </dd>
                    </dl>
                <?php endif; ?>
            </div>
            <?php if (empty($compact)): ?>
                <p class="order-qr__fallback small text-muted mb-0 mt-3">Thông tin trên vẫn có thể dùng khi không hiển thị được mã QR.</p>
                <span class="order-qr__copy-status visually-hidden" aria-live="polite"></span>
                <span class="order-qr__error small text-danger" aria-live="polite"></span>
            <?php endif; ?>
        </div>
    </section>
    <?php if (empty($qrScriptsLoaded)): ?>
        <script src="<?= esc(base_url('assets/js/vendor/qrcode.min.js'), 'attr') ?>" defer></script>
        <script src="<?= esc(base_url('assets/js/order-qr.js'), 'attr') ?>" defer></script>
    <?php endif; ?>
<?php endif; ?>
