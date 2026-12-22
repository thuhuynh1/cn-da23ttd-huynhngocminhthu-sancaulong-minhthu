<?= $this->extend('layouts/layout_customer') ?>

<?= $this->section('title') ?>
Bảng Giá
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="container py-5">
    <h2 class="mb-4"><i class="bi bi-cash-coin"></i> Bảng Giá</h2>

    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i>
        <strong>Lưu Ý:</strong> Giá áp dụng từ ngày <?= date('d/m/Y') ?>. Mọi tính toán bao gồm VAT.
    </div>

    <?php foreach ($courts as $court): ?>
        <?php $prices = $pricesList[$court['id']] ?? []; ?>
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white">
                <strong><i class="bi bi-building"></i> <?= esc($court['name']) ?></strong>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered text-center">
                        <thead class="table-light">
                            <tr>
                                <th colspan="2">Khung Giờ</th>
                                <th class="bg-info text-white">Ngày Thường</th>
                                <th class="bg-warning">Cuối Tuần</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="2">
                                    <strong><i class="bi bi-sun"></i> Sáng/Chiều (06:00 - 17:00)</strong>
                                </td>
                                <td>
                                    <span class="badge bg-success p-2">
                                        <?= number_format($prices['regular_weekday'] ?? 0, 0, ',', '.') ?> VND
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-success p-2">
                                        <?= number_format($prices['regular_weekend'] ?? 0, 0, ',', '.') ?> VND
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="2">
                                    <strong><i class="bi bi-moon"></i> Tối (17:00 - 22:00)</strong>
                                </td>
                                <td>
                                    <span class="badge bg-danger p-2">
                                        <?= number_format($prices['peak_weekday'] ?? 0, 0, ',', '.') ?> VND
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-danger p-2">
                                        <?= number_format($prices['peak_weekend'] ?? 0, 0, ',', '.') ?> VND
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <!-- Call-to-Action -->
    <div class="alert alert-success mt-5">
        <h5><i class="bi bi-check-circle"></i> Sẵn Sàng Đặt Sân?</h5>
        <p class="mb-0">
            <a href="<?= site_url('calendar') ?>" class="btn btn-success">
                <i class="bi bi-calendar-check"></i> Đặt Sân Ngay
            </a>
        </p>
    </div>
</div>

<?= $this->endSection() ?>
