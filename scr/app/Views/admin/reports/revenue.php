<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Bảng điều khiển</a></li>
    <li class="breadcrumb-item active">Báo cáo doanh thu</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$filters = $report['filters'];
$exportQuery = http_build_query($filters);
$methodLabels = ['cash' => 'Tiền mặt', 'transfer' => 'Chuyển khoản'];
$today = new DateTimeImmutable('today', new DateTimeZone((string) site_config('timezone', 'Asia/Ho_Chi_Minh')));
$quickRanges = [
    'Hôm nay' => [$today->format('Y-m-d'), $today->format('Y-m-d')],
    '7 ngày' => [$today->modify('-6 days')->format('Y-m-d'), $today->format('Y-m-d')],
    'Tháng này' => [$today->modify('first day of this month')->format('Y-m-d'), $today->format('Y-m-d')],
];
$chartFlags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h2 class="mb-0"><i class="bi bi-bar-chart-line"></i> Báo cáo doanh thu</h2>
</div>
<form method="get" action="<?= site_url('admin/reports/revenue') ?>" class="card card-body mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-sm-6 col-lg-3">
            <label for="from" class="form-label">Từ ngày</label>
            <input id="from" class="form-control" type="date" name="from" value="<?= esc($filters['from']) ?>" required>
        </div>
        <div class="col-sm-6 col-lg-3">
            <label for="to" class="form-label">Đến ngày</label>
            <input id="to" class="form-control" type="date" name="to" value="<?= esc($filters['to']) ?>" required>
        </div>
        <div class="col-sm-6 col-lg-3">
            <label for="group" class="form-label">Nhóm theo</label>
            <select id="group" name="group" class="form-select">
                <option value="day" <?= $filters['group'] === 'day' ? 'selected' : '' ?>>Ngày</option>
                <option value="week" <?= $filters['group'] === 'week' ? 'selected' : '' ?>>Tuần</option>
                <option value="month" <?= $filters['group'] === 'month' ? 'selected' : '' ?>>Tháng</option>
            </select>
        </div>
        <div class="col-sm-6 col-lg-3 d-flex gap-2">
            <button type="submit" class="btn btn-success">Lọc báo cáo</button>
            <a class="btn btn-outline-success" href="<?= site_url('admin/reports/revenue/csv/timeline?' . $exportQuery) ?>">Xuất Excel</a>
        </div>
    </div>
</form>
<div class="d-flex flex-wrap gap-2 mb-4" aria-label="Khoảng thời gian nhanh">
    <?php foreach ($quickRanges as $label => [$from, $to]): ?>
        <a class="btn btn-sm btn-outline-success" href="<?= esc(site_url('admin/reports/revenue') . '?' . http_build_query(['from' => $from, 'to' => $to, 'group' => 'day'])) ?>"><?= esc($label) ?></a>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
    <?php foreach ([
        ['Tiền thu', $report['totals']['collected']],
        ['Hoàn tiền', $report['totals']['refunded']],
        ['Thực thu ròng', $report['totals']['net']],
        ['Phí hủy giữ lại', $report['cancellation_fee']],
    ] as [$label, $amount]): ?>
        <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body">
            <div class="text-muted"><?= esc($label) ?></div>
            <strong class="fs-4"><?= esc(format_vnd($amount)) ?></strong>
        </div></div></div>
    <?php endforeach; ?>
</div>

