<?php
$isAdmin = ($currentUser['role'] ?? session('role')) === 'admin';
$dashboardUrl = $isAdmin ? 'admin/dashboard' : 'admin/';
$currentPath = trim(uri_string(), '/');
$isActive = static function (string $path) use ($currentPath): string {
    $path = trim($path, '/');

    return ($currentPath === $path || ($path !== '' && str_starts_with($currentPath, $path . '/'))) ? ' active' : '';
};
$catalogActive = false;
foreach (['admin/courts', 'admin/time-slots', 'admin/prices', 'admin/services', 'admin/closures'] as $catalogPath) {
    $catalogActive = $catalogActive || $isActive($catalogPath) !== '';
}
?>
<!-- Sidebar Menu Admin -->
<nav class="sidebar-admin bg-dark text-white" id="adminSidebar" aria-label="Điều hướng quản trị">
    <!-- Logo -->
    <div class="sidebar-header p-3 border-bottom border-secondary d-flex justify-content-between align-items-start">
        <div>
            <h5 class="mb-0">
                <i class="bi bi-gear-fill"></i> Quản Lý
            </h5>
            <small class="text-muted">Admin Panel</small>
        </div>
        <button type="button" class="btn btn-sm btn-outline-light admin-sidebar-close d-md-none"
                data-admin-sidebar-close aria-label="Đóng menu">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <!-- Menu Items -->
    <ul class="nav nav-pills flex-column p-2">
        <!-- Dashboard - Prominent Home Button -->
        <li class="nav-item mb-2">
            <a href="<?= site_url($dashboardUrl) ?>" class="nav-link text-white bg-success bg-opacity-50<?= $isActive($dashboardUrl) ?>">
                <i class="bi bi-house-fill"></i> 
                <strong class="sidebar-nav-label">Bảng Điều Khiển</strong>
            </a>
        </li>
        
        <hr class="border-secondary my-2">

        <?php if (($currentUser['role'] ?? session('role')) === 'admin'): ?>
        <li class="nav-item">
            <a href="<?= site_url('admin/users') ?>" class="nav-link text-white<?= $isActive('admin/users') ?>">
                <i class="bi bi-people"></i><span class="sidebar-nav-label">Người Dùng</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= site_url('admin/pages') ?>" class="nav-link text-white<?= $isActive('admin/pages') ?>">
                <i class="bi bi-file-earmark-text"></i><span class="sidebar-nav-label">Quản lý trang</span>
            </a>
        </li>

        <!-- Danh Mục (Collapsible) -->
        <li class="nav-item">
            <button class="nav-link text-white w-100 text-start<?= $catalogActive ? ' active' : '' ?>" data-bs-toggle="collapse" data-bs-target="#menuCatalog" aria-expanded="<?= $catalogActive ? 'true' : 'false' ?>">
                <span class="sidebar-nav-label"><i class="bi bi-folder"></i><span class="sidebar-nav-text">Danh Mục</span></span>
                <i class="bi bi-chevron-down sidebar-catalog-chevron"></i>
            </button>
            <div class="collapse<?= $catalogActive ? ' show' : '' ?>" id="menuCatalog">
                <ul class="nav nav-pills flex-column ms-3 mt-1">
                    <li class="nav-item">
                        <a href="<?= site_url('admin/courts') ?>" class="nav-link text-muted<?= $isActive('admin/courts') ?>">
                            <i class="bi bi-building"></i><span class="sidebar-nav-label">Sân Cầu Lông</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= site_url('admin/time-slots') ?>" class="nav-link text-muted<?= $isActive('admin/time-slots') ?>">
                            <i class="bi bi-clock"></i><span class="sidebar-nav-label">Khung Giờ</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= site_url('admin/prices') ?>" class="nav-link text-muted<?= $isActive('admin/prices') ?>">
                            <i class="bi bi-cash-coin"></i><span class="sidebar-nav-label">Bảng Giá</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= site_url('admin/services') ?>" class="nav-link text-muted<?= $isActive('admin/services') ?>">
                            <i class="bi bi-cup-straw"></i><span class="sidebar-nav-label">Dịch Vụ</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= site_url('admin/closures') ?>" class="nav-link text-muted<?= $isActive('admin/closures') ?>">
                            <i class="bi bi-calendar-x"></i><span class="sidebar-nav-label">Ngày Đóng Cửa</span>
                        </a>
                    </li>
                </ul>
            </div>
        </li>
        <?php endif; ?>

        <li class="nav-item">
            <a href="<?= site_url('admin/today') ?>" class="nav-link text-white<?= $isActive('admin/today') ?>">
                <i class="bi bi-calendar-check"></i><span class="sidebar-nav-label">Lịch hôm nay</span>
            </a>
        </li>

        <!-- Đơn Đặt -->
        <li class="nav-item">
            <a href="<?= site_url('admin/bookings') ?>" class="nav-link text-white<?= $isActive('admin/bookings') ?>">
                <i class="bi bi-bookmark"></i><span class="sidebar-nav-label">Đơn Đặt</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= site_url('admin/chat') ?>" class="nav-link text-white d-flex justify-content-between align-items-center<?= $isActive('admin/chat') ?>">
                <span class="sidebar-nav-label"><i class="bi bi-chat-dots-fill"></i><span class="sidebar-nav-text">Chat Khách Hàng</span></span>
                <span class="badge rounded-pill bg-danger<?= (int) ($chatUnreadCount ?? 0) > 0 ? '' : ' d-none' ?>"
                      data-chat-unread-count aria-live="polite"><?= esc((int) ($chatUnreadCount ?? 0)) ?></span>
            </a>
        </li>

        <!-- Thanh Toán -->
        <li class="nav-item">
            <a href="<?= site_url('admin/payments') ?>" class="nav-link text-white<?= $isActive('admin/payments') ?>">
                <i class="bi bi-credit-card"></i><span class="sidebar-nav-label">Thanh Toán</span>
            </a>
        </li>

        <?php if ($isAdmin): ?>
        <li class="nav-item">
            <a href="<?= site_url('admin/reports/revenue') ?>" class="nav-link text-white<?= $isActive('admin/reports/revenue') ?>">
                <i class="bi bi-bar-chart"></i><span class="sidebar-nav-label">Báo cáo</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= site_url('admin/logs') ?>" class="nav-link text-white<?= $isActive('admin/logs') ?>">
                <i class="bi bi-journal-text"></i><span class="sidebar-nav-label">Nhật ký thao tác</span>
            </a>
        </li>
        <?php endif; ?>

    <!-- Cấu Hình (Admin Only) -->
    <?php if (isset($currentUser) && $currentUser && $currentUser['role'] === 'admin'): ?>
        <li class="nav-item border-top border-secondary mt-2 pt-2">
            <a href="<?= site_url('admin/config') ?>" class="nav-link text-warning<?= $isActive('admin/config') ?>">
                <i class="bi bi-sliders"></i><span class="sidebar-nav-label">Cấu Hình Hệ Thống</span>
            </a>
        </li>
    <?php endif; ?>
    </ul>

    <!-- User Info at Bottom -->
    <div class="sidebar-footer p-3 border-top border-secondary mt-auto">
        <div class="d-flex align-items-center">
            <div class="flex-grow-1">
                <small class="d-block text-muted">Đăng nhập:</small>
                <small class="d-block text-white sidebar-user-name"
                       title="<?= esc($currentUser['full_name'] ?? 'Admin', 'attr') ?>">
                    <?= esc($currentUser['full_name'] ?? 'Admin') ?>
                </small>
            </div>
            <form action="<?= site_url('auth/logout') ?>" method="POST" class="ms-2">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-outline-danger" title="Đăng xuất">
                    <i class="bi bi-box-arrow-right"></i>
                </button>
            </form>
        </div>
    </div>
</nav>
