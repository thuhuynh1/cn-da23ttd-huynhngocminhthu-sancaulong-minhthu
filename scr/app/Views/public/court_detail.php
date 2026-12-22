<?= $this->extend('layouts/layout_customer') ?>

<?= $this->section('title') ?>
<?= esc($court['name']) ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-8">
            <!-- Court Image -->
            <img 
                src="<?= $image ?>" 
                alt="<?= esc($court['name']) ?>" 
                class="img-fluid rounded mb-4"
                style="max-height: 400px; object-fit: cover; width: 100%;"
            >

            <!-- Court Info -->
            <h2><?= esc($court['name']) ?></h2>

            <p class="text-muted mb-4">
                <i class="bi bi-info-circle"></i> <?= esc(label_court_type($court['court_type'])) ?>
            </p>

            <div class="card shadow-sm mb-4">
                <div class="card-header bg-light">
                    <strong><i class="bi bi-info-circle"></i> Mô Tả</strong>
                </div>
                <div class="card-body">
                    <p><?= nl2br(esc($court['description'] ?? 'Chưa có mô tả')) ?></p>
                </div>
            </div>

            <!-- Features -->
            <?php if (!empty($court['features'])): ?>
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-light">
                        <strong><i class="bi bi-star"></i> Tiện Nghi</strong>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled">
                            <?php foreach (explode(',', $court['features']) as $feature): ?>
                                <li><i class="bi bi-check-circle text-success"></i> <?= trim($feature) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Pricing Table -->
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <strong><i class="bi bi-cash-coin"></i> Bảng Giá</strong>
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
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Quick Info Card -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-success text-white">
                    <strong><i class="bi bi-check-circle"></i> Thông Tin Sân</strong>
                </div>
                <div class="card-body">
                    <p>
                        <strong>Mã Sân:</strong> <?= esc($court['code']) ?><br>
                        <strong>Trạng Thái:</strong>
                        <?php if ($court['status'] === 'active'): ?>
                            <span class="badge bg-success"><?= esc(label_court_status($court['status'])) ?></span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark"><?= esc(label_court_status($court['status'])) ?></span>
                        <?php endif; ?><br>
                        <strong>Loại:</strong> <?= esc(label_court_type($court['court_type'])) ?><br>
                        <strong>Giờ mở cửa:</strong> <?= esc(format_time($config['open_time'] ?? '06:00')) ?> - <?= esc(format_time($config['close_time'] ?? '22:00')) ?>
                    </p>
                </div>
            </div>

            <!-- Call-to-Action -->
            <?php if ($court['status'] !== 'active'): ?>
                <div class="alert alert-warning mb-4" role="status">Sân đang bảo trì</div>
            <?php else: ?>
            <div class="card shadow-sm bg-primary text-white mb-4">
                <div class="card-body text-center">
                    <h5 class="card-title">Sẵn Sàng Đặt Sân?</h5>
                    <p class="card-text">Chọn ngày và khung giờ phù hợp</p>
                    <a href="<?= site_url(route_to('public.calendar')) ?>?court_id=<?= (int) $court['id'] ?>&amp;date=<?= esc($selectedDate) ?>" class="btn btn-light">
                        <i class="bi bi-calendar-check"></i> Xem lịch trống và đặt sân
                    </a>
                </div>
            </div>
            <?php endif; ?>

            <!-- Contact Info -->
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <strong><i class="bi bi-telephone"></i> Liên Hệ</strong>
                </div>
                <div class="card-body">
                    <p class="mb-2">
                        <strong>Điện Thoại:</strong><br>
                        <a href="tel:<?= esc($config['business_phone'] ?? site_config('business_phone')) ?>">
                            <?= esc($config['business_phone'] ?? site_config('business_phone')) ?>
                        </a>
                    </p>
                    <p class="mb-0">
                        <strong>Email:</strong><br>
                        <a href="mailto:<?= esc($config['business_email'] ?? site_config('business_email')) ?>">
                            <?= esc($config['business_email'] ?? site_config('business_email')) ?>
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Back Button -->
    <div class="mt-4">
        <a href="<?= site_url(route_to('public.courts')) ?>" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Quay Lại Danh Sách Sân
        </a>
    </div>
</div>

<?= $this->endSection() ?>
