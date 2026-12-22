<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('content') ?>
<div class="container-fluid py-4">
    <h1 class="h3 mb-3">Nhật ký thao tác</h1>
    <form method="get" action="<?= site_url('admin/logs') ?>" class="card card-body mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-3"><label class="form-label" for="date_from">Từ ngày</label><input class="form-control" type="date" id="date_from" name="date_from" value="<?= esc($filters['date_from']) ?>"></div>
            <div class="col-md-3"><label class="form-label" for="date_to">Đến ngày</label><input class="form-control" type="date" id="date_to" name="date_to" value="<?= esc($filters['date_to']) ?>"></div>
            <div class="col-md-3">
                <label class="form-label" for="user_id">Người thực hiện</label>
                <select class="form-select" id="user_id" name="user_id"><option value="0">Tất cả</option>
                    <?php foreach ($actors as $actor): ?><option value="<?= (int) $actor['id'] ?>" <?= $filters['user_id'] === (int) $actor['id'] ? 'selected' : '' ?>><?= esc($actor['full_name']) ?> (<?= esc(label_role($actor['role'])) ?>)</option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2"><label class="form-label" for="action">Loại hành động</label><input class="form-control" id="action" name="action" value="<?= esc($filters['action']) ?>"></div>
            <div class="col-md-1 d-grid"><button class="btn btn-primary" type="submit">Lọc</button></div>
        </div>
    </form>
    <p class="text-muted">Tổng <?= number_format($total) ?> dòng</p>
    <div class="table-responsive"><table class="table table-striped table-hover align-middle">
        <thead><tr><th>Thời gian</th><th>Người thực hiện</th><th>Hành động</th><th>Đối tượng</th><th>Mô tả</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $log): ?>
            <tr>
                <td class="text-nowrap"><?= esc(format_datetime_vi($log['created_at'])) ?></td>
                <td><span class="admin-cell-truncate" title="<?= esc($log['full_name'] ?? 'Tài khoản đã xóa', 'attr') ?>"><?= esc($log['full_name'] ?? 'Tài khoản đã xóa') ?></span><small class="d-block text-muted"><?= esc(label_role($log['role'] ?? '')) ?></small></td>
                <td class="text-nowrap"><?= esc(label_action($log['action'])) ?></td>
                <td class="text-nowrap"><?= esc(label_entity($log['entity_type'] ?? '')) ?><?= $log['entity_id'] ? ' #' . (int) $log['entity_id'] : '' ?></td>
                <?php $description = label_action_description($log['description'] ?? ''); ?>
                <td><span class="admin-cell-truncate" title="<?= esc($description, 'attr') ?>"><?= esc($description) ?></span></td>
            </tr>
        <?php endforeach; ?>
        <?php if ($logs === []): ?><tr><td colspan="5" class="text-center text-muted">Không có nhật ký phù hợp.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <?php if ($totalPages > 1): ?>
        <nav aria-label="Phân trang nhật ký"><ul class="pagination justify-content-end">
            <?php for ($i = 1; $i <= $totalPages; $i++): $query = $filters + ['page' => $i]; ?>
                <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="<?= esc(site_url('admin/logs') . '?' . http_build_query($query)) ?>"><?= $i ?></a></li>
            <?php endfor; ?>
        </ul></nav>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
