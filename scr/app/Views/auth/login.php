<?= $this->extend('layouts/layout_customer') ?>

<?= $this->section('title') ?>Đăng nhập | <?= esc(site_config('business_name')) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $formErrors = session()->getFlashdata('errors') ?? []; ?>
<section class="auth-page">
    <div class="auth-page__layout">
        <?= view('components/auth_brand_panel', [
            'config' => $config,
            'panelEyebrow' => 'ĐẶT SÂN ONLINE 24/7',
            'panelTitle' => 'Đặt sân nhanh, chơi ngay',
            'panelDescription' => 'Chọn sân, xem lịch trống và sẵn sàng cho trận đấu tiếp theo.',
        ]) ?>
        <div class="auth-form-panel">
            <div class="auth-form-mobile-brand"><i class="bi bi-shuttle" aria-hidden="true"></i> <?= esc($config['business_name'] ?? 'Sân Cầu Lông Minh Thu') ?></div>
            <div class="auth-form-card">
                <p class="auth-card__eyebrow">TÀI KHOẢN KHÁCH HÀNG</p>
                <h1 class="auth-card__title">Chào mừng trở lại</h1>
                <p class="auth-card__subtitle">Đăng nhập để đặt sân và theo dõi đơn của bạn.</p>
                <?= view('components/form_errors', ['errors' => $formErrors]) ?>

                <?= form_open('auth/login') ?>
                    <?php if ($redirect !== ''): ?>
                        <input type="hidden" name="redirect" value="<?= esc($redirect) ?>">
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email hoặc số điện thoại</label>
                        <div class="input-group auth-input-group">
                            <span class="input-group-text"><i class="bi bi-envelope" aria-hidden="true"></i></span>
                            <input type="text" id="email" name="email" class="form-control <?= form_error_class('email', $formErrors) ?>"
                                   value="<?= esc(old('email')) ?>" autocomplete="username" required autofocus>
                        </div>
                        <?= form_error_feedback('email', $formErrors) ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Mật khẩu</label>
                        <div class="input-group auth-input-group">
                            <span class="input-group-text"><i class="bi bi-lock" aria-hidden="true"></i></span>
                            <input type="password" id="password" name="password" class="form-control <?= form_error_class('password', $formErrors) ?>" autocomplete="current-password" required>
                            <button class="btn btn-outline-secondary auth-password-toggle" type="button" data-password-toggle="password" aria-label="Hiện mật khẩu" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
                        </div>
                        <?= form_error_feedback('password', $formErrors) ?>
                    </div>
                    <p class="auth-forgot-link"><a href="<?= site_url('auth/forgot') ?>">Quên mật khẩu?</a></p>
                    <button type="submit" class="btn btn-success w-100 auth-card__submit">
                        <i class="bi bi-box-arrow-in-right"></i> Đăng nhập
                    </button>
                <?= form_close() ?>

                <div class="auth-card__links">
                    <span>Chưa có tài khoản? <a href="<?= site_url('auth/signup') ?>">Đăng ký</a></span>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
