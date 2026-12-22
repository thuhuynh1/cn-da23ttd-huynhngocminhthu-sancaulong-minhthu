<?php
$notificationUnreadCount = max(0, (int) ($notificationUnreadCount ?? 0));
$notificationLatest = $notificationLatest ?? [];
$notificationListPath = ($currentUser['role'] ?? session('role')) === 'customer'
    ? 'customer/notifications'
    : 'admin/notifications';
?>
<li class="nav-item dropdown notification-menu">
    <button class="nav-link btn btn-link position-relative dropdown-toggle notification-toggle" id="notificationDropdown" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Thông báo">
        <i class="bi bi-bell notification-bell-icon"></i>
        <span class="notification-count badge rounded-pill <?= $notificationUnreadCount > 0 ? '' : 'd-none' ?>" aria-live="polite"><?= esc($notificationUnreadCount) ?></span>
    </button>
    <div class="dropdown-menu dropdown-menu-end notification-dropdown p-0" aria-labelledby="notificationDropdown">
        <div class="notification-dropdown-header d-flex justify-content-between align-items-center gap-2 p-3 border-bottom">
            <strong class="notification-dropdown-title">Thông báo</strong>
            <form method="post" action="<?= site_url('notifications/read-all') ?>">
                <?= csrf_field() ?>
                <button class="btn btn-link btn-sm p-0 text-nowrap notification-mark-all" type="submit">Đánh dấu đã đọc tất cả</button>
            </form>
        </div>
        <div class="notification-dropdown-list">
            <?php if ($notificationLatest === []): ?>
                <p class="text-muted text-center p-3 mb-0">Chưa có thông báo.</p>
            <?php else: ?>
                <?php foreach ($notificationLatest as $notification): ?>
                    <?php
                    $notificationBody = (string) ($notification['body'] ?? '');
                    $isResetRequest = ($notification['type'] ?? '') === 'password_reset_request';
                    $hasResetCode = $isResetRequest
                        && preg_match('/MÃ XÁC MINH:\s*(\d{6})/u', $notificationBody, $resetCodeMatch, PREG_OFFSET_CAPTURE) === 1;
                    ?>
                    <form method="post" action="<?= site_url('notifications/' . $notification['id'] . '/read') ?>" class="notification-item-form">
                        <?= csrf_field() ?>
                        <button class="dropdown-item notification-item <?= empty($notification['is_read']) ? 'notification-item--unread' : 'notification-item--read' ?>" type="submit">
                            <span class="d-block text-wrap notification-item-title"><?= esc($notification['title']) ?></span>
                            <span class="d-block small text-wrap notification-item-body">
                                <?php if ($hasResetCode): ?>
                                    <?= esc(substr($notificationBody, 0, $resetCodeMatch[1][1])) ?><code class="notification-otp-chip"><?= esc($resetCodeMatch[1][0]) ?></code><?= esc(substr($notificationBody, $resetCodeMatch[1][1] + strlen($resetCodeMatch[1][0]))) ?>
                                <?php else: ?>
                                    <?= esc($notificationBody) ?>
                                <?php endif; ?>
                            </span>
                            <span class="d-block small notification-item-time"><?= esc(time_ago_vi($notification['created_at'])) ?></span>
                        </button>
                    </form>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <a class="dropdown-item notification-dropdown-all" href="<?= site_url($notificationListPath) ?>">Xem tất cả</a>
    </div>
</li>
<script>
(() => {
    const badge = document.querySelector('.notification-count');
    if (!badge) return;

    const updateCount = async () => {
        try {
            const response = await fetch('<?= site_url('notifications/unread-count') ?>', {
                credentials: 'same-origin',
                headers: {'Accept': 'application/json'}
            });
            if (!response.ok) throw new Error('Không thể cập nhật số thông báo.');
            const data = await response.json();
            const count = Number(data.count);
            if (!Number.isInteger(count) || count < 0) throw new Error('Số thông báo không hợp lệ.');
            badge.textContent = String(count);
            badge.classList.toggle('d-none', count === 0);
        } catch (error) {
            console.error(error);
        }
    };

    let timer = null;
    const updatePolling = () => {
        if (document.hidden) {
            window.clearInterval(timer);
            timer = null;
            return;
        }
        if (timer === null) {
            updateCount();
            timer = window.setInterval(updateCount, 60000);
        }
    };

    document.addEventListener('visibilitychange', updatePolling);
    updatePolling();
})();
</script>
