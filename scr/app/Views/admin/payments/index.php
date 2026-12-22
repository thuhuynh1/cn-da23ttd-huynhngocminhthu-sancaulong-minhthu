<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('content') ?>
<div class="container-fluid py-4">
    <h1 class="h3 mb-3">Theo dõi thanh toán</h1>
    <form method="get" action="<?= site_url('admin/payments') ?>" class="row g-2 mb-3">
        <div class="col-md-5">
            <label class="form-label" for="q">Mã đơn, tên hoặc số điện thoại</label>
            <input class="form-control" id="q" name="q" value="<?= esc($search) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="payment_status">Trạng thái thanh toán</label>
            <select class="form-select" id="payment_status" name="payment_status">
                <option value="">Tất cả</option>
                <?php foreach (['unpaid', 'deposited', 'paid', 'refunded'] as $option): ?>
                    <option value="<?= esc($option) ?>" <?= $paymentStatus === $option ? 'selected' : '' ?>>
                        <?= esc(label_thanhtoan($option)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="transfer_reported">Báo chuyển khoản</label>
            <select class="form-select" id="transfer_reported" name="transfer_reported">
                <option value="">Tất cả</option>
                <option value="1" <?= $transferReported === '1' ? 'selected' : '' ?>>Chờ xác nhận chuyển khoản</option>
            </select>
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-primary w-100" type="submit">Lọc</button>
        </div>
    </form>
    <p class="text-muted">Có <?= number_format($total) ?> đơn</p>
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Báo chuyển khoản</th><th>Thanh toán</th><th class="text-end">Tổng tiền</th><th class="text-end">Đã thu</th><th class="text-end">Còn phải thu</th><th>Thao tác</th></tr></thead>
            <tbody>
                <?php foreach ($bookings as $booking): ?>
                    <tr>
                        <td class="text-nowrap" data-label="Mã đơn"><?= esc($booking['code']) ?></td>
                        <td data-label="Khách hàng">
                            <span class="admin-cell-truncate" title="<?= esc($booking['full_name'] ?? '', 'attr') ?>"><?= esc($booking['full_name'] ?? '') ?></span>
                            <small class="admin-cell-truncate text-muted" title="<?= esc($booking['phone'] ?? '', 'attr') ?>"><?= esc($booking['phone'] ?? '') ?></small>
                        </td>
                        <td data-label="Báo chuyển khoản" class="transfer-report-cell">
                            <?php if (! empty($booking['transfer_reported_at'])): ?>
                                <?php if (in_array($booking['status'], ['pending_payment', 'reserved'], true)): ?>
                                    <span class="badge text-bg-warning transfer-reported-badge">Khách báo đã chuyển khoản</span>
                                    <small class="d-block">Hạn giữ chỗ: <?= esc(format_datetime_vi($booking['hold_expires_at'])) ?></small>
                                <?php else: ?>
                                    <small class="d-block text-muted">Đã báo lúc <?= esc(format_datetime_vi($booking['transfer_reported_at'])) ?></small>
                                <?php endif; ?>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td data-label="Thanh toán"><span class="badge text-nowrap status-<?= esc($booking['payment_status'], 'attr') ?>"><?= esc(label_thanhtoan($booking['payment_status'], (float) $booking['paid'])) ?></span></td>
                        <td class="text-end text-nowrap" data-label="Tổng tiền"><?= esc(format_vnd($booking['total_amount'])) ?></td>
                        <td class="text-end text-nowrap" data-label="Đã thu"><?= esc(format_vnd($booking['paid'])) ?></td>
                        <td class="text-end text-nowrap" data-label="Còn phải thu"><?= $booking['remaining'] > 0 ? esc(format_vnd($booking['remaining'])) : '—' ?></td>
                        <td data-label="Thao tác"><a class="btn btn-sm btn-outline-primary" href="<?= site_url('admin/bookings/' . $booking['id']) ?>">Chi tiết</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($bookings === []): ?><tr><td colspan="8"><div class="empty-state"><i class="bi bi-inbox" aria-hidden="true"></i><span>Không có đơn phù hợp.</span></div></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
        <nav aria-label="Phân trang thanh toán">
            <ul class="pagination justify-content-end">
                <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                    <?php $pageQuery = array_filter(['q' => $search, 'payment_status' => $paymentStatus, 'transfer_reported' => $transferReported, 'page' => $pageNumber], static fn ($value): bool => $value !== ''); ?>
                    <li class="page-item <?= $pageNumber === $page ? 'active' : '' ?>">
                        <a class="page-link" href="<?= esc(site_url('admin/payments') . '?' . http_build_query($pageQuery)) ?>"><?= $pageNumber ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
