<?= $this->extend($layout) ?>

<?= $this->section('content') ?>
<?php
$isCustomer = ($currentUser['role'] ?? '') === 'customer';
$notificationsPath = $isCustomer ? 'customer/notifications' : 'admin/notifications';
?>
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">Thông báo</h1>
        <form method="post" action="<?= site_url('notifications/read-all') ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-success">Đánh dấu đã đọc tất cả</button>
        </form>
    </div>
    <?php if ($notifications === []): ?>
        <div class="alert alert-secondary">Bạn chưa có thông báo nào.</div>
    <?php else: ?>
        <div class="list-group mb-3">
            <?php foreach ($notifications as $notification): ?>
                <article class="list-group-item <?= empty($notification['is_read']) ? 'fw-bold' : '' ?>">
                    <div class="d-flex flex-column flex-md-row justify-content-between gap-1">
                        <strong><?= esc($notification['title']) ?></strong>
                        <small class="text-muted"><?= esc(time_ago_vi($notification['created_at'])) ?></small>
                    </div>
                    <p class="small mt-2 mb-2"><?= esc($notification['body']) ?></p>
                    <?php if (! empty($notification['password_reset_otp'])): ?>
                        <?php $resetOtp = $notification['password_reset_otp']; ?>
                        <div class="border rounded p-3 mb-2 bg-light">
                            <div class="small text-muted mb-1">
                                Khách: <?= esc($resetOtp['customer_name']) ?> (<?= esc($resetOtp['customer_email']) ?>)
                            </div>
                            <?php if ($resetOtp['code'] !== null): ?>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <code class="fs-3 fw-bold text-dark font-monospace user-select-all"><?= esc($resetOtp['code']) ?></code>
                                    <button
                                        class="btn btn-sm btn-outline-primary copy-reset-otp"
                                        type="button"
                                        data-copy-code="<?= esc($resetOtp['code'], 'attr') ?>"
                                    >Sao chép mã</button>
                                </div>
                                <small class="text-success">Mã còn hiệu lực khoảng <?= (int) $resetOtp['expires_in_minutes'] ?> phút.</small>
                            <?php else: ?>
                                <span class="badge text-bg-secondary">Mã đã hết hạn hoặc đã sử dụng</span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <form method="post" action="<?= site_url('notifications/' . $notification['id'] . '/read') ?>" class="notification-item-form">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm btn-outline-secondary" type="submit">
                            <?= empty($notification['is_read']) ? 'Mở thông báo' : 'Xem lại' ?>
                        </button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
        <script>
        document.querySelectorAll('.copy-reset-otp').forEach((button) => {
            button.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(button.dataset.copyCode);
                    button.textContent = 'Đã sao chép';
                } catch {
                    button.textContent = 'Không thể sao chép';
                }
            });
        });
        </script>
        <?php if ($totalPages > 1): ?>
            <nav aria-label="Phân trang thông báo">
                <ul class="pagination flex-wrap">
                    <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                        <li class="page-item <?= $pageNumber === $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= site_url($notificationsPath . '?page=' . $pageNumber) ?>"><?= esc($pageNumber) ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
