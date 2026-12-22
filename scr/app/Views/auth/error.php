<?= $this->extend('layouts/layout_customer') ?>

<?= $this->section('content') ?>
<div class="container py-5">
<div class="row justify-content-center">
    <div class="col-md-5 col-lg-4">
        <div class="card shadow-sm mt-5 border-danger">
            <div class="card-body p-4 text-center">
                <i class="bi bi-exclamation-triangle text-danger" style="font-size: 3rem;"></i>
                <h4 class="text-danger mt-3 mb-2">Lỗi</h4>
                <p class="text-muted mb-3"><?= esc($message) ?></p>
                <a href="<?= site_url('/') ?>" class="btn btn-danger">
                    <i class="bi bi-house"></i> Về trang chủ
                </a>
            </div>
        </div>
    </div>
</div>
</div>
<?= $this->endSection() ?>
