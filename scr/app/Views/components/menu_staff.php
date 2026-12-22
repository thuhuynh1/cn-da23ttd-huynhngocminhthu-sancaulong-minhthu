<?php
$configs = $configs ?? $config ?? [];
$currentPath = trim(uri_string(), '/');
$isActive = static function (string $path) use ($currentPath): bool {
    $path = trim($path, '/');

    return $currentPath === $path || str_starts_with($currentPath, $path . '/');
};
$role = (string) session('role');
$notificationCount = max(0, (int) ($notificationUnreadCount ?? 0));
$accountName = trim((string) ($accountUser['name'] ?? session('name') ?? ''));
$accountEmail = (string) ($accountUser['email'] ?? '');
$avatarLetter = mb_strtoupper(mb_substr($accountName, 0, 1));
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= site_url('/') ?>">
            <i class="bi bi-shuttle" aria-hidden="true"></i>
            <?= esc($configs['business_name'] ?? 'Sân Cầu Lông Minh Thu') ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navStaffPublic" aria-controls="navStaffPublic" aria-expanded="false" aria-label="Mở menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navStaffPublic">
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
                <a class="nav-link notification-bell<?= $isActive('admin/notifications') ? ' active' : '' ?>" href="<?= site_url('admin/notifications') ?>" aria-label="Thông báo<?= $notificationCount > 0 ? ': ' . esc($notificationCount) . ' chưa đọc' : '' ?>">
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
                                    <small><?= esc(label_role($role)) ?> · <?= esc($accountEmail) ?></small>
                                </span>
                            </div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item account-menu-admin-link<?= $isActive('admin/dashboard') || $isActive('admin') ? ' active' : '' ?>" href="<?= site_url('admin/dashboard') ?>"><i class="bi bi-speedometer2 me-2" aria-hidden="true"></i>Trang quản trị</a></li>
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
