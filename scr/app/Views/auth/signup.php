<?= $this->extend('layouts/layout_customer') ?>

<?= $this->section('title') ?>Đăng ký | <?= esc(site_config('business_name')) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $formErrors = session()->getFlashdata('errors') ?? []; ?>
<section class="auth-page">
    <div class="auth-page__layout">
        <?= view('components/auth_brand_panel', [
            'config' => $config,
            'panelEyebrow' => 'ĐẶT SÂN ONLINE 24/7',
            'panelTitle' => 'Tạo tài khoản miễn phí',
            'panelDescription' => 'Đăng ký để đặt sân, theo dõi lịch chơi và nhận hỗ trợ khi cần.',
        ]) ?>
        <div class="auth-form-panel">
            <div class="auth-form-mobile-brand"><i class="bi bi-shuttle" aria-hidden="true"></i> <?= esc($config['business_name'] ?? 'Sân Cầu Lông Minh Thu') ?></div>
            <div class="auth-form-card">
                <p class="auth-card__eyebrow">Tạo tài khoản mới</p>
                <h1 class="auth-card__title">Đăng ký tài khoản</h1>
                <p class="auth-card__subtitle">Đăng ký miễn phí để đặt sân và theo dõi lịch chơi.</p>
                <?= view('components/form_errors', ['errors' => $formErrors]) ?>

                <?= form_open('auth/signup') ?>
                    <div class="mb-3">
                        <label class="form-label" for="full_name">Họ và tên</label>
                        <div class="input-group auth-input-group">
                            <span class="input-group-text"><i class="bi bi-person" aria-hidden="true"></i></span>
                            <input type="text" id="full_name" name="full_name" class="form-control <?= form_error_class('full_name', $formErrors) ?>"
                                   value="<?= esc(old('full_name')) ?>" autocomplete="name" required>
                        </div>
                        <?= form_error_feedback('full_name', $formErrors) ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <div class="input-group auth-input-group">
                            <span class="input-group-text"><i class="bi bi-envelope" aria-hidden="true"></i></span>
                            <input type="email" id="email" name="email" class="form-control <?= form_error_class('email', $formErrors) ?>"
                                   value="<?= esc(old('email')) ?>" autocomplete="email" required>
                        </div>
                        <?= form_error_feedback('email', $formErrors) ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="phone">Số điện thoại (0xxxxxxxxx)</label>
                        <div class="input-group auth-input-group">
                            <span class="input-group-text"><i class="bi bi-telephone" aria-hidden="true"></i></span>
                            <input type="text" id="phone" name="phone" class="form-control <?= form_error_class('phone', $formErrors) ?>"
                                   value="<?= esc(old('phone')) ?>" placeholder="0901234567" autocomplete="tel" required>
                        </div>
                        <?= form_error_feedback('phone', $formErrors) ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="password">Mật khẩu (tối thiểu 8 ký tự)</label>
                        <div class="input-group auth-input-group">
                            <span class="input-group-text"><i class="bi bi-lock" aria-hidden="true"></i></span>
                            <input type="password" id="password" name="password" class="form-control <?= form_error_class('password', $formErrors) ?>" autocomplete="new-password" required>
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
                        <i class="bi bi-person-check"></i> Đăng ký
                    </button>
                <?= form_close() ?>

                <p class="auth-card__links mb-0">
                    Đã có tài khoản?
                    <a href="<?= site_url('auth/login') ?>">Đăng nhập</a>
                </p>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
