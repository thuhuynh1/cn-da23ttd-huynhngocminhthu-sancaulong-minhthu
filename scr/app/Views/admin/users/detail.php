<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('content') ?>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h3 mb-1">Thông tin người dùng</h1>
            <span class="badge bg-<?= $user['status'] === 'active' ? 'success' : 'secondary' ?>">
                <?= esc($user['status'] === 'active' ? 'Hoạt động' : 'Đã khóa') ?>
            </span>
            <?php if ($bookingBlocked): ?>
                <span class="badge bg-warning text-dark" title="<?= esc($user['booking_block_reason'] ?? '', 'attr') ?>">
                    Tạm khóa đặt đến <?= esc(date('d/m H:i', strtotime($user['booking_blocked_until']))) ?>
                </span>
            <?php endif; ?>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="<?= site_url('admin/users') ?>">Quay lại</a>
            <?php if ($currentUser['role'] === 'admin'): ?>
                <a class="btn btn-outline-primary" href="<?= site_url('admin/users/edit/' . $user['id']) ?>">Sửa</a>
            <?php endif; ?>
        </div>
    </div>
    <section class="card">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Họ tên</dt>
                <dd class="col-sm-9"><?= esc($user['full_name']) ?></dd>
                <dt class="col-sm-3">Email</dt>
                <dd class="col-sm-9"><?= esc($user['email']) ?></dd>
                <dt class="col-sm-3">Số điện thoại</dt>
                <dd class="col-sm-9"><?= esc($user['phone']) ?></dd>
                <dt class="col-sm-3">Vai trò</dt>
                <dd class="col-sm-9"><?= esc(label_role($user['role'])) ?></dd>
            </dl>
        </div>
    </section>
</div>
<?= $this->endSection() ?>
