<?php
$configs = $configs ?? $config ?? [];
$currentPath = trim(uri_string(), '/');
$isActive = static function (string $path) use ($currentPath): bool {
    $path = trim($path, '/');

    return $path === ''
        ? $currentPath === ''
        : ($currentPath === $path || str_starts_with($currentPath, $path . '/'));
};
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= site_url('/') ?>">
            <i class="bi bi-shuttle" aria-hidden="true"></i>
            <?= esc($configs['business_name'] ?? 'Sân Cầu Lông Minh Thu') ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navPublic" aria-controls="navPublic" aria-expanded="false" aria-label="Mở menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navPublic">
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
            <div class="navbar-nav">
                <div class="nav-item dropdown">
                    <button class="btn btn-light text-success fw-semibold dropdown-toggle customer-account-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle me-1" aria-hidden="true"></i>Tài khoản
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end customer-account-menu">
                        <li><span class="dropdown-header">Bắt đầu sử dụng</span></li>
                        <li><a class="dropdown-item" href="<?= site_url('auth/login') ?>"><i class="bi bi-box-arrow-in-right me-2" aria-hidden="true"></i>Đăng nhập</a></li>
                        <li><a class="dropdown-item" href="<?= site_url('auth/signup') ?>"><i class="bi bi-person-plus me-2" aria-hidden="true"></i>Đăng ký tài khoản</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><span class="dropdown-header">TRỢ GIÚP</span></li>
                        <li><a class="dropdown-item" href="<?= site_url('contact') ?>"><i class="bi bi-telephone me-2" aria-hidden="true"></i>Liên hệ</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</nav>
