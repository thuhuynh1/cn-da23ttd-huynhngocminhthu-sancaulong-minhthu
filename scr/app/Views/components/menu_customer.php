<?php
$configs = $configs ?? $config ?? [];
$currentPath = trim(uri_string(), '/');
$isActive = static function (string $path) use ($currentPath): bool {
    $path = trim($path, '/');

    return $path === ''
        ? $currentPath === ''
        : ($currentPath === $path || str_starts_with($currentPath, $path . '/'));
};
$notificationCount = max(0, (int) ($notificationUnreadCount ?? 0));
$pendingBookingCount = max(0, (int) ($pendingBookingCount ?? 0));
$accountName = trim((string) ($accountUser['name'] ?? session('name') ?? 'Khách hàng'));
$accountEmail = (string) ($accountUser['email'] ?? '');
$avatarLetter = mb_strtoupper(mb_substr($accountName, 0, 1));
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= site_url('/') ?>">
            <i class="bi bi-shuttle" aria-hidden="true"></i>
            <?= esc($configs['business_name'] ?? 'Sân Cầu Lông Minh Thu') ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navCustomer" aria-controls="navCustomer" aria-expanded="false" aria-label="Mở menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navCustomer">
            <ul class="navbar-nav me-auto">
                <?php foreach ([
                    '' => ['Trang chủ', 'bi-house-door'],
                    'courts' => ['Sân', 'bi-building'],
                    'pricing' => ['Bảng giá', 'bi-cash-coin'],
                    'services' => ['Dịch vụ', 'bi-basket3'],
                    'calendar' => ['Đặt sân', 'bi-calendar-check'],
                ] as $path => [$label, $icon]): ?>
                    <li class="nav-item">
                        <a class="nav-link<?= $isActive($path) ? ' active' : '' ?>" href="<?= $path === '' ? site_url('/') : site_url($path) ?>"<?= $isActive($path) ? ' aria-current="page"' : '' ?>>
                            <i class="bi <?= esc($icon, 'attr') ?>" aria-hidden="true"></i> <?= esc($label) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="navbar-nav navbar-utility-actions">
                <a class="nav-link notification-bell<?= $isActive('customer/notifications') ? ' active' : '' ?>" href="<?= site_url('customer/notifications') ?>" aria-label="Thông báo<?= $notificationCount > 0 ? ': ' . esc($notificationCount) . ' chưa đọc' : '' ?>">
                    <i class="bi bi-bell" aria-hidden="true"></i>
                    <?php if ($notificationCount > 0): ?><span class="badge rounded-pill bg-danger" aria-live="polite"><?= esc($notificationCount) ?></span><?php endif; ?>
                </a>
                <div class="nav-item dropdown">
                    <button class="btn btn-light text-success fw-semibold dropdown-toggle customer-account-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="account-avatar account-avatar--small" aria-hidden="true"><?= esc($avatarLetter) ?></span>
                        <span class="customer-account-label">Tài khoản</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end customer-account-menu">
                        <li>
                            <div class="account-menu-identity">
                                <span class="account-avatar" aria-hidden="true"><?= esc($avatarLetter) ?></span>
                                <span class="account-menu-identity__text">
                                    <strong><?= esc($accountName) ?></strong>
                                    <small><?= esc($accountEmail) ?></small>
                                </span>
                            </div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><span class="dropdown-header">ĐẶT SÂN</span></li>
                        <li><a class="dropdown-item<?= $isActive('customer/bookings') || $isActive('booking/history') ? ' active' : '' ?>" href="<?= site_url('customer/bookings') ?>"><i class="bi bi-journal-text me-2" aria-hidden="true"></i>Đơn của tôi<?php if ($pendingBookingCount > 0): ?><span class="badge rounded-pill bg-warning text-dark ms-2"><?= esc($pendingBookingCount) ?></span><?php endif; ?></a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><span class="dropdown-header">THÔNG TIN CÁ NHÂN</span></li>
                        <li><a class="dropdown-item<?= $isActive('auth/profile') ? ' active' : '' ?>" href="<?= site_url('auth/profile') ?>"><i class="bi bi-person-gear me-2" aria-hidden="true"></i>Hồ sơ</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><span class="dropdown-header">TRỢ GIÚP</span></li>
                        <li><a class="dropdown-item<?= $isActive('contact') ? ' active' : '' ?>" href="<?= site_url('contact') ?>"><i class="bi bi-telephone me-2" aria-hidden="true"></i>Liên hệ</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="<?= site_url('auth/logout') ?>" method="POST" class="px-2">
                                <?= csrf_field() ?>
                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Đăng xuất</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</nav>
