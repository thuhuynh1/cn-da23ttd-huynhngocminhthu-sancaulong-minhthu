<?= $this->extend('layouts/layout_customer') ?>

<?= $this->section('content') ?>
<div class="container">
<div class="text-center py-5">
    <h1 class="display-1 fw-bold text-success mb-0">404</h1>
    <p class="lead mt-2">Không tìm thấy trang bạn yêu cầu.</p>
    <p class="text-muted">Đường dẫn có thể đã bị thay đổi hoặc không tồn tại.</p>
    <a href="<?= site_url('/') ?>" class="btn btn-success mt-2">
        <i class="bi bi-house"></i> Về trang chủ
    </a>
</div>
</div>
<?= $this->endSection() ?>
