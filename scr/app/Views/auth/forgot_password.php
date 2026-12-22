<?= $this->extend('layouts/layout_customer') ?>

<?= $this->section('content') ?>
<?php $formErrors = session()->getFlashdata('errors') ?? []; ?>
<section class="auth-page">
    <div class="auth-page__layout">
        <?= view('components/auth_brand_panel', [
            'config' => $config,
            'panelEyebrow' => 'ĐẶT SÂN ONLINE 24/7',
            'panelTitle' => 'Khôi phục tài khoản',
            'panelDescription' => 'Xác minh an toàn để tiếp tục đặt sân và theo dõi lịch chơi.',
        ]) ?>
        <div class="auth-form-panel">
            <div class="auth-form-mobile-brand"><i class="bi bi-shuttle" aria-hidden="true"></i> <?= esc($config['business_name'] ?? 'Sân Cầu Lông Minh Thu') ?></div>
            <div class="auth-form-card">
                <p class="auth-card__eyebrow">Khôi phục tài khoản</p>
                <h1 class="auth-card__title">Quên mật khẩu?</h1>
                <p class="auth-card__subtitle">Gửi yêu cầu để nhận hướng dẫn xác minh từ nhân viên.</p>
                <?= view('components/form_errors', ['errors' => $formErrors]) ?>

                <?= form_open('auth/forgot') ?>
                    <div class="mb-3">
                        <label class="form-label" for="account">Email hoặc số điện thoại</label>
                        <div class="input-group auth-input-group">
                            <span class="input-group-text"><i class="bi bi-person" aria-hidden="true"></i></span>
                            <input type="text" id="account" name="account" class="form-control" value="<?= esc(old('account')) ?>" autocomplete="username" required autofocus>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success w-100 auth-card__submit">
                        <i class="bi bi-send"></i> Gửi yêu cầu
                    </button>
                <?= form_close() ?>

                <p class="auth-card__helper">
                    Nhập email hoặc số điện thoại đã đăng ký. Sau khi xác minh danh tính, nhân viên sẽ gửi mã xác minh cho bạn.
                    Liên hệ <?= esc(site_config('business_phone', '')) ?> để nhận mã.
                </p>
                <p class="auth-card__links mb-0"><a href="<?= site_url('auth/login') ?>">Quay lại đăng nhập</a></p>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
