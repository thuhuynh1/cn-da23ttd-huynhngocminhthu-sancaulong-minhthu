<?= $this->extend('layouts/layout_customer') ?>

<?= $this->section('title') ?>Hỗ Trợ Trực Tuyến<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container py-4">
<div class="card">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h1 class="h4 mb-1">Hỗ Trợ Trực Tuyến</h1>
            <p class="text-muted mb-0">
                <?= (int) $chatBookingId > 0 ? 'Trao đổi về đơn đặt sân #' . esc($chatBookingId) : 'Cuộc trò chuyện chung với nhân viên.' ?>
                Cửa sổ chat đang mở ở góc dưới màn hình.
            </p>
        </div>
        <a href="<?= site_url('customer/chat') ?>" class="btn btn-outline-success">Danh sách cuộc trò chuyện</a>
    </div>
</div>
</div>
<?= $this->endSection() ?>
