<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>">Bảng điều khiển</a></li>
    <li class="breadcrumb-item active">Báo cáo khách hàng</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $filters = $report['filters']; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h2 class="mb-0"><i class="bi bi-people"></i> Báo cáo khách hàng</h2>
</div>
<div class="alert alert-info">
    Xếp hạng theo các đơn được tạo trong khoảng thời gian lọc; khách dùng tài khoản guest không nằm trong bảng xếp hạng.
    Chi tiêu là tổng giá trị các đơn hoàn thành.
</div>
<form method="get" action="<?= site_url('admin/reports/customers') ?>" class="card card-body mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-sm-6 col-lg-4">
            <label for="from" class="form-label">Từ ngày</label>
            <input id="from" class="form-control" type="date" name="from" value="<?= esc($filters['from']) ?>" required>
        </div>
        <div class="col-sm-6 col-lg-4">
            <label for="to" class="form-label">Đến ngày</label>
            <input id="to" class="form-control" type="date" name="to" value="<?= esc($filters['to']) ?>" required>
        </div>
        <div class="col-sm-12 col-lg-4"><button type="submit" class="btn btn-success">Lọc báo cáo</button></div>
    </div>
</form>

<?php if (! $report['has_data']): ?><div class="alert alert-secondary">Không có dữ liệu trong khoảng thời gian đã chọn.</div><?php endif; ?>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <strong>Top khách theo đơn hoàn thành và chi tiêu</strong>
        <a class="btn btn-sm btn-outline-success" href="<?= site_url('admin/reports/customers/csv/completed?' . http_build_query($filters)) ?>">Xuất Excel</a>
    </div>
    <div class="table-responsive"><table class="table table-striped mb-0">
        <thead><tr><th>#</th><th>Khách hàng</th><th>Số điện thoại</th><th class="text-end">Đơn hoàn thành</th><th class="text-end">Tổng chi tiêu</th></tr></thead>
        <tbody>
            <?php foreach ($report['top_completed'] as $index => $customer): ?>
                <tr>
                    <td><?= esc($index + 1) ?></td>
                    <td><span class="admin-cell-truncate" title="<?= esc($customer['full_name'], 'attr') ?>"><?= esc($customer['full_name']) ?></span></td>
                    <td class="text-nowrap" title="<?= esc($customer['phone'], 'attr') ?>"><?= esc($customer['phone']) ?></td>
                    <td class="text-end"><?= esc($customer['completed_count']) ?></td>
                    <td class="text-end"><?= esc(format_vnd($customer['completed_spend'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($report['top_completed'] === []): ?><tr><td colspan="5" class="text-center text-muted">Không có dữ liệu</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <strong>Top khách hủy nhiều</strong>
        <a class="btn btn-sm btn-outline-success" href="<?= site_url('admin/reports/customers/csv/cancelled?' . http_build_query($filters)) ?>">Xuất Excel</a>
    </div>
    <div class="table-responsive"><table class="table table-striped mb-0">
        <thead><tr><th>#</th><th>Khách hàng</th><th>Số điện thoại</th><th class="text-end">Đơn hủy</th><th class="text-end">Tổng đơn</th><th class="text-end">Tỷ lệ hủy</th></tr></thead>
        <tbody>
            <?php foreach ($report['top_cancelled'] as $index => $customer): ?>
                <tr>
                    <td><?= esc($index + 1) ?></td>
                    <td><span class="admin-cell-truncate" title="<?= esc($customer['full_name'], 'attr') ?>"><?= esc($customer['full_name']) ?></span></td>
                    <td class="text-nowrap" title="<?= esc($customer['phone'], 'attr') ?>"><?= esc($customer['phone']) ?></td>
                    <td class="text-end"><?= esc($customer['cancelled_count']) ?></td>
                    <td class="text-end"><?= esc($customer['total_count']) ?></td>
                    <td class="text-end"><?= esc(number_format($customer['cancellation_rate'], 2, ',', '.')) ?>%</td>
                </tr>
            <?php endforeach; ?>
            <?php if ($report['top_cancelled'] === []): ?><tr><td colspan="6" class="text-center text-muted">Không có dữ liệu</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div>
<?= $this->endSection() ?>
