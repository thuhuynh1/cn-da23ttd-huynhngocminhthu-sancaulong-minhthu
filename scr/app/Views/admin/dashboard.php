<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item active"><?= $isAdmin ? 'Bảng Điều Khiển' : 'Tổng Quan Vận Hành' ?></li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<h2 class="mb-4"><i class="bi bi-speedometer2"></i> <?= $isAdmin ? 'Bảng Điều Khiển' : 'Tổng Quan Vận Hành' ?></h2>

<div class="row mb-4 dashboard-metrics">
    <?php if ($isAdmin): ?>
        <?php foreach ([
            ['Doanh thu thực thu hôm nay', $metrics['revenue_today'], 'success', 'bi-cash-coin', 'currency'],
            ['Doanh thu thực thu 7 ngày', $metrics['revenue_7_days'], 'primary', 'bi-graph-up', 'currency'],
            ['Doanh thu thực thu tháng này', $metrics['revenue_month'], 'info', 'bi-graph-up', 'currency'],
            ['Đơn mới hôm nay', $metrics['today_bookings'], 'secondary', 'bi-calendar-check', 'number'],
            ['Lấp đầy hôm nay', $metrics['occupancy_percent'], 'warning', 'bi-percent', 'percent'],
            ['Đơn hủy trong tháng', $metrics['cancelled_this_month'], 'danger', 'bi-bag-x', 'number'],
            ['Còn phải thu', $metrics['receivable'], 'dark', 'bi-wallet2', 'currency'],
        ] as [$label, $value, $color, $icon, $format]): ?>
            <?php
            $displayValue = match ($format) {
                'currency' => format_vnd($value),
                'percent' => number_format((float) $value, 2, ',', '.') . '%',
                default => number_format((float) $value),
            };
            $decimals = $format === 'percent' ? 2 : 0;
            $suffix = $format === 'currency' ? ' ₫' : ($format === 'percent' ? '%' : '');
            ?>
            <div class="col-md-6 col-xl-3 mb-3">
                <div class="card text-white bg-<?= esc($color, 'attr') ?> dashboard-metric-card h-100">
                    <div class="card-body">
                        <i class="bi <?= esc($icon, 'attr') ?> dashboard-metric-icon" aria-hidden="true"></i>
                        <h6 class="card-title text-white-50"><?= esc($label) ?></h6>
                        <h3 class="mb-0"><span data-countup="<?= esc((float) $value, 'attr') ?>"
                                              data-countup-decimals="<?= $decimals ?>"
                                              data-countup-suffix="<?= esc($suffix, 'attr') ?>"><?= esc($displayValue) ?></span></h3>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-md-4 mb-3">
            <div class="card text-white bg-primary dashboard-metric-card h-100"><div class="card-body">
                <i class="bi bi-calendar-check dashboard-metric-icon" aria-hidden="true"></i>
                <h6 class="text-white-50">Đơn tạo hôm nay</h6>
                <h3 class="mb-0"><span data-countup="<?= esc((float) $metrics['today_bookings'], 'attr') ?>"><?= esc(number_format($metrics['today_bookings'])) ?></span></h3>
            </div></div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card text-white bg-info dashboard-metric-card h-100"><div class="card-body">
                <i class="bi bi-graph-up dashboard-metric-icon" aria-hidden="true"></i>
                <h6 class="text-white-50">Ô giờ đang đặt</h6>
                <h3 class="mb-0"><span data-countup="<?= esc((float) $metrics['occupied_slots'], 'attr') ?>"><?= esc(number_format($metrics['occupied_slots'])) ?></span> /
                    <span data-countup="<?= esc((float) $metrics['available_slots'], 'attr') ?>"><?= esc(number_format($metrics['available_slots'])) ?></span></h3>
            </div></div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card text-white bg-success dashboard-metric-card h-100"><div class="card-body">
                <i class="bi bi-percent dashboard-metric-icon" aria-hidden="true"></i>
                <h6 class="text-white-50">Lấp đầy hôm nay</h6>
                <h3 class="mb-0"><span data-countup="<?= esc((float) $metrics['occupancy_percent'], 'attr') ?>"
                                       data-countup-decimals="2" data-countup-suffix="%"><?= esc(number_format($metrics['occupancy_percent'], 2, ',', '.')) ?>%</span></h3>
            </div></div>
        </div>
    <?php endif; ?>
</div>

