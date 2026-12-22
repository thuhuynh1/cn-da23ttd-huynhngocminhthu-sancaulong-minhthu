<?= $this->extend(in_array($user['role'], ['admin', 'staff'], true) ? 'layouts/layout_admin' : 'layouts/layout_customer') ?>

<?= $this->section('content') ?>
<?php $formErrors = session()->getFlashdata('errors') ?? []; ?>
<?php if (! in_array($user['role'], ['admin', 'staff'], true)): ?>
<div class="container py-4">
<?php endif; ?>
<div class="row">
    <div class="col-lg-8 mx-auto">
        <h2 class="mb-4"><i class="bi bi-person-circle text-success"></i> Hồ sơ cá nhân</h2>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-success text-white"><i class="bi bi-info-circle"></i> Thông tin cá nhân</div>
            <div class="card-body">
                <?= view('components/form_errors', ['errors' => $formErrors]) ?>
                <?= form_open('auth/profile') ?>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email (không thay đổi)</label>
                            <input type="email" class="form-control" value="<?= esc($user['email']) ?>" disabled>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Vai trò</label>
                            <input type="text" class="form-control" value="<?= esc(label_role($user['role'])) ?>" disabled>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="full_name">Họ và tên</label>
                        <input type="text" id="full_name" name="full_name" class="form-control <?= form_error_class('full_name', $formErrors) ?>"
                               value="<?= esc(old('full_name', $user['full_name'])) ?>" required>
                        <?= form_error_feedback('full_name', $formErrors) ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="phone">Số điện thoại</label>
                        <input type="text" id="phone" name="phone" class="form-control <?= form_error_class('phone', $formErrors) ?>"
                               value="<?= esc(old('phone', $user['phone'])) ?>" required>
                        <?= form_error_feedback('phone', $formErrors) ?>
                    </div>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle"></i> Cập nhật thông tin
                    </button>
                <?= form_close() ?>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-success text-white"><i class="bi bi-lock"></i> Đổi mật khẩu</div>
            <div class="card-body">
                <?= view('components/form_errors', ['errors' => $formErrors]) ?>
                <?= form_open('auth/change-password') ?>
                    <div class="mb-3">
                        <label class="form-label" for="old_password">Mật khẩu cũ</label>
                        <input type="password" id="old_password" name="old_password" class="form-control <?= form_error_class('old_password', $formErrors) ?>" required>
                        <?= form_error_feedback('old_password', $formErrors) ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="password">Mật khẩu mới (tối thiểu 8 ký tự)</label>
                        <input type="password" id="password" name="password" class="form-control <?= form_error_class('password', $formErrors) ?>" required>
                        <?= form_error_feedback('password', $formErrors) ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="pass_confirm">Nhập lại mật khẩu mới</label>
                        <input type="password" id="pass_confirm" name="pass_confirm" class="form-control <?= form_error_class('pass_confirm', $formErrors) ?>" required>
                        <?= form_error_feedback('pass_confirm', $formErrors) ?>
                    </div>

                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-key"></i> Đổi mật khẩu
                    </button>
                <?= form_close() ?>
            </div>
        </div>
    </div>
</div>
<?php if (! in_array($user['role'], ['admin', 'staff'], true)): ?>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