<?php if (! $report['has_data']): ?>
    <div class="alert alert-secondary">Không có dữ liệu trong khoảng thời gian đã chọn.</div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <strong>Thực thu theo <?= ['month' => 'tháng', 'week' => 'tuần', 'day' => 'ngày'][$filters['group']] ?> thu tiền</strong>
        <a class="btn btn-sm btn-outline-success" href="<?= site_url('admin/reports/revenue/csv/timeline?' . $exportQuery) ?>">Xuất Excel</a>
    </div>
    <div class="card-body"><div style="height:320px"><canvas id="revenueChart" aria-label="Biểu đồ doanh thu theo thời gian"></canvas></div></div>
    <div class="table-responsive">
        <table class="table table-striped mb-0">
            <thead><tr><th>Kỳ</th><th class="text-end">Tiền thu</th><th class="text-end">Hoàn tiền</th><th class="text-end">Thực thu ròng</th></tr></thead>
            <tbody>
                <?php foreach ($report['timeline'] as $row): ?>
                    <tr>
                        <td><?= esc($row['bucket']) ?></td>
                        <td class="text-end"><?= esc(format_vnd($row['collected'])) ?></td>
                        <td class="text-end"><?= esc(format_vnd($row['refunded'])) ?></td>
                        <td class="text-end"><?= esc(format_vnd($row['net'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($report['timeline'] === []): ?><tr><td colspan="4" class="text-center text-muted">Không có dữ liệu</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <strong>Thực thu theo phương thức thanh toán</strong>
        <a class="btn btn-sm btn-outline-success" href="<?= site_url('admin/reports/revenue/csv/method?' . $exportQuery) ?>">Xuất Excel</a>
    </div>
    <div class="table-responsive"><table class="table table-striped mb-0">
        <thead><tr><th>Phương thức</th><th class="text-end">Tiền thu</th><th class="text-end">Hoàn tiền</th><th class="text-end">Thực thu ròng</th></tr></thead>
        <tbody>
            <?php foreach ($report['by_method'] as $row): ?>
                <tr>
                    <td><?= esc($methodLabels[$row['method']] ?? $row['method']) ?></td>
                    <td class="text-end"><?= esc(format_vnd($row['collected'])) ?></td>
                    <td class="text-end"><?= esc(format_vnd($row['refunded'])) ?></td>
                    <td class="text-end"><?= esc(format_vnd($row['net'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($report['by_method'] === []): ?><tr><td colspan="4" class="text-center text-muted">Không có dữ liệu</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center"><strong>Doanh thu theo dịch vụ</strong><a class="btn btn-sm btn-outline-success" href="<?= site_url('admin/reports/revenue/csv/service?' . $exportQuery) ?>">Xuất Excel</a></div>
            <div class="table-responsive"><table class="table table-striped mb-0">
                <thead><tr><th>Dịch vụ</th><th class="text-end">Số lượng</th><th class="text-end">Doanh thu</th></tr></thead>
                <tbody>
                    <?php foreach ($report['by_service'] as $row): ?><tr>
                        <td><span class="admin-cell-truncate" title="<?= esc($row['name'], 'attr') ?>"><?= esc($row['name']) ?></span></td>
                        <td class="text-end"><?= esc($row['quantity']) ?></td><td class="text-end text-nowrap"><?= esc(format_vnd($row['revenue'])) ?></td>
                    </tr><?php endforeach; ?>
                    <?php if ($report['by_service'] === []): ?><tr><td colspan="3" class="text-center text-muted">Không có dữ liệu</td></tr><?php endif; ?>
                </tbody>
            </table></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100"><div class="card-header d-flex justify-content-between align-items-center"><strong>Cơ cấu doanh thu đơn hoàn thành</strong><a class="btn btn-sm btn-outline-success" href="<?= site_url('admin/reports/revenue/csv/composition?' . $exportQuery) ?>">Xuất Excel</a></div>
            <div class="card-body"><div style="height:320px"><canvas id="revenueCompositionChart" aria-label="Cơ cấu doanh thu sân và dịch vụ"></canvas></div>
                <p class="text-muted text-center mb-0">Sân: <?= esc(format_vnd($report['totals']['court'])) ?> · Dịch vụ: <?= esc(format_vnd($report['totals']['service'])) ?></p>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const timeline = <?= json_encode($report['timeline'], $chartFlags) ?>;
const revenueTotals = <?= json_encode([
    'court' => $report['totals']['court'],
    'service' => $report['totals']['service'],
], $chartFlags) ?>;
const chartOptions = {responsive: true, maintainAspectRatio: false};
new Chart(document.getElementById('revenueChart'), {
    type: 'line',
    data: {
        labels: timeline.map(row => row.bucket),
        datasets: [
            {label: 'Tiền thu', data: timeline.map(row => row.collected), borderColor: '#198754', tension: 0.25},
            {label: 'Hoàn tiền', data: timeline.map(row => row.refunded), borderColor: '#dc3545', tension: 0.25},
            {label: 'Thực thu ròng', data: timeline.map(row => row.net), borderColor: '#0d6efd', tension: 0.25}
        ]
    },
    options: chartOptions
});
new Chart(document.getElementById('revenueCompositionChart'), {
    type: 'doughnut',
    data: {
        labels: ['Tiền sân', 'Dịch vụ'],
        datasets: [{data: [revenueTotals.court, revenueTotals.service], backgroundColor: ['#198754', '#0d6efd']}]
    },
    options: chartOptions
});
</script>
<?= $this->endSection() ?>
