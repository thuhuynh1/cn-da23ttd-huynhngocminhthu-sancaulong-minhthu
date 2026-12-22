<?= $this->extend('layouts/layout_customer') ?>

<?= $this->section('content') ?>
<?php $formErrors = session()->getFlashdata('errors') ?? []; ?>
<section class="auth-page">
    <div class="auth-page__layout">
        <?= view('components/auth_brand_panel', [
            'config' => $config,
            'panelEyebrow' => 'ĐẶT SÂN ONLINE 24/7',
            'panelTitle' => 'Xác minh tài khoản',
            'panelDescription' => 'Bảo vệ thông tin của bạn trong quá trình khôi phục mật khẩu.',
        ]) ?>
        <div class="auth-form-panel">
            <div class="auth-form-mobile-brand"><i class="bi bi-shuttle" aria-hidden="true"></i> <?= esc($config['business_name'] ?? 'Sân Cầu Lông Minh Thu') ?></div>
            <div class="auth-form-card">
                    <p class="auth-card__eyebrow">Bảo mật tài khoản</p>
                    <h1 class="auth-card__title">Xác minh mã</h1>
                    <p class="auth-card__subtitle">Nhập mã 6 số do nhân viên gửi cho bạn.</p>
                    <?= view('components/form_errors', ['errors' => $formErrors]) ?>

                    <?= form_open('auth/forgot/verify') ?>
                        <div class="mb-3">
                            <label class="form-label" for="otp">Mã xác minh</label>
                            <div class="input-group auth-input-group">
                                <span class="input-group-text"><i class="bi bi-shield-lock" aria-hidden="true"></i></span>
                                <input
                                    type="text"
                                    id="otp"
                                    name="otp"
                                    class="form-control <?= form_error_class('otp', $formErrors) ?>"
                                    inputmode="numeric"
                                    autocomplete="one-time-code"
                                    pattern="[0-9]{6}"
                                    maxlength="6"
                                    required
                                    autofocus
                                >
                            </div>
                            <?= form_error_feedback('otp', $formErrors) ?>
                        </div>
                        <button type="submit" class="btn btn-success w-100 auth-card__submit">Xác minh mã</button>
                    <?= form_close() ?>

                    <p class="auth-card__links mb-0">
                        <a href="<?= site_url('auth/forgot') ?>">Yêu cầu mã mới</a>
                    </p>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
