<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item active">Người Dùng</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-people"></i> Quản lý người dùng</h2>
    <?php if ($currentUser['role'] === 'admin'): ?>
        <a href="<?= site_url('admin/users/create') ?>" class="btn btn-success">
            <i class="bi bi-person-plus"></i> Thêm người dùng
        </a>
    <?php endif; ?>
</div>

<!-- Tìm kiếm -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-9">
                <input type="text" name="search" class="form-control" placeholder="Tìm kiếm theo tên, email, SĐT..." value="<?= esc($search) ?>">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> Tìm kiếm
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Danh sách -->
<div class="card">
    <div class="card-header">
        <strong>Danh sách (<?= $total ?> người dùng)</strong>
    </div>
    <div class="card-body">
        <?php if (empty($users)): ?>
            <p class="text-muted text-center py-4">Không có người dùng nào.</p>
        <?php else: ?>
            <div class="table-responsive responsive-cards-container">
                <table class="table table-hover responsive-cards admin-users-table">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Họ tên</th>
                            <th>Email</th>
                            <th>SĐT</th>
                            <th>Vai trò</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td class="text-nowrap" data-label="ID"><?= $user['id'] ?></td>
                                <td data-label="Họ tên"><span class="admin-cell-truncate" title="<?= esc($user['full_name'], 'attr') ?>"><?= esc($user['full_name']) ?></span></td>
                                <td data-label="Email">
                                    <?php if (str_contains(strtolower((string) $user['email']), '@guest.local')): ?>—
                                    <?php else: ?><span class="admin-cell-truncate" title="<?= esc($user['email'], 'attr') ?>"><?= esc($user['email']) ?></span><?php endif; ?>
                                </td>
                                <td class="text-nowrap" data-label="SĐT"><?= esc($user['phone']) ?></td>
                                <td data-label="Vai trò">
                                    <span class="badge bg-<?= $user['role'] === 'admin' ? 'danger' : ($user['role'] === 'staff' ? 'warning' : 'info') ?> status-<?= esc($user['role'], 'attr') ?>">
                                        <?= esc(label_role($user['role'])) ?>
                                    </span>
                                </td>
                                <td data-label="Trạng thái">
                                    <?php if ($user['status'] === 'active'): ?>
                                        <span class="badge bg-success status-active">Hoạt động</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger status-inactive">Khóa</span>
                                    <?php endif; ?>
                                    <?php if (! empty($user['bookingBlocked'])): ?>
                                        <span class="badge bg-warning text-dark" title="<?= esc($user['booking_block_reason'] ?? '', 'attr') ?>">
                                            Tạm khóa đặt đến <?= esc(date('d/m H:i', strtotime($user['booking_blocked_until']))) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-nowrap" data-label="Thao tác">
                                    <?php if (! empty($user['bookingBlocked'])): ?>
                                        <form method="POST" action="<?= site_url("admin/users/unlock-booking/{$user['id']}") ?>" class="d-inline">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-success">Mở khóa đặt</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($currentUser['role'] === 'admin'): ?>
                                        <div class="user-actions">
                                        <a href="<?= site_url("admin/users/edit/{$user['id']}") ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-pencil"></i> Sửa
                                        </a>
                                        <?php if ((int) $currentUser['id'] !== (int) $user['id']): ?>
                                            <form method="POST" action="<?= site_url("admin/users/toggle-lock/{$user['id']}") ?>" class="d-inline">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-outline-<?= $user['status'] === 'active' ? 'warning' : 'success' ?>"
                                                        onclick="return confirm('<?= $user['status'] === 'active' ? 'Khóa' : 'Mở khóa' ?> tài khoản này?')">
                                                    <i class="bi bi-lock<?= $user['status'] === 'active' ? '-fill' : '' ?>"></i>
                                                    <?= $user['status'] === 'active' ? 'Khóa' : 'Mở khóa' ?>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Chính bạn</span>
                                        <?php endif; ?>
                                        <?php if ($user['deleteEligibility']['can_delete']): ?>
                                            <form method="POST" action="<?= site_url("admin/users/delete/{$user['id']}") ?>" class="d-inline">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-outline-danger"
                                                        onclick="return confirm('Xóa tài khoản này? Hành động này không thể hoàn tác.')">
                                                    <i class="bi bi-trash"></i> Xóa
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="d-inline-block" tabindex="0" data-bs-toggle="tooltip"
                                                  title="<?= esc($user['deleteEligibility']['reason'], 'attr') ?>">
                                                <button type="button" class="btn btn-sm btn-outline-danger" disabled>
                                                    <i class="bi bi-trash"></i> Xóa
                                                </button>
                                            </span>
                                        <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Phân trang -->
            <?php if ($totalPages > 1): ?>
                <nav class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?= $page === $i ? 'active' : '' ?>">
                                <a class="page-link" href="<?= site_url("admin/users?search=" . urlencode($search) . "&page=$i") ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
