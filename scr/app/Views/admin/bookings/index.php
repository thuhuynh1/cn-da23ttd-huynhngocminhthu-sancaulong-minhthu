<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('content') ?>
<?php
$query = array_filter([
    'q'              => $search,
    'status'         => $status,
    'payment_status' => $paymentStatus,
    'date_from'      => $dateFrom,
    'date_to'        => $dateTo,
    'transfer_reported' => $transferReported,
], static fn ($value): bool => $value !== '');
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h3 mb-1">Đơn đặt sân</h1>
            <p class="text-muted mb-0">Tổng số <?= number_format($total) ?> đơn</p>
        </div>
        <a class="btn btn-success" href="<?= site_url('admin/bookings/create') ?>">Tạo đơn đặt hộ</a>
    </div>

    <form method="get" action="<?= site_url('admin/bookings') ?>" class="card card-body mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label" for="q">Mã đơn, tên hoặc số điện thoại</label>
                <input class="form-control" id="q" name="q" value="<?= esc($search) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="status">Trạng thái đơn</label>
                <select class="form-select" id="status" name="status">
                    <option value="">Tất cả</option>
                    <?php foreach ([
                        'pending_payment', 'reserved', 'confirmed', 'completed', 'cancelled', 'expired',
                    ] as $option): ?>
                        <option value="<?= esc($option) ?>" <?= $status === $option ? 'selected' : '' ?>>
                            <?= esc(label_trangthai($option)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="payment_status">Thanh toán</label>
                <select class="form-select" id="payment_status" name="payment_status">
                    <option value="">Tất cả</option>
                    <?php foreach (['unpaid', 'deposited', 'paid', 'refunded'] as $option): ?>
                        <option value="<?= esc($option) ?>" <?= $paymentStatus === $option ? 'selected' : '' ?>>
                            <?= esc(label_thanhtoan($option)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="transfer_reported">Báo chuyển khoản</label>
                <select class="form-select" id="transfer_reported" name="transfer_reported">
                    <option value="">Tất cả</option>
                    <option value="1" <?= $transferReported === '1' ? 'selected' : '' ?>>Chờ xác nhận chuyển khoản</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="date_from">Từ ngày tạo</label>
                <input class="form-control" type="date" id="date_from" name="date_from" value="<?= esc($dateFrom) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="date_to">Đến ngày tạo</label>
                <input class="form-control" type="date" id="date_to" name="date_to" value="<?= esc($dateTo) ?>">
            </div>
            <div class="col-md-1 d-grid">
                <button class="btn btn-primary" type="submit">Lọc</button>
            </div>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Mã đơn</th>
                    <th>Khách hàng</th>
                    <th>Ngày tạo</th>
                    <th>Báo chuyển khoản</th>
                    <th>Trạng thái đơn</th>
                    <th>Thanh toán</th>
                    <th class="text-end">Tổng tiền</th>
                    <th class="text-end">Đã thu</th>
                    <th class="text-end">Còn phải thu</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($bookings === []): ?>
                    <tr><td colspan="10"><div class="empty-state"><i class="bi bi-inbox" aria-hidden="true"></i><span>Không tìm thấy đơn đặt sân.</span></div></td></tr>
                <?php endif; ?>
                <?php foreach ($bookings as $booking): ?>
                    <tr>
                        <td class="fw-semibold text-nowrap" data-label="Mã đơn"><?= esc($booking['code']) ?></td>
                        <td data-label="Khách hàng">
                            <span class="admin-cell-truncate" title="<?= esc($booking['full_name'] ?? '', 'attr') ?>"><?= esc($booking['full_name'] ?? '') ?></span><br>
                            <small class="admin-cell-truncate text-muted" title="<?= esc($booking['phone'] ?? '', 'attr') ?>"><?= esc($booking['phone'] ?? '') ?></small>
                        </td>
                        <td class="text-nowrap" data-label="Ngày tạo"><?= esc(format_datetime_vi($booking['created_at'])) ?></td>
                        <td data-label="Báo chuyển khoản" class="transfer-report-cell">
                            <?php if (! empty($booking['transfer_reported_at'])): ?>
                                <?php $transferMinutesLeft = (int) ceil((strtotime((string) $booking['hold_expires_at']) - time()) / 60); ?>
                                <span class="badge text-bg-warning transfer-reported-badge">Khách báo đã chuyển khoản</span><br><small><?= $transferMinutesLeft > 0 ? 'Còn ' . $transferMinutesLeft . ' phút' : 'Đã hết hạn' ?> · <?= esc(format_datetime_vi($booking['hold_expires_at'])) ?></small>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td data-label="Trạng thái đơn"><span class="badge text-nowrap status-<?= esc($booking['status'], 'attr') ?>"><?= esc(label_trangthai($booking['status'])) ?></span></td>
                        <td data-label="Thanh toán"><span class="badge text-nowrap status-<?= esc($booking['payment_status'], 'attr') ?>"><?= esc(label_thanhtoan($booking['payment_status'], (float) $booking['paid'])) ?></span></td>
                        <td class="text-end text-nowrap" data-label="Tổng tiền"><?= esc(format_vnd($booking['total_amount'])) ?></td>
                        <td class="text-end text-nowrap" data-label="Đã thu"><?= esc(format_vnd($booking['paid'])) ?></td>
                        <td class="text-end text-nowrap" data-label="Còn phải thu"><?= $booking['remaining'] > 0 ? esc(format_vnd($booking['remaining'])) : '—' ?></td>
                        <td class="text-end" data-label="Thao tác">
                            <a class="btn btn-sm btn-outline-primary" href="<?= site_url('admin/bookings/' . $booking['id']) ?>">Chi tiết</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav aria-label="Phân trang đơn đặt sân">
            <ul class="pagination justify-content-end">
                <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                    <?php $pageQuery = $query + ['page' => $pageNumber]; ?>
                    <li class="page-item <?= $pageNumber === $page ? 'active' : '' ?>">
                        <a class="page-link" href="<?= esc(site_url('admin/bookings') . '?' . http_build_query($pageQuery)) ?>"><?= $pageNumber ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
