<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item active">Ngày Đóng Cửa</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<h2 class="mb-4"><i class="bi bi-calendar-x"></i> Quản Lý Ngày Đóng Cửa</h2>

<div class="d-flex justify-content-between align-items-center mb-4">
    <p class="text-muted">
        <i class="bi bi-info-circle"></i>
        <strong>Lưu ý:</strong> Vào ngày đóng cửa, khách hàng không thể đặt sân.
    </p>
    <a href="<?= site_url('admin/closures/create') ?>" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Thêm Ngày Đóng Cửa
    </a>
</div>


<?php foreach ($courts as $court): ?>
    <?php $courtClosures = $closures[$court['id']] ?? []; ?>
    <div class="card closure-court-card mb-3">
        <div class="card-header closure-court-header d-flex justify-content-between align-items-center">
            <div>
                <strong><i class="bi bi-building"></i> <?= esc($court['name']) ?> (<?= esc($court['code']) ?>)</strong>
                <span class="badge ms-2 <?= count($courtClosures) > 0 ? 'closure-count-badge--active' : 'closure-count-badge--empty' ?>">
                    <?= count($courtClosures) ?> ngày
                </span>
            </div>
            <?php if (count($courtClosures) > 0): ?>
                <form method="POST" action="<?= site_url("admin/closures/delete-all/{$court['id']}") ?>" style="display:inline;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm closure-delete-all"
                            onclick="return confirm('Xóa tất cả ngày đóng cửa của sân này?');">
                        <i class="bi bi-trash"></i> Xóa Hết
                    </button>
                </form>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (count($courtClosures) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Ngày Đóng Cửa</th>
                                <th>Lý Do</th>
                                <th>Thêm Ngày</th>
                                <th>Thao Tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($courtClosures as $closure): ?>
                                <tr>
                                    <td>
                                        <strong>
                                            <?= date('d/m/Y', strtotime($closure['closure_date'])) ?>
                                            <span class="text-muted" style="font-size: 0.85em;">
                                                (<?= date('l', strtotime($closure['closure_date'])) === 'Sunday' || date('l', strtotime($closure['closure_date'])) === 'Saturday' ? 'Cuối tuần' : 'Thường' ?>)
                                            </span>
                                        </strong>
                                    </td>
                                    <td>
                                        <?= $closure['reason'] ? esc($closure['reason']) : '<em class="text-muted">-</em>' ?>
                                    </td>
                                    <td>
                                        <small class="text-muted">
                                            <?= date('Y-m-d H:i', strtotime($closure['created_at'])) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <form method="POST" action="<?= site_url("admin/closures/delete/{$closure['id']}") ?>" style="display:inline;">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger" 
                                                    onclick="return confirm('Xóa ngày đóng cửa này?');">
                                                <i class="bi bi-trash"></i> Xóa
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert closure-empty-state mb-0">
                    <i class="bi bi-info-circle"></i>
                    Sân này chưa có ngày đóng cửa nào.
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>

<?= $this->endSection() ?>