<?php if ($isAdmin): ?>
    <div class="row mb-4">
        <div class="col-12 mb-3">
            <div class="card">
                <div class="card-header"><strong>Gợi ý khung giờ (30 ngày gần nhất)</strong></div>
                <div class="card-body py-2">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <div class="fw-semibold mb-1">3 khung lấp đầy thấp nhất</div>
                            <?php foreach ($metrics['slot_suggestions']['low'] as $item): ?>
                                <div class="d-flex justify-content-between gap-2 border-bottom py-1">
                                    <span class="text-nowrap"><?= esc($item['start_time']) ?>–<?= esc($item['end_time']) ?>: <?= esc(number_format($item['percent'], 2, ',', '.')) ?>%</span>
                                    <span class="text-end"><?= esc($item['suggestion']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="col-md-6">
                            <div class="fw-semibold mb-1">3 khung lấp đầy cao nhất</div>
                            <?php foreach ($metrics['slot_suggestions']['high'] as $item): ?>
                                <div class="d-flex justify-content-between gap-2 border-bottom py-1">
                                    <span class="text-nowrap"><?= esc($item['start_time']) ?>–<?= esc($item['end_time']) ?>: <?= esc(number_format($item['percent'], 2, ',', '.')) ?>%</span>
                                    <span class="text-end"><?= esc($item['suggestion']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6 mb-3">
            <div class="card h-100">
                <div class="card-header"><strong>Top 5 dịch vụ bán chạy tháng này</strong></div>
                <div class="card-body">
                    <?php if (empty($metrics['top_services'])): ?>
                        <div class="empty-state"><i class="bi bi-inbox" aria-hidden="true"></i><span>Không có dữ liệu.</span></div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead><tr><th>Dịch vụ</th><th class="text-end">Số lượng</th></tr></thead>
                                <tbody>
                                    <?php foreach ($metrics['top_services'] as $service): ?>
                                        <tr>
                                            <td><span class="admin-cell-truncate" title="<?= esc($service['name'], 'attr') ?>"><?= esc($service['name']) ?></span></td>
                                            <td class="text-end"><?= esc($service['quantity']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-6 mb-3">
            <div class="card h-100">
                <div class="card-header"><strong>Cảnh báo tồn kho</strong> <span class="text-muted">(ngưỡng <?= esc($metrics['low_stock_threshold']) ?>)</span></div>
                <div class="card-body">
                    <?php if (empty($metrics['low_stock'])): ?>
                        <div class="empty-state"><i class="bi bi-inbox" aria-hidden="true"></i><span>Không có dịch vụ nào dưới ngưỡng tồn kho.</span></div>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($metrics['low_stock'] as $service): ?>
                                <li class="list-group-item d-flex justify-content-between px-0">
                                    <span><?= esc($service['name']) ?></span>
                                    <strong class="text-danger"><?= esc($service['stock_quantity']) ?></strong>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header"><strong>Đơn đặt gần đây</strong></div>
    <div class="card-body">
        <?php if (empty($metrics['recent_bookings'])): ?>
            <div class="empty-state"><i class="bi bi-inbox" aria-hidden="true"></i><span>Chưa có đơn đặt nào.</span></div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0">
                    <thead class="table-light"><tr><th>Mã đơn</th><th>Khách hàng</th><th>Trạng thái</th><th>Ngày tạo</th></tr></thead>
                    <tbody>
                        <?php foreach ($metrics['recent_bookings'] as $booking): ?>
                            <tr>
                                <td><a href="<?= site_url('admin/bookings/' . $booking['id']) ?>"><strong><?= esc($booking['code']) ?></strong></a></td>
                                <td><span class="admin-cell-truncate" title="<?= esc($booking['full_name'], 'attr') ?>"><?= esc($booking['full_name']) ?></span></td>
                                <td><span class="badge status-<?= esc($booking['status'], 'attr') ?>"><?= esc(label_trangthai($booking['status'])) ?></span></td>
                                <td><?= esc(format_datetime_vi($booking['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<script>
(() => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.querySelectorAll('[data-countup]').forEach(node => {
        const target = Number(node.dataset.countup);
        const decimals = Number(node.dataset.countupDecimals || 0);
        const format = new Intl.NumberFormat('vi-VN', {minimumFractionDigits: decimals, maximumFractionDigits: decimals});
        const started = performance.now();
        const step = now => {
            const progress = Math.min(1, (now - started) / 850);
            node.textContent = format.format(target * (1 - Math.pow(1 - progress, 3))) + (node.dataset.countupSuffix || '');
            if (progress < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    });
})();
</script>
<?= $this->endSection() ?>
