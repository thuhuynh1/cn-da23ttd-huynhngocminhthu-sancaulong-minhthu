<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item">
        <a href="<?= site_url('admin/users') ?>" class="text-decoration-none">Người Dùng</a>
    </li>
    <li class="breadcrumb-item active">
        <?= $user ? 'Sửa người dùng' : 'Thêm người dùng' ?>
    </li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $formErrors = session()->getFlashdata('errors') ?? []; ?>
<div class="card">
    <div class="card-header bg-success text-white">
        <h4 class="mb-0"><?= $user ? 'Sửa người dùng' : 'Thêm người dùng mới' ?></h4>
    </div>
    <div class="card-body">
        <?= view('components/form_errors', ['errors' => $formErrors]) ?>

        <form method="POST" action="<?= $user ? site_url("admin/users/update/{$user['id']}") : site_url('admin/users/store') ?>">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label" for="full_name">Họ tên *</label>
                <input type="text" id="full_name" name="full_name" class="form-control <?= form_error_class('full_name', $formErrors) ?>" 
                       value="<?= esc(old('full_name', $user['full_name'] ?? '')) ?>" required>
                <?= form_error_feedback('full_name', $formErrors) ?>
            </div>

            <?php if (!$user): ?>
                <div class="mb-3">
                    <label class="form-label" for="email">Email *</label>
                    <input type="email" id="email" name="email" class="form-control <?= form_error_class('email', $formErrors) ?>" 
                           value="<?= esc(old('email', $user['email'] ?? '')) ?>" required>
                    <?= form_error_feedback('email', $formErrors) ?>
                </div>
            <?php else: ?>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control" 
                           value="<?= esc($user['email']) ?>" disabled>
                    <small class="text-muted">Email không thể sửa đổi</small>
                </div>
            <?php endif; ?>

            <div class="mb-3">
                <label class="form-label" for="phone">Số điện thoại *</label>
                <input type="tel" id="phone" name="phone" class="form-control <?= form_error_class('phone', $formErrors) ?>" 
                       value="<?= esc(old('phone', $user['phone'] ?? '')) ?>" placeholder="0xxxxxxxxx" required>
                <?= form_error_feedback('phone', $formErrors) ?>
            </div>

            <?php if (!$user): ?>
                <div class="mb-3">
                    <label class="form-label" for="password">Mật khẩu *</label>
                    <input type="password" id="password" name="password" class="form-control <?= form_error_class('password', $formErrors) ?>" 
                           placeholder="Tối thiểu 8 ký tự" required>
                    <?= form_error_feedback('password', $formErrors) ?>
                </div>
            <?php endif; ?>

            <div class="mb-3">
                <label class="form-label" for="role">Vai trò *</label>
                <select id="role" name="role" class="form-select <?= form_error_class('role', $formErrors) ?>" required>
                    <option value="">-- Chọn vai trò --</option>
                    <?php foreach ($roles as $key => $label): ?>
                        <option value="<?= $key ?>" <?= old('role', $user['role'] ?? '') === $key ? 'selected' : '' ?>>
                            <?= esc($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= form_error_feedback('role', $formErrors) ?>
            </div>

            <div class="mb-3">
                <label class="form-label" for="status">Trạng thái *</label>
                <select id="status" name="status" class="form-select <?= form_error_class('status', $formErrors) ?>" required>
                    <option value="active" <?= old('status', $user['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Hoạt động</option>
                    <option value="inactive" <?= old('status', $user['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Khóa</option>
                </select>
                <?= form_error_feedback('status', $formErrors) ?>
            </div>

            <div class="mb-3">
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-check-circle"></i> <?= $user ? 'Cập nhật' : 'Tạo tài khoản' ?>
                </button>
                <a href="<?= site_url('admin/users') ?>" class="btn btn-secondary">
                    <i class="bi bi-x-circle"></i> Hủy
                </a>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
