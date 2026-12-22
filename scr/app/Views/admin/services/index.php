<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item active">Dịch Vụ</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-cup-straw"></i> Quản lý dịch vụ</h2>
    <a href="<?= site_url('admin/services/create') ?>" class="btn btn-success">
        <i class="bi bi-plus-circle"></i> Thêm dịch vụ
    </a>
</div>

<!-- Tìm kiếm -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-9">
                <input type="text" name="search" class="form-control" placeholder="Tìm kiếm theo tên, mô tả..." value="<?= esc($search) ?>">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> Tìm kiếm
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Danh sách -->
<div class="card">
    <div class="card-header">
        <strong>Danh sách dịch vụ (<?= $total ?> dịch vụ)</strong>
    </div>
    <div class="card-body">
        <?php if (empty($services)): ?>
            <div class="empty-state"><i class="bi bi-inbox" aria-hidden="true"></i><span>Không có dịch vụ nào.</span></div>
        <?php else: ?>
            <div class="table-responsive responsive-cards-container">
                <table class="table table-hover responsive-cards">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Tên dịch vụ</th>
                            <th>Loại</th>
                            <th>Đơn giá</th>
                            <th>Tồn kho</th>
                            <th>Trạng thái</th>
                            <th>Ảnh</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($services as $service): ?>
                            <tr>
                                <td class="text-nowrap" data-label="ID"><?= $service['id'] ?></td>
                                <td data-label="Tên dịch vụ"><span class="admin-cell-truncate" title="<?= esc($service['name'], 'attr') ?>"><?= esc($service['name']) ?></span></td>
                                <td data-label="Loại">
                                    <span class="badge bg-<?= $service['is_inventory'] ? 'primary' : 'secondary' ?>">
                                        <?= $service['is_inventory'] ? 'Hàng hóa' : 'Dịch vụ thuê' ?>
                                    </span>
                                </td>
                                <td class="text-end text-nowrap" data-label="Đơn giá"><?= number_format($service['unit_price'], 0, ',', '.') ?> VND</td>
                                <td data-label="Tồn kho">
                                    <?php if ($service['is_inventory']): ?>
                                        <?php if (isset($service['stock_warning'])): ?>
                                            <span class="badge bg-danger">
                                                <i class="bi bi-exclamation-circle"></i>
                                                <?= $service['stock_quantity'] ?> (sắp hết)
                                            </span>
                                        <?php else: ?>
                                            <span><?= $service['stock_quantity'] ?> cái</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Trạng thái">
                                    <span class="badge bg-<?= $service['status'] === 'active' ? 'success' : 'warning' ?> status-<?= esc($service['status'], 'attr') ?>">
                                        <?= esc(label_service_status($service['status'])) ?>
                                    </span>
                                </td>
                                <td data-label="Ảnh">
                                    <img src="<?= esc(upload_url($service['image_url'], 'assets/img/placeholder.png')) ?>" alt="<?= esc($service['name']) ?>"
                                         style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px;">
                                </td>
                                <td data-label="Thao tác">
                                    <a href="<?= site_url("admin/services/edit/{$service['id']}") ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil"></i> Sửa
                                    </a>
                                    <?php if ($service['is_inventory']): ?>
                                        <button class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#stockModal<?= $service['id'] ?>">
                                            <i class="bi bi-box-seam"></i> Nhập
                                        </button>
                                    <?php endif; ?>
                                    <form method="POST" action="<?= site_url("admin/services/delete/{$service['id']}") ?>" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger" 
                                                onclick="return confirm('Xóa dịch vụ này? Lưu ý: không thể xóa nếu còn đơn đặt sử dụng.')">
                                            <i class="bi bi-trash"></i> Xóa
                                        </button>
                                    </form>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Phân trang -->
            <?php if ($totalPages > 1): ?>
                <nav class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?= $page === $i ? 'active' : '' ?>">
                                <a class="page-link" href="<?= site_url("admin/services?search=" . urlencode($search) . "&page=$i") ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php foreach ($services as $service): ?>
    <?php if ($service['is_inventory']): ?>
        <div class="modal fade" id="stockModal<?= (int) $service['id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Nhập thêm tồn kho: <?= esc($service['name']) ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                    </div>
                    <form method="POST" action="<?= site_url('admin/services/add-stock/' . (int) $service['id']) ?>">
                        <?= csrf_field() ?>
                        <div class="modal-body">
                            <label for="quantity<?= (int) $service['id'] ?>" class="form-label">Số lượng nhập thêm</label>
                            <input type="number" class="form-control" id="quantity<?= (int) $service['id'] ?>"
                                   name="quantity" min="1" step="1" required placeholder="VD: 50">
                            <small class="text-muted">Tồn kho hiện tại: <?= esc($service['stock_quantity']) ?> cái</small>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                            <button type="submit" class="btn btn-primary">Nhập</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php endforeach; ?>
<?= $this->endSection() ?>
