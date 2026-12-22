<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item active">Sân Cầu Lông</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-building"></i> Quản lý sân cầu lông</h2>
    <a href="<?= site_url('admin/courts/create') ?>" class="btn btn-success">
        <i class="bi bi-plus-circle"></i> Thêm sân mới
    </a>
</div>

<!-- Tìm kiếm -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-9">
                <input type="text" name="search" class="form-control" placeholder="Tìm kiếm theo tên, mã sân, mô tả..." value="<?= esc($search) ?>">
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
        <strong>Danh sách sân (<?= $total ?> sân)</strong>
    </div>
    <div class="card-body">
        <?php if (empty($courts)): ?>
            <p class="text-muted text-center py-4">Không có sân nào.</p>
        <?php else: ?>
            <div class="table-responsive responsive-cards-container">
                <table class="table table-hover responsive-cards">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Mã</th>
                            <th>Tên sân</th>
                            <th>Loại</th>
                            <th>Trạng thái</th>
                            <th>Giá</th>
                            <th>Ảnh</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courts as $court): ?>
                            <tr>
                                <td class="text-nowrap" data-label="ID"><?= $court['id'] ?></td>
                                <td class="text-nowrap" data-label="Mã"><strong><?= esc($court['code']) ?></strong></td>
                                <td data-label="Tên sân"><span class="admin-cell-truncate" title="<?= esc($court['name'], 'attr') ?>"><?= esc($court['name']) ?></span></td>
                                <td data-label="Loại">
                                    <span class="badge bg-<?= $court['court_type'] === 'indoor' ? 'info' : 'warning' ?>">
                                        <?= esc(label_court_type($court['court_type'])) ?>
                                    </span>
                                </td>
                                <td data-label="Trạng thái">
                                    <span class="badge bg-<?= $court['status'] === 'active' ? 'success' : 'warning' ?> status-<?= esc($court['status'], 'attr') ?>">
                                        <?= esc(label_court_status($court['status'])) ?>
                                    </span>
                                </td>
                                <td data-label="Giá">
                                    <?php if (!empty($court['missing_prices'])): ?>
                                        <span class="badge bg-danger">
                                            <i class="bi bi-exclamation-circle"></i>
                                            Thiếu <?= count($court['missing_prices']) ?> ô
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Đầy đủ</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Ảnh">
                                    <img src="<?= esc(upload_url($court['image_url'])) ?>" alt="<?= esc($court['name']) ?>"
                                         style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px;">
                                </td>
                                <td data-label="Thao tác">
                                    <a href="<?= site_url("admin/courts/edit/{$court['id']}") ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil"></i> Sửa
                                    </a>
                                    <a href="<?= site_url("admin/prices?court_id={$court['id']}") ?>" class="btn btn-sm btn-outline-info">
                                        <i class="bi bi-cash-coin"></i> Giá
                                    </a>
                                    <form method="POST" action="<?= site_url("admin/courts/delete/{$court['id']}") ?>" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger" 
                                                onclick="return confirm('Xóa sân này? Lưu ý: không thể xóa nếu còn đơn đặt hoạt động.')">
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
                                <a class="page-link" href="<?= site_url("admin/courts?search=" . urlencode($search) . "&page=$i") ?>">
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
<?= $this->endSection() ?>
