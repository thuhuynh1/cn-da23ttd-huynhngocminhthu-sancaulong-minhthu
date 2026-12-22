<?= $this->extend('layouts/layout_customer') ?>

<?= $this->section('meta') ?>
<meta name="referrer" content="no-referrer">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $formErrors = session()->getFlashdata('errors') ?? []; ?>
<section class="auth-page">
    <div class="auth-page__layout">
        <?= view('components/auth_brand_panel', [
            'config' => $config,
            'panelEyebrow' => 'ĐẶT SÂN ONLINE 24/7',
            'panelTitle' => 'Tạo mật khẩu mới',
            'panelDescription' => 'Hoàn tất cập nhật để tiếp tục đặt sân và quản lý lịch của bạn.',
        ]) ?>
        <div class="auth-form-panel">
            <div class="auth-form-mobile-brand"><i class="bi bi-shuttle" aria-hidden="true"></i> <?= esc($config['business_name'] ?? 'Sân Cầu Lông Minh Thu') ?></div>
            <div class="auth-form-card">
                <p class="auth-card__eyebrow">Bảo mật tài khoản</p>
                <h1 class="auth-card__title">Đặt lại mật khẩu</h1>
                <p class="auth-card__subtitle">Tạo mật khẩu mới để tiếp tục sử dụng tài khoản.</p>
                <?= view('components/form_errors', ['errors' => $formErrors]) ?>

                <?= form_open('auth/forgot/reset') ?>

                    <div class="mb-3">
                        <label class="form-label" for="password">Mật khẩu mới (tối thiểu 8 ký tự)</label>
                        <div class="input-group auth-input-group">
                            <span class="input-group-text"><i class="bi bi-lock" aria-hidden="true"></i></span>
                            <input type="password" id="password" name="password" class="form-control <?= form_error_class('password', $formErrors) ?>" autocomplete="new-password" required autofocus>
                            <button class="btn btn-outline-secondary auth-password-toggle" type="button" data-password-toggle="password" aria-label="Hiện mật khẩu" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
                        </div>
                        <?= form_error_feedback('password', $formErrors) ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="pass_confirm">Nhập lại mật khẩu</label>
                        <div class="input-group auth-input-group">
                            <span class="input-group-text"><i class="bi bi-lock-fill" aria-hidden="true"></i></span>
                            <input type="password" id="pass_confirm" name="pass_confirm" class="form-control <?= form_error_class('pass_confirm', $formErrors) ?>" autocomplete="new-password" required>
                            <button class="btn btn-outline-secondary auth-password-toggle" type="button" data-password-toggle="pass_confirm" aria-label="Hiện mật khẩu" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
                        </div>
                        <?= form_error_feedback('pass_confirm', $formErrors) ?>
                    </div>

                    <button type="submit" class="btn btn-success w-100 auth-card__submit">
                        <i class="bi bi-check-circle"></i> Cập nhật mật khẩu
                    </button>
                <?= form_close() ?>

                <p class="auth-card__links mb-0">
                    <a href="<?= site_url('auth/forgot') ?>">Yêu cầu mã xác minh mới</a>
                </p>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
